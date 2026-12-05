<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Models\Siswa;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

class SiswaImportService
{
    /**
     * Mapping header (key sudah di-normalisasi: trim + lowercase) → field target.
     *
     * Field siswa: nama_lengkap, nisn, dll.
     * Khusus orang tua: __ayah / __ibu / __wali akan diproses jadi OrangTuaWali.
     */
    private static array $columnMap = [
        'nama_lengkap'          => 'nama_lengkap',
        'nik'                   => 'nik',
        'nisn'                  => 'nisn',
        'nipd'                  => 'nipd',
        'jenis_kelamin'         => 'jenis_kelamin',
        'tempat_lahir'          => 'tempat_lahir',
        'tanggal_lahir'         => 'tanggal_lahir',
        'agama'                 => 'agama',
        'kewarganegaraan'       => 'kewarganegaraan',
        'anak_ke'               => 'anak_ke_berapa',
        'anak_ke_berapa'        => 'anak_ke_berapa',
        'jumlah_saudara'        => 'jumlah_saudara_kandung',
        'jumlah_saudara_kandung' => 'jumlah_saudara_kandung',
        'no_kk'                 => 'no_kk',
        'alamat'                => 'alamat_jalan',
        'alamat_jalan'          => 'alamat_jalan',
        'rt'                    => 'rt',
        'rw'                    => 'rw',
        'dusun'                 => 'nama_dusun',
        'nama_dusun'            => 'nama_dusun',
        'kelurahan'             => 'kelurahan',
        'kecamatan'             => 'kecamatan',
        'kode_pos'              => 'kode_pos',
        'no_telepon'            => 'no_hp',
        'no_hp'                 => 'no_hp',
        'email'                 => 'email',
        'asal_sekolah'          => 'sekolah_asal',
        'sekolah_asal'          => 'sekolah_asal',
        'status'                => 'status',
        'tanggal_masuk'         => 'tanggal_masuk',
        'layak_pip'             => 'layak_pip',
        'penerima_kip'          => 'penerima_kip',
        'tempat_tinggal'        => 'tempat_tinggal',
        'moda_transportasi'     => 'moda_transportasi',
        // Orang tua / wali
        'nama_ayah'             => 'ayah',
        'nama_ibu'              => 'ibu',
        'nama_wali'             => 'wali',
        'ayah_nama'             => 'ayah',
        'ibu_nama'              => 'ibu',
        'wali_nama'             => 'wali',
        'nik_ayah'              => 'nik_ayah',
        'nik_ibu'               => 'nik_ibu',
        'nik_wali'              => 'nik_wali',
        'tahun_lahir_ayah'      => 'tahun_lahir_ayah',
        'tahun_lahir_ibu'       => 'tahun_lahir_ibu',
        'tahun_lahir_wali'      => 'tahun_lahir_wali',
        'pekerjaan_ayah'        => 'pekerjaan_ayah',
        'pekerjaan_ibu'         => 'pekerjaan_ibu',
        'pekerjaan_wali'        => 'pekerjaan_wali',
        'pendidikan_ayah'       => 'pendidikan_ayah',
        'pendidikan_ibu'        => 'pendidikan_ibu',
        'pendidikan_wali'       => 'pendidikan_wali',
        'penghasilan_ayah'      => 'penghasilan_ayah',
        'penghasilan_ibu'       => 'penghasilan_ibu',
        'penghasilan_wali'      => 'penghasilan_wali',
        'penghasilan_ortu'      => 'penghasilan_ortu',
    ];

