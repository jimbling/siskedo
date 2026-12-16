<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Models\Siswa;
use App\Services\MutasiMasukService;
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
        'nama'                  => 'nama_lengkap',
        'nik'                   => 'nik',
        'nisn'                  => 'nisn',
        'nipd'                  => 'nipd',
        'jk'                    => 'jenis_kelamin',
        'jenis_kelamin'         => 'jenis_kelamin',
        'tempat_lahir'          => 'tempat_lahir',
        'tanggal_lahir'         => 'tanggal_lahir',
        'agama'                 => 'agama',
        'kewarganegaraan'       => 'kewarganegaraan',
        'nama_negara'           => 'nama_negara',
        'anak_ke'               => 'anak_ke_berapa',
        'anak_ke_berapa'        => 'anak_ke_berapa',
        'anak_ke-berapa'        => 'anak_ke_berapa',
        'jumlah_saudara'        => 'jumlah_saudara_kandung',
        'jumlah_saudara_kandung'=> 'jumlah_saudara_kandung',
        'jml._saudara_kandung'  => 'jumlah_saudara_kandung',
        'jml_saudara_kandung'   => 'jumlah_saudara_kandung',
        'jml. saudara kandung'  => 'jumlah_saudara_kandung',
        'no_kk'                 => 'no_kk',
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
        'lintang'               => 'lintang',
        'bujur'                 => 'bujur',
        'telepon'               => 'telepon_rumah',
        'telepon_rumah'         => 'telepon_rumah',
        'no_telepon'            => 'no_hp',
        'hp'                    => 'no_hp',
        'no_hp'                 => 'no_hp',
        'e-mail'                => 'email',
        'email'                 => 'email',
        'asal_sekolah'          => 'sekolah_asal',
        'sekolah_asal'          => 'sekolah_asal',
        'status'                => 'status',
        'tanggal_masuk'         => 'tanggal_masuk',
        'tahun_masuk'           => 'tahun_masuk',
        'jenis_pendaftaran'     => 'jenis_pendaftaran',
        'layak_pip'             => 'layak_pip',
        'layak_pip_(usulan_dari_sekolah)' => 'layak_pip',
        'alasan_layak_pip'      => 'alasan_layak_pip',
        'alasan_menolak_pip'    => 'alasan_menolak_pip',
        'penerima_kip'          => 'penerima_kip',
        'nomor_kip'             => 'nomor_kip',
        'nama_di_kip'           => 'nama_di_kip',
        'penerima_kps'          => 'penerima_kps',
        'no._kps'               => 'no_kps',
        'no_kps'                => 'no_kps',
        'nomor_kks'             => 'nomor_kks',
        'no_registrasi_akta_lahir' => 'no_registrasi_akta_lahir',
        'no_seri_ijazah'        => 'no_seri_ijazah',
        'jarak_rumah_ke_sekolah_(km)' => 'jarak_rumah_ke_sekolah',
        'jarak_rumah_ke_sekolah' => 'jarak_rumah_ke_sekolah',
        'waktu_tempuh_jam'      => 'waktu_tempuh_jam',
        'waktu_tempuh_menit'    => 'waktu_tempuh_menit',
        'berat_badan'           => 'berat_badan',
        'tinggi_badan'          => 'tinggi_badan',
        'lingkar_kepala'        => 'lingkar_kepala',
        'kebutuhan_khusus'      => 'kebutuhan_khusus',
        'bank'                  => 'bank',
        'nomor_rekening_bank'   => 'nomor_rekening_bank',
        'rekening_atas_nama'    => 'rekening_atas_nama',
        'rombel_saat_ini'       => 'rombel_saat_ini',
        'no_peserta_ujian_nasional' => 'no_peserta_ujian_nasional',
        'skhun'                 => 'skhun',
        'tempat_tinggal'        => 'tempat_tinggal',
        'jenis_tinggal'         => 'tempat_tinggal',
        'moda_transportasi'     => 'moda_transportasi',
        'alat_transportasi'     => 'moda_transportasi',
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
        'jenjang_pendidikan_ayah' => 'pendidikan_ayah',
        'jenjang_pendidikan_ibu'  => 'pendidikan_ibu',
        'jenjang_pendidikan_wali' => 'pendidikan_wali',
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
        'NIPD'             => 'nipd',
        'JK'               => 'jenis_kelamin',
        'TEMPAT LAHIR'     => 'tempat_lahir',
        'TANGGAL LAHIR'    => 'tanggal_lahir',
        'JENIS KELAMIN'    => 'jenis_kelamin',
        'AGAMA'            => 'agama',
        'KEWARGANEGARAAN'  => 'kewarganegaraan',
        'ANAK KE'          => 'anak_ke_berapa',
        'ANAK KE-BERAPA'   => 'anak_ke_berapa',
        'JUMLAH SAUDARA'   => 'jumlah_saudara_kandung',
        'JML. SAUDARA KANDUNG' => 'jumlah_saudara_kandung',
        'NO KK'            => 'no_kk',
        'ALAMAT'           => 'alamat_jalan',
        'KODE POS'         => 'kode_pos',
        'TELEPON'          => 'telepon_rumah',
        'NO TELEPON'       => 'no_hp',
        'HP'               => 'no_hp',
        'E-MAIL'           => 'email',
        'EMAIL'            => 'email',
        'SEKOLAH ASAL'     => 'sekolah_asal',
        'STATUS'           => 'status',
        'TANGGAL MASUK'    => 'tanggal_masuk',
        'LAYAK PIP'        => 'layak_pip',
        'LAYAK PIP (USULAN DARI SEKOLAH)' => 'layak_pip',
        'PENERIMA KIP'     => 'penerima_kip',
        'PENERIMA KPS'     => 'penerima_kps',
        'NO. KPS'          => 'no_kps',
        'NO KPS'           => 'no_kps',
        'NOMOR KIP'        => 'nomor_kip',
        'NAMA DI KIP'      => 'nama_di_kip',
        'NOMOR KKS'        => 'nomor_kks',
        'NO REGISTRASI AKTA LAHIR' => 'no_registrasi_akta_lahir',
        'NO SERI IJAZAH'   => 'no_seri_ijazah',
        'ALASAN LAYAK PIP' => 'alasan_layak_pip',
        'KEBUTUHAN KHUSUS' => 'kebutuhan_khusus',
        'JENIS TINGGAL'    => 'tempat_tinggal',
        'ALAT TRANSPORTASI'=> 'moda_transportasi',
        'LINTANG'          => 'lintang',
        'BUJUR'            => 'bujur',
        'BERAT BADAN'      => 'berat_badan',
        'TINGGI BADAN'     => 'tinggi_badan',
        'LINGKAR KEPALA'   => 'lingkar_kepala',
        'JARAK RUMAH KE SEKOLAH (KM)' => 'jarak_rumah_ke_sekolah',
        'NAMA AYAH'        => 'ayah',
        'NAMA IBU'         => 'ibu',
        'NAMA WALI'        => 'wali',
        'PEKERJAAN AYAH'   => 'pekerjaan_ayah',
        'PEKERJAAN IBU'    => 'pekerjaan_ibu',
        'PEKERJAAN WALI'   => 'pekerjaan_wali',
        'PENDIDIKAN AYAH'  => 'pendidikan_ayah',
        'PENDIDIKAN IBU'   => 'pendidikan_ibu',
        'PENDIDIKAN WALI'  => 'pendidikan_wali',
        'PENGHASILAN AYAH' => 'penghasilan_ayah',
        'PENGHASILAN IBU'  => 'penghasilan_ibu',
        'PENGHASILAN WALI' => 'penghasilan_wali',
        'PENGHASILAN ORTU' => 'penghasilan_ortu',
        'NIK AYAH'         => 'nik_ayah',
        'NIK IBU'          => 'nik_ibu',
        'NIK WALI'         => 'nik_wali',
        'TAHUN LAHIR AYAH' => 'tahun_lahir_ayah',
        'TAHUN LAHIR IBU'  => 'tahun_lahir_ibu',
        'TAHUN LAHIR WALI' => 'tahun_lahir_wali',
        'BANK'             => 'bank',
        'NOMOR REKENING BANK' => 'nomor_rekening_bank',
        'REKENING ATAS NAMA' => 'rekening_atas_nama',
        'ROMBEL SAAT INI'  => 'rombel_saat_ini',
    ];

    /** Field wajib (tidak boleh kosong). Status di-default ke 'aktif' bila tidak ada kolom. */
    private static array $requiredFields = [
        'nama_lengkap',
        'nisn',
        'nik',
        'tempat_lahir',
        'tanggal_lahir',
        'agama',
        'alamat_jalan',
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
        // 1. Deteksi baris header (mendukung template 1-baris dan Dapodik 2-baris).
        $headerRow = 1;
        $highestColumnIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($highestColumn);
        for ($r = 1; $r <= min(10, $highestRow); $r++) {
            $matched = 0;
            for ($i = 1; $i <= $highestColumnIndex; $i++) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
                $raw = $worksheet->getCell($col . $r)->getValue();
                if ($raw !== null && trim((string) $raw) !== '' && $this->resolveHeaderField(trim((string) $raw)) !== null) {
                    $matched++;
                }
            }
            if ($matched >= 2) { $headerRow = $r; break; }
        }

        // Konteks grup untuk format Dapodik 2-baris ("Data Ayah/Ibu/Wali" di baris atas).
        $groupByCol = [];
        // Deteksi khusus: row 1 berisi label grup Data Ayah/Ibu/Wali => header sebenarnya di row 2.
        if ($highestRow >= 2) {
            $currentGroup = null; $hasGroup = false; $tmp = [];
            for ($i = 1; $i <= $highestColumnIndex; $i++) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
                $raw = $worksheet->getCell($col . '1')->getValue();
                $val = strtoupper(trim((string) ($raw ?? '')));
                if (str_contains($val, 'DATA AYAH') || $val === 'AYAH') { $currentGroup = 'ayah'; $hasGroup = true; }
                elseif (str_contains($val, 'DATA IBU') || $val === 'IBU') { $currentGroup = 'ibu'; $hasGroup = true; }
                elseif (str_contains($val, 'DATA WALI') || $val === 'WALI') { $currentGroup = 'wali'; $hasGroup = true; }
                $tmp[$col] = $currentGroup;
            }
            if ($hasGroup) {
                $matched2 = 0;
                for ($i = 1; $i <= $highestColumnIndex; $i++) {
                    $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
                    $raw = $worksheet->getCell($col . '2')->getValue();
                    $v = trim((string) ($raw ?? ''));
                    if ($v !== '' && $this->resolveHeaderFieldWithGroup($v, $tmp[$col] ?? null) !== null) $matched2++;
                }
                if ($matched2 >= 2) { $groupByCol = $tmp; $headerRow = 2; }
            }
        }
        // Fallback: jika headerRow > 1, cek baris di atasnya untuk grup.
        if (empty($groupByCol) && $headerRow > 1) {
            $currentGroup = null; $hasGroup = false;
            for ($i = 1; $i <= $highestColumnIndex; $i++) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
                $raw = $worksheet->getCell($col . ($headerRow - 1))->getValue();
                $val = strtoupper(trim((string) ($raw ?? '')));
                if (str_contains($val, 'AYAH')) { $currentGroup = 'ayah'; $hasGroup = true; }
                elseif (str_contains($val, 'IBU')) { $currentGroup = 'ibu'; $hasGroup = true; }
                elseif (str_contains($val, 'WALI')) { $currentGroup = 'wali'; $hasGroup = true; }
                $groupByCol[$col] = $currentGroup;
            }
            if (!$hasGroup) $groupByCol = [];
        }

        // 1b. Baca header -> mapping kolom
        $fieldMap = []; // colLetter => fieldKey
        $debugHeaders = [];
        $isDapodikTwoRow = !empty($groupByCol) && $headerRow === 2;
        for ($i = 1; $i <= $highestColumnIndex; $i++) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $group = $groupByCol[$col] ?? null;

            // Dapodik 2-baris: kolom grup ortu dibaca dari row 2, kolom utama dari row 1.
            $sourceRow = ($isDapodikTwoRow && $group !== null) ? 2 : $headerRow;
            if ($isDapodikTwoRow && $group === null) $sourceRow = 1;

            $raw = $worksheet->getCell($col . $sourceRow)->getValue();
            $rawStr = $raw === null ? null : (string) $raw;
            $field = null;
            if ($rawStr !== null && trim($rawStr) !== '') {
                $field = $this->resolveHeaderFieldWithGroup(trim($rawStr), $group);
                if ($field !== null) {
                    $fieldMap[$col] = $field;
                }
            }
            $debugHeaders[] = [
                'col' => $col,
                'raw' => $rawStr,
                'mapped_to' => $field,
                'source_row' => $sourceRow,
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

        for ($row = $headerRow + 1; $row <= $highestRow; $row++) {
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
                'extra'  => $mapped['__extra'] ?? [],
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
                        $this->saveExtra($siswa, $item['extra'] ?? [], $resolver);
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
        // Rekonsiliasi otomatis mutasi masuk berdasarkan NISN siswa hasil import.
        $mutasiMasukCocok = 0;
        try {
            $mutasiMasukCocok = app(MutasiMasukService::class)->cocokkanSemuaMenunggu(auth()->id());
        } catch (Throwable $e) {
            report($e);
        }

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
            'totalRows'     => max(0, $highestRow - $headerRow),
            'errorLogPath'  => $errorLogPath,
            'errorsDetail'  => $errorsDetail,
            'skippedEmpty'  => $skipped,
            'mutasiMasukCocok' => $mutasiMasukCocok,
            'debugFile'     => $debugDir . '/last-import-debug.json',
        ];
    }

    // ═══════════════════════════════════════════════════════════════════
    //  HELPER
    // ═══════════════════════════════════════════════════════════════════

    /** Cocokkan header mentah ke field target, dengan konteks grup Ayah/Ibu/Wali (format Dapodik 2-baris). */
    private function resolveHeaderFieldWithGroup(string $raw, ?string $group): ?string
    {
        $upper = strtoupper(trim($raw));
        $lower = strtolower(trim($raw));

        if ($group !== null) {
            $groupMap = [
                'NAMA' => ['ayah' => 'ayah', 'ibu' => 'ibu', 'wali' => 'wali'],
                'TAHUN LAHIR' => ['ayah' => 'tahun_lahir_ayah', 'ibu' => 'tahun_lahir_ibu', 'wali' => 'tahun_lahir_wali'],
                'JENJANG PENDIDIKAN' => ['ayah' => 'pendidikan_ayah', 'ibu' => 'pendidikan_ibu', 'wali' => 'pendidikan_wali'],
                'PENDIDIKAN' => ['ayah' => 'pendidikan_ayah', 'ibu' => 'pendidikan_ibu', 'wali' => 'pendidikan_wali'],
                'PEKERJAAN' => ['ayah' => 'pekerjaan_ayah', 'ibu' => 'pekerjaan_ibu', 'wali' => 'pekerjaan_wali'],
                'PENGHASILAN' => ['ayah' => 'penghasilan_ayah', 'ibu' => 'penghasilan_ibu', 'wali' => 'penghasilan_wali'],
                'NIK' => ['ayah' => 'nik_ayah', 'ibu' => 'nik_ibu', 'wali' => 'nik_wali'],
            ];
            if (isset($groupMap[$upper][$group])) {
                return $groupMap[$upper][$group];
            }
            // subheader "Nama" dalam grup
            if ($upper === 'NAMA') {
                return $group;
            }
        }

        return $this->resolveHeaderField($raw);
    }

    /** Cocokkan header mentah ke field target (langsung / alias Dapodik). */
    private function resolveHeaderField(string $raw): ?string
    {
        $normalized = preg_replace('/\s+/', ' ', trim($raw));
        $lower = strtolower($normalized);
        $upper = strtoupper($normalized);

        if (isset(self::$columnMap[$lower])) {
            return self::$columnMap[$lower];
        }
        if (isset(self::$dapodikAliasMap[$upper])) {
            return self::$dapodikAliasMap[$upper];
        }
        // Pencocokan longgar: header mengandung kunci (hindari key pendek spt rt/rw/hp yg muncul di kata lain)
        foreach (self::$columnMap as $key => $field) {
            if (strlen($key) < 5) continue;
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
                $data[$field] = $this->normalizeCell($value, $cell, $field);
            }
        }

        // Baris dianggap kosong jika semua nilai null/kosong
        $nonEmpty = array_filter($data, fn ($v) => $v !== null && $v !== '');
        return empty($nonEmpty) ? null : $data;
    }

    /** Normalisasi nilai sel (tanggal Excel, string, angka). */
    private function normalizeCell(mixed $value, $cell, ?string $field = null): mixed
    {
        if (is_string($value)) {
            return trim($value);
        }
        if ($cell->getDataType() === DataType::TYPE_NUMERIC && is_numeric($value)) {
            $num = (float) $value;
            $noDateFields = [
                'tahun_lahir_ayah','tahun_lahir_ibu','tahun_lahir_wali','tahun_masuk',
                'anak_ke_berapa','jumlah_saudara_kandung','waktu_tempuh_jam','waktu_tempuh_menit',
                'jarak_rumah_ke_sekolah','berat_badan','tinggi_badan','lingkar_kepala',
                'rt','rw','kode_pos','nipd','nisn','nik','no_kk','no_hp','telepon_rumah',
                'no_kps','nomor_kip','nomor_kks','nomor_rekening_bank',
            ];
            // HINDARI: Konversi kecil/field numerik menjadi tanggal Excel (NIK/NISN/tahun/rt/rw/anak_ke)
            if ($num > 0 && $num < 30000 && floor($num) == $num && $num > 1000) {
                if (in_array($field, $noDateFields, true)) {
                    return (int) $num;
                }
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

    /** Map baris mentah -> data siswa + orang tua + relasi (resolve referensi, enum, boolean). */
    private function mapRow(array $rowData, ReferenceResolver $resolver): array
    {
        $siswa = [];
        $ortu = [];

        $plainFields = [
            'nama_lengkap', 'nisn', 'nipd', 'tempat_lahir', 'tanggal_lahir',
            'kewarganegaraan', 'nama_negara', 'anak_ke_berapa', 'jumlah_saudara_kandung',
            'alamat_jalan', 'rt', 'rw', 'nama_dusun', 'kelurahan', 'kecamatan',
            'kode_pos', 'telepon_rumah', 'no_hp', 'email', 'sekolah_asal', 'tanggal_masuk',
            'tahun_masuk', 'jenis_pendaftaran', 'no_seri_ijazah', 'no_registrasi_akta_lahir',
            'nomor_kip', 'nama_di_kip', 'no_kps', 'nomor_kks', 'alasan_menolak_pip', 'catatan',
        ];
        foreach ($plainFields as $f) {
            if (array_key_exists($f, $rowData) && $rowData[$f] !== '' && $rowData[$f] !== null) {
                $siswa[$f] = $rowData[$f];
            }
        }

        if (!empty($rowData['nik'])) $siswa['nik'] = (string) $rowData['nik'];
        if (!empty($rowData['no_kk'])) $siswa['no_kk'] = (string) $rowData['no_kk'];

        foreach (['lintang', 'bujur', 'jarak_rumah_ke_sekolah'] as $f) {
            if (isset($rowData[$f]) && $rowData[$f] !== '' && is_numeric(str_replace(',', '.', (string) $rowData[$f]))) {
                $siswa[$f] = str_replace(',', '.', (string) $rowData[$f]);
            }
        }
        foreach (['waktu_tempuh_jam', 'waktu_tempuh_menit', 'tahun_masuk', 'anak_ke_berapa', 'jumlah_saudara_kandung'] as $f) {
            if (isset($rowData[$f]) && $rowData[$f] !== '' && is_numeric($rowData[$f])) {
                $siswa[$f] = (int) $rowData[$f];
            }
        }

        $jk = strtoupper(trim((string) ($rowData['jenis_kelamin'] ?? '')));
        if (in_array($jk, ['L', 'P'], true)) $siswa['jenis_kelamin'] = $jk;
        elseif (str_contains($jk, 'LAKI')) $siswa['jenis_kelamin'] = 'L';
        elseif (str_contains($jk, 'PEREMPUAN') || str_contains($jk, 'WANITA')) $siswa['jenis_kelamin'] = 'P';
        else $siswa['jenis_kelamin'] = 'L';

        foreach (['tanggal_lahir', 'tanggal_masuk'] as $f) {
            if (!empty($siswa[$f])) $siswa[$f] = $this->normalizeDate($siswa[$f]);
        }

        $status = strtolower(trim((string) ($rowData['status'] ?? 'aktif')));
        $siswa['status'] = in_array($status, ['aktif', 'lulus', 'pindah', 'keluar'], true) ? $status : 'aktif';

        $siswa['layak_pip'] = $this->toBool($rowData['layak_pip'] ?? null);
        $siswa['penerima_kip'] = $this->toBool($rowData['penerima_kip'] ?? null);
        $siswa['penerima_kps'] = $this->toBool($rowData['penerima_kps'] ?? null);

        if (!empty($rowData['agama'])) {
            $r = $resolver->resolve('agama', (string) $rowData['agama']);
            if (!$r['found']) return ['__error' => "Agama '" . $rowData['agama'] . "' tidak ditemukan di referensi"];
            $siswa['agama_id'] = $r['id'];
        }
        if (!empty($rowData['tempat_tinggal'])) {
            $r = $resolver->resolve('tempat_tinggal', (string) $rowData['tempat_tinggal']);
            if ($r['found']) $siswa['tempat_tinggal_id'] = $r['id'];
        }
        if (!empty($rowData['moda_transportasi'])) {
            $r = $resolver->resolve('moda_transportasi', (string) $rowData['moda_transportasi']);
            if ($r['found']) $siswa['moda_transportasi_id'] = $r['id'];
        }
        if (!empty($rowData['alasan_layak_pip'])) {
            $r = $resolver->resolve('alasan_layak_pip', (string) $rowData['alasan_layak_pip']);
            if ($r['found']) $siswa['alasan_layak_pip_id'] = $r['id'];
            else $siswa['alasan_menolak_pip'] = $siswa['alasan_menolak_pip'] ?? (string) $rowData['alasan_layak_pip'];
        }

        $ortuMap = [
            'ayah' => ['nama' => 'ayah', 'pekerjaan' => 'pekerjaan_ayah', 'pendidikan' => 'pendidikan_ayah', 'penghasilan' => 'penghasilan_ayah', 'nik' => 'nik_ayah', 'tahun_lahir' => 'tahun_lahir_ayah'],
            'ibu'  => ['nama' => 'ibu',  'pekerjaan' => 'pekerjaan_ibu',  'pendidikan' => 'pendidikan_ibu',  'penghasilan' => 'penghasilan_ibu',  'nik' => 'nik_ibu',  'tahun_lahir' => 'tahun_lahir_ibu'],
            'wali' => ['nama' => 'wali', 'pekerjaan' => 'pekerjaan_wali', 'pendidikan' => 'pendidikan_wali', 'penghasilan' => 'penghasilan_wali', 'nik' => 'nik_wali', 'tahun_lahir' => 'tahun_lahir_wali'],
        ];
        foreach ($ortuMap as $hubungan => $cols) {
            $nama = $rowData[$cols['nama']] ?? null;
            if ($nama === null || trim((string) $nama) === '') continue;
            $entry = ['nama' => trim((string) $nama)];
            if (!empty($rowData[$cols['nik']])) $entry['nik'] = (string) $rowData[$cols['nik']];
            if (!empty($rowData[$cols['tahun_lahir']]) && is_numeric($rowData[$cols['tahun_lahir']])) $entry['tahun_lahir'] = (int) $rowData[$cols['tahun_lahir']];
            if (!empty($rowData[$cols['pekerjaan']])) {
                $r = $resolver->resolve('pekerjaan', (string) $rowData[$cols['pekerjaan']]);
                if ($r['found']) $entry['pekerjaan_id'] = $r['id'];
            }
            if (!empty($rowData[$cols['pendidikan']])) {
                $r = $resolver->resolve('pendidikan', (string) $rowData[$cols['pendidikan']]);
                if ($r['found']) $entry['pendidikan_id'] = $r['id'];
            }
            $penghasilan = $rowData[$cols['penghasilan']] ?? ($rowData['penghasilan_ortu'] ?? null);
            if (!empty($penghasilan)) {
                $r = $resolver->resolve('penghasilan', (string) $penghasilan);
                if ($r['found']) $entry['penghasilan_id'] = $r['id'];
            }
            $ortu[$hubungan] = $entry;
        }

        $extra = [
            'kebutuhan_khusus' => $rowData['kebutuhan_khusus'] ?? null,
            'bank' => $rowData['bank'] ?? null,
            'nomor_rekening_bank' => $rowData['nomor_rekening_bank'] ?? null,
            'rekening_atas_nama' => $rowData['rekening_atas_nama'] ?? null,
            'berat_badan' => $rowData['berat_badan'] ?? null,
            'tinggi_badan' => $rowData['tinggi_badan'] ?? null,
            'lingkar_kepala' => $rowData['lingkar_kepala'] ?? null,
        ];

        return ['__siswa' => $siswa, '__ortu' => $ortu, '__extra' => $extra];
    }

    /** Simpan relasi orang tua/wali setelah siswa tercipta. */
    private function saveOrangTua(Siswa $siswa, array $ortu, ReferenceResolver $resolver): void
    {
        foreach ($ortu as $hubungan => $entry) {
            $siswa->orangTuaWali()->updateOrCreate(
                ['hubungan' => $hubungan],
                [
                    'nama' => $entry['nama'] ?? null,
                    'nik' => $entry['nik'] ?? null,
                    'tahun_lahir' => $entry['tahun_lahir'] ?? null,
                    'pekerjaan_id' => $entry['pekerjaan_id'] ?? null,
                    'pendidikan_id' => $entry['pendidikan_id'] ?? null,
                    'penghasilan_id' => $entry['penghasilan_id'] ?? null,
                ]
            );
        }
    }

    /** Simpan data tambahan: kebutuhan khusus, pengukuran periodik, rekening bank. */
    private function saveExtra(Siswa $siswa, array $extra, ReferenceResolver $resolver): void
    {
        // Kebutuhan khusus (pivot)
        $kh = trim((string) ($extra['kebutuhan_khusus'] ?? ''));
        if ($kh !== '' && !in_array(strtolower($kh), ['tidak ada', 'tidak', '-', '0'], true)) {
            $r = $resolver->resolve('kebutuhan_khusus', $kh);
            if ($r['found']) {
                $siswa->kebutuhanKhusus()->syncWithoutDetaching([$r['id']]);
            }
        }

        // Pengukuran periodik (berat/tinggi/lingkar kepala)
        $bb = $extra['berat_badan'] ?? null;
        $tb = $extra['tinggi_badan'] ?? null;
        $lk = $extra['lingkar_kepala'] ?? null;
        $hasPeriodik = false;
        foreach ([$bb,$tb,$lk] as $v) { if ($v !== null && $v !== '' && is_numeric(str_replace(',', '.', (string)$v))) { $hasPeriodik = true; break; } }
        if ($hasPeriodik && \Illuminate\Support\Facades\Schema::hasTable('pengukuran_periodik')) {
            $data = ['siswa_id' => $siswa->id, 'tanggal_periode' => now()->toDateString(), 'updated_at' => now(), 'created_at' => now()];
            if ($bb !== null && $bb !== '' && is_numeric(str_replace(',', '.', (string)$bb))) $data['berat_badan'] = (float) str_replace(',', '.', (string)$bb);
            if ($tb !== null && $tb !== '' && is_numeric(str_replace(',', '.', (string)$tb))) $data['tinggi_badan'] = (float) str_replace(',', '.', (string)$tb);
            if ($lk !== null && $lk !== '' && is_numeric(str_replace(',', '.', (string)$lk))) $data['lingkar_kepala'] = (float) str_replace(',', '.', (string)$lk);
            \Illuminate\Support\Facades\DB::table('pengukuran_periodik')->updateOrInsert(
                ['siswa_id' => $siswa->id, 'tanggal_periode' => $data['tanggal_periode']],
                $data
            );
        }

        // Rekening bank
        $bank = trim((string) ($extra['bank'] ?? ''));
        $norek = trim((string) ($extra['nomor_rekening_bank'] ?? ''));
        $atasNama = trim((string) ($extra['rekening_atas_nama'] ?? ''));
        if (($bank !== '' || $norek !== '') && \Illuminate\Support\Facades\Schema::hasTable('rekening_bank')) {
            \Illuminate\Support\Facades\DB::table('rekening_bank')->updateOrInsert(
                ['siswa_id' => $siswa->id, 'no_rekening' => $norek !== '' ? $norek : null],
                [
                    'siswa_id' => $siswa->id,
                    'bank_name' => $bank !== '' ? $bank : null,
                    'no_rekening' => $norek !== '' ? $norek : null,
                    'no_rekening_last4' => $norek !== '' ? substr($norek, -4) : null,
                    'atas_nama' => $atasNama !== '' ? $atasNama : null,
                    'updated_at' => now(),
                    'created_at' => now(),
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