<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Models\ProgramBantuan;
use App\Models\Siswa;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;
use App\Services\Import\ReferenceResolver;

/**
 * Service import Excel hasil unduh dari SIPINTAR untuk program bantuan.
 *
 * Mapping header yang diproses (case-insensitive + alias Dapodik):
 * - peserta_didik_id  => cari siswa berdasarkan uuid/nisn
 * - nisn              => cari siswa
 * - nama_pd           => validasi/sinkron nama (opsional, hanya catatan)
 * - nominal           => besaran_dana
 * - no_rekening       => catatan rekening (opsional)
 * - nomor_sk          => nomor surat keterangan
 * - tanggal_sk        => tanggal surat keterangan
 * - nama_rekening     => nama rekening (opsional)
 * - status_cair       => status sudah cair / belum
 * - no_KIP            => no KIP (opsional)
 * - no_KKS            => no KK (opsional)
 * - no_KPS            => no KPS (opsional)
 * - virtual_acc       => virtual account (opsional)
 * - nama_kartu        => nama kartu (opsional)
 * - semester_id       => semester (opsional)
 * - layak_pip         => boolean layak/ tidak layak
 * - keterangan_pencairan => keterangan pencairan (opsional)
 * - confirmation_text => te konfirmasi (opsional)
 * - tahap_keterangan  => tahap keterangan (opsional)
 * - nama_pengusul     => nama pengusul (opsional)
 *
 * Alur:
 * 1. Baca header Excel → mapping ke field target.
 * 2. Setiap baris: cari siswa berdasarkan nisn/uuid → dapatkan siswa_id.
 * 3. Jika siswa tidak ditemukan → lewati baris dengan catatan.
 * 4. Cek apakah record siswa_program_bantuan sudah ada (siswa_id + tahun_terima).
 * 5. Jika ada → update; jika belum → create.
 * 6. Simpan transaksi per chunk, tulis log error CSV.
 */
class PipImportService
{
    /** Mapping header mentah (trim + lowercase) → field target. */
    private static array $columnMap = [
        'peserta_didik_id'   => 'peserta_didik_id',
        'sekolah_id'         => 'sekolah_id',
        'npsn'               => 'npsn',
        'nomenklatur'        => 'nomenklatur',
        'kelas'              => 'kelas',
        'rombel'             => 'rombel',
        'nama_pd'            => 'nama_pd',
        'nama_ayah'            => 'nama_ayah',
        'nama_ibu'             => 'nama_ibu',
        'nama_ibu_kandung'     => 'nama_rekening',
        'tanggal_lahir'      => 'tanggal_lahir',
        'tempat_lahir'       => 'tempat_lahir',
        'nisn'               => 'nisn',
        'nik'                => 'nik',
        'jenis_kelamin'      => 'jenis_kelamin',
        'nominal'            => 'nominal',
        'no_rekening'        => 'no_rekening',
        'nomor_sk'           => 'nomor_sk',
        'tanggal_sk'         => 'tanggal_sk',
        'nama_rekening'      => 'nama_rekening',
        'status_cair'        => 'status_cair',
        'no_KIP'             => 'no_KIP',
        'no_KKS'             => 'no_KKS',
        'no_KPS'             => 'no_KPS',
        'virtual_acc'        => 'virtual_acc',
        'nama_kartu'         => 'nama_kartu',
        'semester_id'        => 'semester_id',
        'layak_pip'          => 'layak_pip',
        'keterangan_pencairan' => 'keterangan_pencairan',
        'confirmation_text'  => 'confirmation_text',
        'tahap_keterangan'   => 'tahap_keterangan',
        'tahap_id'            => 'tahap',
        'nama_pengusul'      => 'nama_pengusul',
        // Alias Dapodik (header besar/tersebut)
        'NISN'               => 'nisn',
        'NAMA'               => 'nama_pd',
        'NAMA LENGKAP'       => 'nama_pd',
        'NAMA PESERTA DIDIK' => 'nama_pd',
        'NAMA AYAH'          => 'nama_ayah',
        'NAMA IBU'           => 'nama_ibu',
        'NAMA IBU KANDUNG'   => 'nama_rekening',
        'NOMENKLATUR'        => 'jenis_bantuan',
        'NOMINAL'            => 'nominal',
        'NO REKENING'        => 'no_rekening',
        'NOMOR SK'           => 'nomor_sk',
        'TANGGAL SK'         => 'tanggal_sk',
        'NAMA REKENING'      => 'nama_rekening',
        'STATUS CAIR'        => 'status_cair',
        'NO KIP'             => 'no_KIP',
        'NO KK'              => 'no_KKS',
        'NO KPS'             => 'no_KPS',
        'VIRTUAL ACC'        => 'virtual_acc',
        'NAMA KARTU'         => 'nama_kartu',
        'SEMESTER'           => 'semester_id',
        'LAYAK PIP'          => 'layak_pip',
        'KETERANGAN_PENCAIRAN' => 'keterangan_pencairan',
        'CONFIRMATION TEXT'  => 'confirmation_text',
        'TAHAP KETERANGAN'   => 'tahap_keterangan',
        'NAMA PENGUSUL'      => 'nama_pengusul',
    ];