    /**
     * Alias Dapodik (nama Indonesia, huruf besar) → kunci field.
     * Digunakan saat user copas hasil unduh Dapodik dengan header Indonesia.
     */
    private static array $dapodikAliasMap = [
        'NISN'             => 'nisn',
        'NIK'              => 'nik',
        'NAMA'             => 'nama_lengkap',
        'NAMA LENGKAP'     => 'nama_lengkap',
        'NAMA SISWA'       => 'nama_lengkap',
        'TEMPAT LAHIR'     => 'tempat_lahir',
        'TANGGAL LAHIR'    => 'tanggal_lahir',
        'JENIS KELAMIN'    => 'jenis_kelamin',
        'AGAMA'            => 'agama',
        'KEWARGANEGARAAN'  => 'kewarganegaraan',
        'ANAK KE'          => 'anak_ke_berapa',
        'JUMLAH SAUDARA'   => 'jumlah_saudara_kandung',
        'NO KK'            => 'no_kk',
        'ALAMAT'           => 'alamat_jalan',
        'KODE POS'         => 'kode_pos',
        'NO TELEPON'       => 'no_hp',
        'EMAIL'            => 'email',
        'SEKOLAH ASAL'     => 'sekolah_asal',
        'STATUS'           => 'status',
        'TANGGAL MASUK'    => 'tanggal_masuk',
        'LAYAK PIP'        => 'layak_pip',
        'PENERIMA KIP'     => 'penerima_kip',
        'NAMA AYAH'        => 'ayah',
        'NAMA IBU'         => 'ibu',
        'NAMA WALI'        => 'wali',
        'PEKERJAAN AYAH'   => 'pekerjaan_ayah',
        'PEKERJAAN IBU'    => 'pekerjaan_ibu',
        'PENDIDIKAN AYAH'  => 'pendidikan_ayah',
        'PENDIDIKAN IBU'   => 'pendidikan_ibu',
        'PENGHASILAN ORTU' => 'penghasilan_ortu',
    ];

