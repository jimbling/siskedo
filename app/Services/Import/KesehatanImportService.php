<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Models\PengukuranPeriodik;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class KesehatanImportService
{
    /** @var array<string, string> */
    private array $columnMap = [
        'nisn' => 'nisn',
        'nipd' => 'nipd',
        'nama' => 'nama',
        'nama siswa' => 'nama',
        'nama_lengkap' => 'nama',
        'semester' => 'semester',
        'tahun ajaran' => 'tahun_ajaran',
        'tahun_ajaran' => 'tahun_ajaran',
        'tahun pelajaran' => 'tahun_ajaran',
        'tanggal pemeriksaan' => 'tanggal_periode',
        'tanggal_periode' => 'tanggal_periode',
        'tanggal' => 'tanggal_periode',
        'tinggi badan (cm)' => 'tinggi_badan',
        'tinggi badan' => 'tinggi_badan',
        'tinggi_badan' => 'tinggi_badan',
        'tb' => 'tinggi_badan',
        'berat badan (kg)' => 'berat_badan',
        'berat badan' => 'berat_badan',
        'berat_badan' => 'berat_badan',
        'bb' => 'berat_badan',
        'lingkar kepala (cm)' => 'lingkar_kepala',
        'lingkar kepala' => 'lingkar_kepala',
        'lingkar_kepala' => 'lingkar_kepala',
        'lk' => 'lingkar_kepala',
        'catatan' => 'catatan',
    ];

    public function __construct(private readonly string $tempFilePath)
    {
    }

    /**
     * @return array{total:int,success:int,updated:int,skipped:int,errors:array<int,array{row:int,reason:string,value:string}>,debugFile:string}
     */
    public function import(): array
    {
        $spreadsheet = IOFactory::load($this->tempFilePath);
        $worksheet = $spreadsheet->getActiveSheet();
        $highestRow = (int) $worksheet->getHighestRow();
        $highestColumn = $worksheet->getHighestColumn();
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);

        // Find header row
        $headerRow = 1;
        $fieldMap = [];
        for ($r = 1; $r <= min($highestRow, 10); $r++) {
            $tmp = [];
            $matched = 0;
            for ($c = 1; $c <= $highestColumnIndex; $c++) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
                $raw = trim((string) $worksheet->getCell($col . $r)->getFormattedValue());
                $key = $this->normalizeHeader($raw);
                if ($key !== '' && isset($this->columnMap[$key])) {
                    $tmp[$col] = $this->columnMap[$key];
                    $matched++;
                }
            }
            if ($matched >= 3) {
                $headerRow = $r;
                $fieldMap = $tmp;
                break;
            }
        }

        if (empty($fieldMap)) {
            return [
                'total' => 0,
                'success' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => [['row' => 0, 'reason' => 'Header tidak dikenali. Gunakan template impor riwayat kesehatan.', 'value' => '']],
                'debugFile' => '',
            ];
        }

        $errors = [];
        $total = 0;
        $success = 0;
        $updated = 0;
        $skipped = 0;
        $debugRows = [];

        for ($row = $headerRow + 1; $row <= $highestRow; $row++) {
            $data = $this->extractRow($worksheet, $row, $fieldMap, $highestColumnIndex);
            if ($data === null) {
                continue;
            }

            $total++;
            $lineLabel = trim(($data['nisn'] ?? '') ?: ($data['nipd'] ?? '') ?: ($data['nama'] ?? ''));

            $siswa = $this->resolveSiswa($data);
            if (! $siswa) {
                $errors[] = ['row' => $row, 'reason' => 'Siswa tidak ditemukan (cocokkan NISN/NIPD).', 'value' => $lineLabel];
                $skipped++;
                continue;
            }

            $semester = $this->normalizeSemester($data['semester'] ?? null);
            if (! $semester) {
                $errors[] = ['row' => $row, 'reason' => 'Semester wajib diisi (Ganjil/Genap).', 'value' => $lineLabel];
                $skipped++;
                continue;
            }

            $ta = $this->resolveTahunAjaran($data['tahun_ajaran'] ?? null);
            if (! $ta) {
                $errors[] = ['row' => $row, 'reason' => 'Tahun ajaran tidak ditemukan di master (contoh: 2026/2027).', 'value' => $lineLabel];
                $skipped++;
                continue;
            }

            $tanggal = $this->parseDate($data['tanggal_periode'] ?? null);
            if (! $tanggal) {
                $errors[] = ['row' => $row, 'reason' => 'Tanggal pemeriksaan tidak valid/kosong.', 'value' => $lineLabel];
                $skipped++;
                continue;
            }

            $tinggi = $this->toFloat($data['tinggi_badan'] ?? null);
            $berat = $this->toFloat($data['berat_badan'] ?? null);
            $lingkar = $this->toFloat($data['lingkar_kepala'] ?? null);
            $catatan = trim((string) ($data['catatan'] ?? ''));

            if ($tinggi === null && $berat === null && $lingkar === null) {
                $errors[] = ['row' => $row, 'reason' => 'Minimal isi salah satu: tinggi badan, berat badan, atau lingkar kepala.', 'value' => $lineLabel];
                $skipped++;
                continue;
            }

            if (($tinggi !== null && ($tinggi < 50 || $tinggi > 250))
                || ($berat !== null && ($berat < 10 || $berat > 150))
                || ($lingkar !== null && ($lingkar < 30 || $lingkar > 70))) {
                $errors[] = ['row' => $row, 'reason' => 'Nilai ukuran di luar rentang wajar.', 'value' => $lineLabel];
                $skipped++;
                continue;
            }

            $payload = [
                'siswa_id' => $siswa->id,
                'tanggal_periode' => $tanggal,
                'tinggi_badan' => $tinggi,
                'berat_badan' => $berat,
                'lingkar_kepala' => $lingkar,
                'catatan' => $catatan !== '' ? $catatan : null,
                'semester' => $semester,
                'tahun_ajaran' => $ta->tahun_ajaran,
                'tahun_ajaran_id' => $ta->id,
                'created_by' => Auth::id(),
            ];

            try {
                DB::transaction(function () use ($payload, &$success, &$updated) {
                    $existing = PengukuranPeriodik::query()
                        ->where('siswa_id', $payload['siswa_id'])
                        ->whereDate('tanggal_periode', $payload['tanggal_periode'])
                        ->where('semester', $payload['semester'])
                        ->where('tahun_ajaran_id', $payload['tahun_ajaran_id'])
                        ->first();

                    if ($existing) {
                        $existing->fill($payload);
                        $existing->save();
                        $updated++;
                    } else {
                        PengukuranPeriodik::create($payload);
                        $success++;
                    }
                });
            } catch (\Throwable $e) {
                $errors[] = ['row' => $row, 'reason' => 'Gagal simpan: ' . $e->getMessage(), 'value' => $lineLabel];
                $skipped++;
            }

            $debugRows[] = ['row' => $row, 'siswa_id' => $siswa->id, 'nisn' => $siswa->nisn];
        }

        $debugDir = storage_path('app/private/siskedo/import-debug');
        if (! is_dir($debugDir)) {
            @mkdir($debugDir, 0775, true);
        }
        $debugFile = $debugDir . '/last-import-kesehatan-debug.json';
        @file_put_contents($debugFile, json_encode(['header_row' => $headerRow, 'field_map' => $fieldMap, 'rows' => $debugRows, 'errors' => $errors], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return [
            'total' => $total,
            'success' => $success,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
            'debugFile' => $debugFile,
        ];
    }

    private function normalizeHeader(string $value): string
    {
        $value = strtolower(trim($value));
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;
        return $value;
    }

    /** @param array<string,string> $fieldMap */
    private function extractRow($worksheet, int $row, array $fieldMap, int $highestColumnIndex): ?array
    {
        $data = [];
        $hasValue = false;
        for ($c = 1; $c <= $highestColumnIndex; $c++) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
            if (! isset($fieldMap[$col])) {
                continue;
            }
            $cell = $worksheet->getCell($col . $row);
            $raw = $cell->getValue();
            $formatted = (string) $cell->getFormattedValue();
            $val = $raw ?? $formatted;
            if (is_string($val)) {
                $val = trim($val);
            }
            if ($val !== null && $val !== '') {
                $hasValue = true;
            }
            $data[$fieldMap[$col]] = $val;
        }

        return $hasValue ? $data : null;
    }

    /** @param array<string,mixed> $data */
    private function resolveSiswa(array $data): ?Siswa
    {
        $nisn = preg_replace('/\D+/', '', (string) ($data['nisn'] ?? ''));
        if ($nisn !== '') {
            $s = Siswa::query()->where('nisn', $nisn)->first();
            if ($s) return $s;
        }
        $nipd = trim((string) ($data['nipd'] ?? ''));
        if ($nipd !== '') {
            $s = Siswa::query()->where('nipd', $nipd)->first();
            if ($s) return $s;
        }
        return null;
    }

    private function normalizeSemester(mixed $value): ?string
    {
        $v = strtolower(trim((string) $value));
        return match ($v) {
            'ganjil', '1', 'semester 1', 'smt 1' => 'Ganjil',
            'genap', '2', 'semester 2', 'smt 2' => 'Genap',
            default => null,
        };
    }

    private function resolveTahunAjaran(mixed $value): ?TahunAjaran
    {
        $v = trim((string) $value);
        if ($v === '') return null;
        $v = str_replace(['-', ' '], ['/', ''], $v);
        if (preg_match('/^(\d{4})\/(\d{2})$/', $v, $m)) {
            $v = $m[1] . '/20' . $m[2];
        }
        return TahunAjaran::query()->where('tahun_ajaran', $v)->first();
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null || $value === '') return null;
        if (is_numeric($value)) {
            try {
                $dt = ExcelDate::excelToDateTimeObject((float) $value);
                return $dt->format('Y-m-d');
            } catch (\Throwable) {
                // fallthrough
            }
        }
        $s = trim((string) $value);
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'm/d/Y', 'd M Y'] as $fmt) {
            try {
                $dt = \Carbon\Carbon::createFromFormat($fmt, $s);
                if ($dt !== false) return $dt->format('Y-m-d');
            } catch (\Throwable) {
            }
        }
        try {
            return \Carbon\Carbon::parse($s)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    private function toFloat(mixed $value): ?float
    {
        if ($value === null || $value === '') return null;
        $s = trim((string) $value);
        if ($s === '') return null;
        $s = str_replace([' ', ','], ['', '.'], $s);
        // if had both comma and dot thousand separators like 1.234,56
        if (substr_count((string) $value, ',') === 1 && substr_count((string) $value, '.') >= 1) {
            $s = str_replace('.', '', (string) $value);
            $s = str_replace(',', '.', $s);
        }
        if (! is_numeric($s)) return null;
        return round((float) $s, 2);
    }
}