    /** Field wajib: setidaknya nisn atau peserta_didik_id wajib ada. */
    private static array $requiredFields = [
        'nisn',
        'nominal',
    ];

    private string $tempFilePath;

    public function __construct(string $tempFilePath)
    {
        $this->tempFilePath = $tempFilePath;
    }

    /** 
     * Jalankan import penuh. 
     * 
     * @return array{
     *   success:int,
     *   errors:int,
     *   totalRows:int,
     *   errorLogPath:?string,
     *   errorsDetail:array<int, array{row:int, reason:string, value:string, siswa_id?:int, nisn?:string}>, 
     * } 
     */
    public function import(): array
    {
        $resolver = app(ReferenceResolver::class);

        $spreadsheet = IOFactory::load($this->tempFilePath);
        $worksheet = $spreadsheet->getSheet(0);
        $highestRow = (int) $worksheet->getHighestRow();
        $highestColumn = $worksheet->getHighestColumn();

        // 0. Deteksi baris header otomatis (SIPINTAR kadang punya 1-2 baris judul di atas).
        //    Cari baris (maks 10 baris pertama) yang mengandung minimal 2 header dikenali.
        $headerRow = 1;
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
        for ($r = 1; $r <= min(10, $highestRow); $r++) {
            $matched = 0;
            for ($i = 1; $i <= $highestColumnIndex; $i++) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
                $raw = $worksheet->getCell($col . $r)->getValue();
                if ($raw !== null && trim((string) $raw) !== '') {
                    if ($this->resolveHeaderField(trim((string) $raw)) !== null) {
                        $matched++;
                    }
                }
            }
            if ($matched >= 2) {
                $headerRow = $r;
                break;
            }
        }