    /** Field wajib (tidak boleh kosong). */
    private static array $requiredFields = [
        'nama_lengkap',
        'nisn',
        'nik',
        'tempat_lahir',
        'tanggal_lahir',
        'agama',
        'alamat_jalan',
        'status',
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
     *   errorsDetail:array<int, array{row:int, reason:string, value:string}>,
     * }
     */
    public function import(): array
    {
        $resolver = app(ReferenceResolver::class);

        $spreadsheet = IOFactory::load($this->tempFilePath);
        $worksheet = $spreadsheet->getSheet(0);
        $highestRow = (int) $worksheet->getHighestRow();
        $highestColumn = $worksheet->getHighestColumn();

        // ── 1. Baca header (baris 1) → mapping kolom ──
        $fieldMap = []; // colLetter => fieldKey
        $debugHeaders = [];
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
        for ($i = 1; $i <= $highestColumnIndex; $i++) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $raw = $worksheet->getCell($col . '1')->getValue();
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

        // DEBUG: tulis info baca file ke storage agar bisa dicek
        $debugPayload = [
            'timestamp' => date('Y-m-d H:i:s'),
            'temp_file_path' => $this->tempFilePath,
            'highest_row' => $highestRow,
            'highest_column' => $highestColumn,
            'highest_column_index' => $highestColumnIndex,
            'headers' => $debugHeaders,
            'field_map' => $fieldMap,
        ];

        // ── 2. Proses baris data (mulai baris 2) ──
        $validRows = [];
        $errorsDetail = [];
        $skipped = 0;
        $debugRows = [];

        for ($row = 2; $row <= $highestRow; $row++) {
            $rowData = $this->extractRow($worksheet, $row, $fieldMap);
            $debugRows[] = [
                'row' => $row,
                'data' => $rowData,
            ];
            if ($rowData === null) {
                $skipped++; // baris kosong total
                continue;
            }

            // Validasi field wajib
            $missing = $this->validateRequired($rowData);
            if (!empty($missing)) {
                $errorsDetail[] = [
                    'row' => $row,
                    'reason' => 'Field wajib kosong: ' . implode(', ', $missing),
                    'value' => $rowData['nama_lengkap'] ?? $rowData['nisn'] ?? '',
                ];
                continue;
            }

            // Duplikat NIK / NISN
            $dup = $this->findDuplicate($rowData);
            if ($dup !== null) {
                $errorsDetail[] = [
                    'row' => $row,
                    'reason' => $dup,
                    'value' => $rowData['nama_lengkap'] ?? '',
                ];
                continue;
            }

            // Map referensi & konversi tipe
            $mapped = $this->mapRow($rowData, $resolver);
            if (isset($mapped['__error'])) {
                $errorsDetail[] = [
                    'row' => $row,
                    'reason' => $mapped['__error'],
                    'value' => $rowData['nama_lengkap'] ?? '',
                ];
                continue;
            }

            $validRows[] = [
                'siswa'  => $mapped['__siswa'],
                'ortu'   => $mapped['__ortu'],
                'raw'    => $rowData,
            ];
        }

        // ── 3. Simpan (chunk 50, transaksi per chunk) ──
        $success = 0;
        $chunks = array_chunk($validRows, 50, true);
        foreach ($chunks as $chunk) {
            try {
                \Illuminate\Support\Facades\DB::transaction(function () use ($chunk, $resolver, &$success) {
                    foreach ($chunk as $item) {
                        $siswa = Siswa::create($item['siswa']);
                        $this->saveOrangTua($siswa, $item['ortu'], $resolver);
                        $success++;
                    }
                });
            } catch (Throwable $e) {
                // Jika satu chunk gagal, catat dan lanjut chunk berikutnya
                foreach ($chunk as $item) {
                    $errorsDetail[] = [
                        'row' => 0,
                        'reason' => 'Gagal menyimpan: ' . $e->getMessage(),
                        'value' => $item['raw']['nama_lengkap'] ?? '',
                    ];
                }
            }
        }

        // ── 4. Tulis log error (CSV) ──
        $errorLogPath = null;
        if (!empty($errorsDetail)) {
            $errorLogPath = $this->writeErrorLog($errorsDetail);
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        // DEBUG: simpan payload debug
        $debugPayload['rows_debug'] = $debugRows;
        $debugPayload['errors'] = $errorsDetail;
        $debugPayload['success'] = $success;
        $debugDir = storage_path('app/private/siskedo/import-debug');
        if (!is_dir($debugDir)) {
            mkdir($debugDir, 0755, true);
        }
        file_put_contents($debugDir . '/last-import-debug.json', json_encode($debugPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return [
            'success'       => $success,
            'errors'        => count($errorsDetail),
            'totalRows'     => $highestRow - 1,
            'errorLogPath'  => $errorLogPath,
            'errorsDetail'  => $errorsDetail,
            'skippedEmpty'  => $skipped,
            'debugFile'     => $debugDir . '/last-import-debug.json',
        ];
    }

    // ═══════════════════════════════════════════════════════════════════
    //  HELPER
    // ═══════════════════════════════════════════════════════════════════

    /** Cocokkan header mentah ke field target (langsung / alias Dapodik). */
    private function resolveHeaderField(string $raw): ?string
    {
        $lower = strtolower(trim($raw));
        $upper = strtoupper(trim($raw));

        if (isset(self::$columnMap[$lower])) {
            return self::$columnMap[$lower];
        }
        if (isset(self::$dapodikAliasMap[$upper])) {
            return self::$dapodikAliasMap[$upper];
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
                // Hanya set null jika field belum pernah di-set sama sekali
                if (!array_key_exists($field, $data)) {
                    $data[$field] = null;
                }
                continue;
            }
            // Hanya set value jika field BELUM diisi (hindari overwrite oleh kolom lain)
            // Tapi jika sebelumnya null (dari kolom lain), boleh diisi dengan nilai nyata
            if (!array_key_exists($field, $data) || $data[$field] === null || $data[$field] === '') {
                $data[$field] = $this->normalizeCell($value, $cell);
            }
        }

        // Baris dianggap kosong jika semua nilai null/kosong
        $nonEmpty = array_filter($data, fn ($v) => $v !== null && $v !== '');
        return empty($nonEmpty) ? null : $data;
    }

    /** Normalisasi nilai sel (tanggal Excel, string, angka). */
    private function normalizeCell(mixed $value, $cell): mixed
    {
        if (is_string($value)) {
            return trim($value);
        }
        if ($cell->getDataType() === DataType::TYPE_NUMERIC && is_numeric($value)) {
            $num = (float) $value;
            // HINDARI: Konversi kecil menjadi tanggal Excel (masalah NIK/NISN & field opsional)
            // Jika nilai <= 1000, anggap sebagai angka biasa, bukan serial tanggal
            // Ini menyembuhkan: rt=1900-03-05, rw=1900-01-29, anak_ke_berapa=1900-01-01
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
            // Jika nilai sangat besar (15+ digit), jangan konversi (NIK/NISN)
            if ($num >= 100000000000000) {
                return (string) $num;
            }
            return $value;
        }
        if ($cell->getDataType() === DataType::TYPE_DATE) {
            try {
                return ExcelDate::excelToDateTimeObject($value)->format('Y-m-d');
            } catch (Throwable) {
                return (string) $value;
            }
        }
        return $value;
    }

    /** Cek field wajib; kembalikan daftar nama field yang kosong. */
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

    /** Cek duplikat NIK / NISN (pakai hash untuk NIK). */
    private function findDuplicate(array $data): ?string
    {
        $nik = $data['nik'] ?? null;
        $nisn = $data['nisn'] ?? null;

        if ($nik) {
            $hash = hash('sha256', (string) $nik);
            $exists = Siswa::where('nik_hash', $hash)->exists();
            if ($exists) {
                return 'NIK sudah terdaftar di database';
            }
        }
        if ($nisn) {
            $exists = Siswa::where('nisn', (string) $nisn)->exists();
            if ($exists) {
                return 'NISN sudah terdaftar di database';
            }
        }
        return null;
    }

    /** Map baris mentah → data siswa + orang tua (resolve referensi, enum, boolean). */
    private function mapRow(array $rowData, ReferenceResolver $resolver): array
    {
        $siswa = [];
        $ortu = [];

        // ── Field siswa biasa ──
        $plainFields = [
            'nama_lengkap', 'nisn', 'nipd', 'tempat_lahir', 'tanggal_lahir',
            'kewarganegaraan', 'anak_ke_berapa', 'jumlah_saudara_kandung',
            'alamat_jalan', 'rt', 'rw', 'nama_dusun', 'kelurahan', 'kecamatan',
            'kode_pos', 'no_hp', 'email', 'sekolah_asal', 'tanggal_masuk',
        ];
        foreach ($plainFields as $f) {
            if (array_key_exists($f, $rowData)) {
                $siswa[$f] = $rowData[$f] !== '' ? $rowData[$f] : null;
            }
        }

        // NIK / No KK: simpan polos, model yang enkripsi + hash
        if (!empty($rowData['nik'])) {
            $siswa['nik'] = (string) $rowData['nik'];
        }
        if (!empty($rowData['no_kk'])) {
            $siswa['no_kk'] = (string) $rowData['no_kk'];
        }

        // Jenis kelamin → enum L/P
        $jk = strtoupper(trim((string) ($rowData['jenis_kelamin'] ?? '')));
        if (in_array($jk, ['L', 'P'], true)) {
            $siswa['jenis_kelamin'] = $jk;
        } elseif (str_contains($jk, 'LAKI')) {
            $siswa['jenis_kelamin'] = 'L';
        } elseif (str_contains($jk, 'PEREMPUAN') || str_contains($jk, 'WANITA')) {
            $siswa['jenis_kelamin'] = 'P';
        } else {
            $siswa['jenis_kelamin'] = 'L';
        }

        // Tanggal: normalisasi string → Y-m-d
        foreach (['tanggal_lahir', 'tanggal_masuk'] as $f) {
            if (!empty($siswa[$f])) {
                $siswa[$f] = $this->normalizeDate($siswa[$f]);
            }
        }

        // Status enum
        $status = strtolower(trim((string) ($rowData['status'] ?? 'aktif')));
        $siswa['status'] = in_array($status, ['aktif', 'lulus', 'pindah', 'keluar'], true)
            ? $status : 'aktif';

        // Boolean
        $siswa['layak_pip'] = $this->toBool($rowData['layak_pip'] ?? null);
        $siswa['penerima_kip'] = $this->toBool($rowData['penerima_kip'] ?? null);

        // ── Referensi ──
        if (!empty($rowData['agama'])) {
            $r = $resolver->resolve('agama', (string) $rowData['agama']);
            if (!$r['found']) {
                return ['__error' => "Agama '" . $rowData['agama'] . "' tidak ditemukan di referensi"];
            }
            $siswa['agama_id'] = $r['id'];
        }
        if (!empty($rowData['tempat_tinggal'])) {
            $r = $resolver->resolve('tempat_tinggal', (string) $rowData['tempat_tinggal']);
            if ($r['found']) {
                $siswa['tempat_tinggal_id'] = $r['id'];
            }
            // tidak wajib; jika tidak ketemu biarkan null
        }
        if (!empty($rowData['moda_transportasi'])) {
            $r = $resolver->resolve('moda_transportasi', (string) $rowData['moda_transportasi']);
            if ($r['found']) {
                $siswa['moda_transportasi_id'] = $r['id'];
            }
        }

        // ── Orang tua / wali ──
        $ortuMap = [
            'ayah' => ['nama' => 'ayah', 'pekerjaan' => 'pekerjaan_ayah', 'pendidikan' => 'pendidikan_ayah'],
            'ibu'  => ['nama' => 'ibu', 'pekerjaan' => 'pekerjaan_ibu', 'pendidikan' => 'pendidikan_ibu'],
            'wali' => ['nama' => 'wali', 'pekerjaan' => null, 'pendidikan' => null],
        ];
        foreach ($ortuMap as $hubungan => $cols) {
            $nama = $rowData[$cols['nama']] ?? null;
            if ($nama === null || trim((string) $nama) === '') {
                continue;
            }
            $entry = ['nama' => trim((string) $nama)];
            if ($cols['pekerjaan'] && !empty($rowData[$cols['pekerjaan']])) {
                $r = $resolver->resolve('pekerjaan', (string) $rowData[$cols['pekerjaan']]);
                if ($r['found']) {
                    $entry['pekerjaan_id'] = $r['id'];
                }
            }
            if ($cols['pendidikan'] && !empty($rowData[$cols['pendidikan']])) {
                $r = $resolver->resolve('pendidikan', (string) $rowData[$cols['pendidikan']]);
                if ($r['found']) {
                    $entry['pendidikan_id'] = $r['id'];
                }
            }
            // Penghasilan ortu → terapkan ke ayah & ibu (satu nilai gabungan dari Dapodik)
            if (!empty($rowData['penghasilan_ortu']) && in_array($hubungan, ['ayah', 'ibu'], true)) {
                $r = $resolver->resolve('penghasilan', (string) $rowData['penghasilan_ortu']);
                if ($r['found']) {
                    $entry['penghasilan_id'] = $r['id'];
                }
            }
            $ortu[$hubungan] = $entry;
        }

        return ['__siswa' => $siswa, '__ortu' => $ortu];
    }

    /** Simpan relasi orang tua/wali setelah siswa tercipta. */
    private function saveOrangTua(Siswa $siswa, array $ortu, ReferenceResolver $resolver): void
    {
        foreach ($ortu as $hubungan => $entry) {
            $siswa->orangTuaWali()->updateOrCreate(
                ['hubungan' => $hubungan],
                [
                    'nama' => $entry['nama'] ?? null,
                    'pekerjaan_id' => $entry['pekerjaan_id'] ?? null,
                    'pendidikan_id' => $entry['pendidikan_id'] ?? null,
                    'penghasilan_id' => $entry['penghasilan_id'] ?? null,
                ]
            );
        }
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
        // Coba beberapa format umum
        foreach (['d/m/Y', 'd-m-Y', 'Y/m/d', 'd M Y'] as $format) {
            $ts = strtotime(str_replace('/', '-', (string) $value));
            if ($ts !== false) {
                return date('Y-m-d', $ts);
            }
        }
        return null;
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
        // BOM UTF-8 agar Excel membuka dengan benar
        fwrite($fp, "\xEF\xBB\xBF");
        fputcsv($fp, ['Baris Excel', 'Nama', 'Alasan Gagal']);
        foreach ($errors as $e) {
            fputcsv($fp, [$e['row'], $e['value'], $e['reason']]);
        }
        fclose($fp);
        return $path;
    }
}