        // 1. Baca header (baris headerRow) → mapping kolom
        $fieldMap = [];
        $debugHeaders = [];
        for ($i = 1; $i <= $highestColumnIndex; $i++) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $raw = $worksheet->getCell($col . $headerRow)->getValue();
            $rawStr = $raw === null ? null : (string) $raw;
            $field = null;
            if ($rawStr !== null && trim($rawStr) !== '') {
                $field = $this->resolveHeaderField(trim($rawStr));
                if ($field !== null) {
                    $fieldMap[$col] = $field;
                }
            }
            $debugHeaders[] = [
                'col' => $col,
                'raw' => $rawStr,
                'mapped_to' => $field,
            ];
        }

        // 2. Proses baris data (mulai baris setelah header)
        $validRows = [];
        $errorsDetail = [];
        $skipped = 0;

        for ($row = $headerRow + 1; $row <= $highestRow; $row++) {
            $rowData = $this->extractRow($worksheet, $row, $fieldMap);
            if ($rowData === null) {
                $skipped++;
                continue;
            }

            // Cari NISN: pertama dari field nisn, kalau kosong cari dari peserta_didik_id (uuid → siswa)
            $nisn = $rowData['nisn'] ?? null;
            $pesertaDidikId = $rowData['peserta_didik_id'] ?? null;
            $siswa = null;

            if (empty($nisn) && !empty($pesertaDidikId)) {
                // Coba cari siswa berdasarkan UUID dari peserta_didik_id
                $siswa = Siswa::where('uuid', strtolower(trim($pesertaDidikId)))->first();
                if ($siswa) {
                    $nisn = $siswa->nisn;
                }
            }

            if (empty($nisn)) {
                $errorsDetail[] = [
                    'row' => $row,
                    'reason' => 'Field wajib kosong: nisn (atau dapatkan dari peserta_didik_id)',
                    'value' => $rowData['nama_pd'] ?? $rowData['nisn'] ?? '',
                ];
                continue;
            }

            // Cari atau buat record siswa (jika via uuid lookup, pastikan siswa ada di DB)
            if ($siswa === null) {
                // Cari berdasarkan nisn di DB
                $siswa = Siswa::where('nisn', $nisn)->first();
                if ($siswa === null) {
                    $errorsDetail[] = [
                        'row' => $row,
                        'reason' => 'Siswa NISN ' . $nisn . ' tidak ditemukan di sistem SISKEDO',
                        'value' => $rowData['nama_pd'] ?? '',
                    ];
                    continue;
                }
            }
            $siswaId = $siswa->id;

            // Validasi nominal
            $nominal = $rowData['nominal'] ?? 0;
            if (!is_numeric($nominal)) {
                $errorsDetail[] = [
                    'row' => $row,
                    'reason' => 'Field nominal tidak valid: ' . $nominal,
                    'value' => $rowData['nama_pd'] ?? '',
                ];
                continue;
            }

            // Cek/buat record siswa_program_bantuan
            // Field: tahun_terima diambil dari tanggal_sk atau nilai default '2026'
            $tahunTerima = $rowData['tahun_terima'] ?? '2026';
            if (empty($tahunTerima)) {
                $tahunTerima = '2026';
            }

            $statusCair = $rowData['status_cair'] ?? 'aktif';
            $statusEnum = strtolower(trim((string) $statusCair));
            if (!in_array($statusEnum, ['aktif', 'verifikasi', 'cair', 'tolak'], true)) {
                $statusEnum = 'aktif';
            }

            $layakPip = $this->toBool($rowData['layak_pip'] ?? null);

            // Cari record existing
            $existing = \App\Models\SiswaProgramBantuan::where('siswa_id', $siswaId)
                ->where('tahun_terima', $tahunTerima)
                ->first();

            // Siapkan atribut bantuan dari row Excel.
            // Nilai string dibersihkan dari spasi & apostrof pembuka (khas Excel SIPINTAR).
            $clean = static function ($value): ?string {
                if ($value === null) {
                    return null;
                }
                $value = trim((string) $value);
                $value = ltrim($value, "'");
                return $value === '' ? null : $value;
            };

            // Nama ayah/ibu diambil dari Excel (snapshot data SIPINTAR).
            // Kolom nama_ibu_kandung pada SIPINTAR dipetakan ke key 'nama_rekening' di rowData,
            // jadi gunakan itu sebagai sumber nama ibu. Tolak nilai literal nama header.
            $namaAyah = $clean($rowData['nama_ayah'] ?? null);
            if ($namaAyah !== null && in_array(strtolower($namaAyah), ['nama_ayah', 'nama ayah'], true)) {
                $namaAyah = null;
            }

            $namaIbu = $clean($rowData['nama_ibu'] ?? $rowData['nama_rekening'] ?? null);
            if ($namaIbu !== null && in_array(strtolower($namaIbu), ['nama_rekening', 'nama ibu kandung', 'nama_ibu_kandung', 'nama_ibu', 'nama ibu'], true)) {
                $namaIbu = null;
            }

            $namaRekening = $clean($rowData['nama_rekening'] ?? null);
            if ($namaRekening !== null && in_array(strtolower($namaRekening), ['nama_rekening', 'nama ibu kandung', 'nama_ibu_kandung'], true)) {
                $namaRekening = null;
            }

            $attributes = [
                'siswa_id'             => $siswaId,
                'program_bantuan_id'   => $this->resolveProgramBantuan($rowData['jenis_bantuan'] ?? 'PIP', $resolver),
                'tahun_terima'         => $tahunTerima,
                'besaran_dana'         => (float) $nominal,
                'status'               => $statusEnum,
                'nisn'                 => $nisn,
                'tahap'                => $clean($rowData['tahap'] ?? null),
                'tahap_keterangan'     => $clean($rowData['tahap_keterangan'] ?? null),
                'kelas'                => $clean($rowData['kelas'] ?? null),
                'layak_pip'            => $layakPip,
                'no_rekening'          => $clean($rowData['no_rekening'] ?? null),
                'nama_rekening'        => $namaRekening,
                'nama_ayah'            => $namaAyah,
                'nama_ibu'             => $namaIbu,
                'status_cair'          => $clean($rowData['status_cair'] ?? null),
                'no_kip'               => $clean($rowData['no_KIP'] ?? $rowData['no_kip'] ?? null),
                'no_kks'               => $clean($rowData['no_KKS'] ?? $rowData['no_kks'] ?? null),
                'no_kps'               => $clean($rowData['no_KPS'] ?? $rowData['no_kps'] ?? null),
                'virtual_acc'          => $clean($rowData['virtual_acc'] ?? null),
                'nama_kartu'           => $clean($rowData['nama_kartu'] ?? null),
                'semester_id'          => $clean($rowData['semester_id'] ?? null),
                'keterangan_pencairan' => $clean($rowData['keterangan_pencairan'] ?? null),
                'confirmation_text'    => $clean($rowData['confirmation_text'] ?? null),
                'nomor_sk'             => $clean($rowData['nomor_sk'] ?? null),
                'tanggal_sk'           => $rowData['tanggal_sk'] !== null ? $this->normalizeDate($rowData['tanggal_sk']) : null,
                'nama_pengusul'        => $clean($rowData['nama_pengusul'] ?? null),
            ];

            if ($existing) {
                $existing->fill($attributes)->save();
            } else {
                \App\Models\SiswaProgramBantuan::create($attributes);
            }

            $validRows[] = [
                'siswa_id' => $siswaId,
                'nisn' => $nisn,
                'nama' => $rowData['nama_pd'] ?? '',
                'besaran_dana' => (float) $nominal,
                'status' => $statusEnum,
                'tahun' => $tahunTerima,
            ];
        }

        // 3. Simpan log error (CSV) jika ada
        $errorLogPath = null;
        if (!empty($errorsDetail)) {
            $errorLogPath = $this->writeErrorLog($errorsDetail);
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return [
            'success'       => count($validRows),
            'errors'        => count($errorsDetail),
            'totalRows'     => $highestRow - $headerRow,
            'errorLogPath'  => $errorLogPath,
            'errorsDetail'  => $errorsDetail,
            'skippedEmpty'  => $skipped,
        ];
    }

    /** Cocokkan header mentah ke field target (langsung / alias Dapodik). */
    private function resolveHeaderField(string $raw): ?string
    {
        $lower = strtolower(trim($raw));
        $upper = strtoupper(trim($raw));

        if (isset(self::$columnMap[$lower])) {
            return self::$columnMap[$lower];
        }
        if (isset(self::$columnMap[$upper])) {
            return self::$columnMap[$upper];
        }
        // Pencocokan longgar: header mengandung kunci
        foreach (self::$columnMap as $key => $field) {
            if (str_contains($lower, $key)) {
                return $field;
            }
        }
        return null;
    }

    /** Ekstrak satu baris data (null jika baris kosong). */
    private function extractRow($worksheet, int $row, array $fieldMap): ?array
    {
        $data = [];
        foreach ($fieldMap as $col => $field) {
            $cell = $worksheet->getCell($col . $row);
            $value = $cell->getValue();
            if ($value === null) {
                if (!array_key_exists($field, $data)) {
                    $data[$field] = null;
                }
                continue;
            }
            if (!array_key_exists($field, $data) || $data[$field] === null || $data[$field] === '') {
                $data[$field] = $this->normalizeCell($value, $cell);
            }
        }

        $nonEmpty = array_filter($data, fn ($v) => $v !== null && $v !== '');
        return empty($nonEmpty) ? null : $data;
    }

    /** Normalisasi nilai sel (tanggal Excel, string, angka). */
    private function normalizeCell(mixed $value, $cell): mixed
    {
        if (is_string($value)) {
            return trim($value);
        }
        if ($cell->getDataType() === \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC && is_numeric($value)) {
            $num = (float) $value;
            // Jika nilai <= 1000 anggap angka biasa, bukan serial tanggal
            if ($num > 0 && $num < 30000 && floor($num) == $num && $num > 1000) {
                try {
                    $date = ExcelDate::excelToDateTimeObject($value);
                    if ($date) {
                        return $date->format('Y-m-d');
                    }
                } catch (Throwable) {
                    // bukan tanggal, lanjut angka
                }
            }
            if ($num >= 100000000000000) {
                return (string) $num;
            }
            return $value;
        }
        if ($cell->getDataType() === \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_DATE) {
            try {
                return ExcelDate::excelToDateTimeObject($value)->format('Y-m-d');
            } catch (Throwable) {
                return (string) $value;
            }
        }
        return $value;
    }

    /** Cek field wajib. */
    private function validateRequired(array $data): array
    {
        $missing = [];
        foreach (self::$requiredFields as $field) {
            $value = $data[$field] ?? null;
            if ($value === null || (is_string($value) && trim($value) === '')) {
                $missing[] = $field;
            }
        }
        return $missing;
    }

    /** Cek duplikat nisn (pakai hash). */
    private function findDuplicateNisn(string $nisn): bool
    {
        $hash = hash('sha256', (string) $nisn);
        return \App\Models\Siswa::where('nik_hash', $hash)->exists();
    }

    /** Konversi nilai Ya/Tidak/1/0/true/false → bool. */
    private function toBool(mixed $value): bool
    {
        if ($value === null) {
            return false;
        }
        $v = strtolower(trim((string) $value));
        return in_array($v, ['ya', '1', 'true', 'y', 'yes'], true);
    }

    /** Normalisasi berbagai format tanggal ke Y-m-d. */
    private function normalizeDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }
        foreach (['d/m/Y', 'd-m-Y', 'Y/m/d', 'd M Y'] as $format) {
            $ts = strtotime(str_replace('/', '-', (string) $value));
            if ($ts !== false) {
                return date('Y-m-d', $ts);
            }
        }
        return null;
    }

    /** Resolve kode jenis bantuan (PIP/BSM/SiabazKu) ke program_bantuan_id. */
    private function resolveProgramBantuan(string $kode, ReferenceResolver $resolver): int
    {
        $kode = strtoupper(trim($kode));
        if (empty($kode)) {
            return 1; // default PIP
        }
        // Gunakan public resolve() yang sudah terpreload cache
        $resolved = $resolver->resolve('program_bantuan', $kode);
        if ($resolved['found']) {
            return (int) $resolved['id'];
        }
        // Fallback: cek apakah kode sudah ada di tabel program_bantuan
        $id = \App\Models\ProgramBantuan::where('kode', $kode)->value('id');
        if ($id) {
            return (int) $id;
        }
        // Default PIP jika tidak ditemukan
        return 1;
    }

    /** Tulis log error ke CSV privat; kembalikan path-nya. */
    private function writeErrorLog(array $errors): string
    {
        $dir = storage_path('app/private/siskedo/import-logs');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $path = $dir . '/import-errors-' . date('Ymd-His') . '-' . uniqid() . '.csv';
        $fp = fopen($path, 'w');
        fwrite($fp, "\xEF\xBB\xBF");
        fputcsv($fp, ['Baris Excel', 'Nama Siswa', 'NISN', 'Alasan Gagal']);
        foreach ($errors as $e) {
            fputcsv($fp, [$e['row'], $e['value'], $e['nisn'] ?? '', $e['reason']]);
        }
        fclose($fp);
        return $path;
    }
}