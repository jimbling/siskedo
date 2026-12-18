<?php

declare(strict_types=1);

namespace App\Services\Rapor;

use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;

class ExcelRaporParser
{
    private const MAX_ROWS = 2000;
    private const MAX_COLS = 60;

    /**
     * @return array{meta: array<string, mixed>, siswa: list<array<string, mixed>>, peringatan: list<string>}
     */
    public function parse(string $path): array
    {
        if (! is_file($path)) {
            throw new RuntimeException('Berkas Excel tidak ditemukan.');
        }

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($path);
        $sheet = $spreadsheet->getActiveSheet();

        $highestRow = min((int) $sheet->getHighestDataRow(), self::MAX_ROWS);
        $highestCol = min(Coordinate::columnIndexFromString($sheet->getHighestDataColumn()), self::MAX_COLS);

        $grid = [];
        for ($r = 1; $r <= $highestRow; $r++) {
            for ($c = 1; $c <= $highestCol; $c++) {
                $grid[$r][$c] = $this->cellValue($sheet, $c, $r);
            }
        }

        $headerRow = $this->findHeaderRow($grid, $highestRow, $highestCol);
        if ($headerRow === null) {
            throw new RuntimeException('Header leger tidak dikenali. Pastikan berkas memiliki kolom NISN dan NAMA SISWA.');
        }

        $columns = $this->detectColumns($grid, $headerRow, $highestRow, $highestCol);

        if ($columns['nama'] === null || $columns['nisn'] === null) {
            throw new RuntimeException('Kolom NAMA SISWA atau NISN tidak ditemukan pada leger.');
        }

        $subjectCodes = [];
        foreach ($columns['mapel'] as $col => $code) {
            $subjectCodes[$col] = $code;
        }

        $warnings = [];
        $rawStudents = [];

        for ($r = $headerRow + 1; $r <= $highestRow; $r++) {
            $nama = $this->cleanText($this->stringify($grid[$r][$columns['nama']] ?? null));
            $nisnRaw = $grid[$r][$columns['nisn']] ?? null;
            $nisn = $this->normalizeNisn($nisnRaw);
            $nis = $columns['nis'] !== null
                ? $this->cleanText($this->stringify($grid[$r][$columns['nis']] ?? null))
                : null;

            $nilaiPerKolom = [];
            $hasNumericSubject = false;
            foreach ($subjectCodes as $col => $code) {
                $raw = $grid[$r][$col] ?? null;
                $text = $this->cleanText($this->stringify($raw));
                if ($text === '') {
                    continue;
                }

                $number = $this->toNumber($raw);
                if ($number === null) {
                    $warnings[] = "Baris {$r}: nilai mapel {$code} tidak valid ('{$text}') dan dilewati.";
                    continue;
                }
                if ($number < 0 || $number > 100) {
                    $warnings[] = "Baris {$r}: nilai mapel {$code} di luar rentang 0-100 ({$number}) dan dilewati.";
                    continue;
                }

                $nilaiPerKolom[$col] = round($number, 2);
                $hasNumericSubject = true;
            }

            // Lewati baris judul/legenda/kosong.
            if ($nama === '' && $nisn === '') {
                continue;
            }
            if (preg_match('/^[A-Z][A-Z0-9]{1,9}\s*:/', $nama) === 1) {
                continue;
            }
            if ($nisn === '' && ! $hasNumericSubject) {
                continue;
            }

            if ($nama === '' || $nisn === '') {
                $warnings[] = "Baris {$r}: " . ($nama === '' ? 'nama siswa kosong' : 'NISN kosong/tidak terbaca') . '.';
            }

            $sakit = $columns['sakit'] !== null ? $this->toInt($grid[$r][$columns['sakit']] ?? null) : 0;
            $izin = $columns['izin'] !== null ? $this->toInt($grid[$r][$columns['izin']] ?? null) : 0;
            $alpa = $columns['alpa'] !== null ? $this->toInt($grid[$r][$columns['alpa']] ?? null) : 0;

            $ekstrakurikuler = [];
            foreach ($columns['ekskul'] as $col => $namaEkskul) {
                $val = $this->cleanText($this->stringify($grid[$r][$col] ?? null));
                if ($val !== '') {
                    $ekstrakurikuler[] = [
                        'nama' => $namaEkskul,
                        'nilai' => mb_strtoupper($val),
                        'keterangan' => null,
                    ];
                }
            }

            $rawStudents[] = [
                'baris' => $r,
                'nama' => $nama,
                'nisn' => $nisn,
                'nis' => $nis !== '' ? $nis : null,
                'nilai_per_kolom' => $nilaiPerKolom,
                'ekstrakurikuler' => $ekstrakurikuler,
                'sakit' => $sakit,
                'izin' => $izin,
                'alpa' => $alpa,
            ];
        }

        // Hanya kolom mapel yang memiliki minimal satu nilai yang dianggap mapel aktif
        // (kolom seperti "GKS / Guru Kelas" pada leger tidak berisi nilai).
        $usedCols = [];
        foreach ($rawStudents as $student) {
            foreach (array_keys($student['nilai_per_kolom']) as $col) {
                $usedCols[$col] = true;
            }
        }

        $legend = $this->extractLegend($grid, $headerRow, $highestRow, $highestCol);
        $usedSubjectCodes = [];
        foreach (array_keys($usedCols) as $col) {
            if (isset($subjectCodes[$col])) {
                $usedSubjectCodes[$col] = $subjectCodes[$col];
            }
        }

        $students = [];
        foreach ($rawStudents as $student) {
            $nilai = [];
            foreach ($usedSubjectCodes as $col => $code) {
                if (! array_key_exists($col, $student['nilai_per_kolom'])) {
                    continue;
                }
                $nilai[] = [
                    'kode' => $code,
                    'nama_mapel' => $legend[$code] ?? $code,
                    'nilai' => $student['nilai_per_kolom'][$col],
                    'capaian_kompetensi' => null,
                ];
            }

            if (empty($nilai)) {
                $warnings[] = 'Siswa '.($student['nama'] ?: '(tanpa nama)').' tidak memiliki nilai yang terbaca dan dilewati.';
                continue;
            }

            $students[] = [
                'baris' => $student['baris'],
                'nama' => $student['nama'] ?: null,
                'nisn' => $student['nisn'] ?: null,
                'nis' => $student['nis'],
                'nilai' => $nilai,
                'ekstrakurikuler' => $student['ekstrakurikuler'],
                'sakit' => $student['sakit'],
                'izin' => $student['izin'],
                'alpa' => $student['alpa'],
                'catatan_wali_kelas' => null,
                'kokurikuler_nama' => null,
                'kokurikuler_deskripsi' => null,
                'tanggal_rapor' => null,
                'wali_kelas_nama' => null,
                'wali_kelas_nip' => null,
                'kepala_sekolah_nama' => null,
                'kepala_sekolah_nip' => null,
            ];
        }

        $metaDetected = $this->extractMeta($grid, $headerRow, $highestRow, $highestCol);

        $mapelTerdeteksi = [];
        foreach ($usedSubjectCodes as $code) {
            $mapelTerdeteksi[] = [
                'kode' => $code,
                'nama_legenda' => $legend[$code] ?? null,
            ];
        }

        return [
            'meta' => [
                'sumber' => 'excel',
                'tahun_ajaran' => $metaDetected['tahun_ajaran'],
                'semester' => $metaDetected['semester'],
                'kelas' => $metaDetected['kelas'],
                'mapel_terdeteksi' => $mapelTerdeteksi,
                'legenda_mapel' => $legend,
                'jumlah_siswa' => count($students),
            ],
            'siswa' => $students,
            'peringatan' => $warnings,
        ];
    }

    private function cellValue(Worksheet $sheet, int $col, int $row): mixed
    {
        $coordinate = Coordinate::stringFromColumnIndex($col).$row;
        $value = $sheet->getCell($coordinate)->getValue();

        if (is_object($value) && method_exists($value, 'getPlainText')) {
            return $value->getPlainText();
        }

        return $value;
    }

    private function stringify(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? '1' : '0';
        }
        if (is_float($value)) {
            if (floor($value) === $value) {
                return sprintf('%.0F', $value);
            }

            return (string) $value;
        }

        return (string) $value;
    }

    private function cleanText(string $value): string
    {
        $value = str_replace("\xC2\xA0", ' ', $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';

        return trim($value);
    }

    private function normalizeHeader(string $value): string
    {
        $value = mb_strtolower($value);

        return preg_replace('/[^a-z0-9]/', '', $value) ?? '';
    }

    private function findHeaderRow(array $grid, int $highestRow, int $highestCol): ?int
    {
        for ($r = 1; $r <= min($highestRow, 20); $r++) {
            $headers = [];
            for ($c = 1; $c <= $highestCol; $c++) {
                $headers[] = $this->normalizeHeader($this->stringify($grid[$r][$c] ?? null));
            }
            $hasNisn = in_array('nisn', $headers, true);
            $hasNama = count(array_intersect($headers, ['namasiswa', 'nama', 'namamurid', 'namalengkap'])) > 0;
            if ($hasNisn && $hasNama) {
                return $r;
            }
        }

        return null;
    }

    /**
     * @return array{nama: ?int, nisn: ?int, nis: ?int, mapel: array<int, string>, sakit: ?int, izin: ?int, alpa: ?int, ekskul: array<int, string>}
     */
    private function detectColumns(array $grid, int $headerRow, int $highestRow, int $highestCol): array
    {
        $result = [
            'nama' => null,
            'nisn' => null,
            'nis' => null,
            'mapel' => [],
            'sakit' => null,
            'izin' => null,
            'alpa' => null,
            'ekskul' => [],
        ];

        for ($c = 1; $c <= $highestCol; $c++) {
            $norm = $this->normalizeHeader($this->stringify($grid[$headerRow][$c] ?? null));
            if (in_array($norm, ['namasiswa', 'nama', 'namamurid', 'namalengkap'], true) && $result['nama'] === null) {
                $result['nama'] = $c;
            }
            if ($norm === 'nisn' && $result['nisn'] === null) {
                $result['nisn'] = $c;
            }
            if ($norm === 'nis' && $result['nis'] === null) {
                $result['nis'] = $c;
            }
        }

        $subjectLabelCol = null;
        $absenceLabelCol = null;
        $ekskulLabelCol = null;

        for ($r = $headerRow; $r <= min($headerRow + 5, $highestRow); $r++) {
            for ($c = 1; $c <= $highestCol; $c++) {
                $raw = $this->stringify($grid[$r][$c] ?? null);
                $norm = $this->normalizeHeader($raw);

                if ($norm === 'matapelajaran' && $subjectLabelCol === null) {
                    $subjectLabelCol = $c;
                }
                if (str_contains($norm, 'ketidakhadiran') && $absenceLabelCol === null) {
                    $absenceLabelCol = $c;
                }
                if (in_array($norm, ['ekstrakurikuler', 'ekstrakurikuler'], true) && $ekskulLabelCol === null) {
                    $ekskulLabelCol = $c;
                }
                if ($norm === 'sakit' && $result['sakit'] === null) {
                    $result['sakit'] = $c;
                }
                if ($norm === 'izin' && $result['izin'] === null) {
                    $result['izin'] = $c;
                }
                if (in_array($norm, ['alpa', 'tanpaketerangan'], true) && $result['alpa'] === null) {
                    $result['alpa'] = $c;
                }
            }
        }

        $startCol = $subjectLabelCol ?? (($result['nisn'] ?? 0) + 2);
        $boundaryCol = $highestCol + 1;
        foreach (array_filter([$result['sakit'], $result['izin'], $result['alpa'], $absenceLabelCol, $ekskulLabelCol]) as $candidate) {
            if ($candidate > $startCol) {
                $boundaryCol = min($boundaryCol, $candidate);
            }
        }

        // Baris header kode mapel = baris dengan paling banyak kode pada rentang kolom mapel.
        $subjectHeaderRow = null;
        $bestCount = 0;
        for ($r = $headerRow; $r <= min($headerRow + 5, $highestRow); $r++) {
            $count = 0;
            for ($c = $startCol; $c < $boundaryCol; $c++) {
                $text = $this->cleanText($this->stringify($grid[$r][$c] ?? null));
                if ($text !== '' && $this->normalizeHeader($text) !== 'matapelajaran') {
                    $count++;
                }
            }
            if ($count > $bestCount) {
                $bestCount = $count;
                $subjectHeaderRow = $r;
            }
        }

        if ($subjectHeaderRow !== null && $bestCount >= 2) {
            for ($c = $startCol; $c < $boundaryCol; $c++) {
                $code = $this->cleanText($this->stringify($grid[$subjectHeaderRow][$c] ?? null));
                if ($code !== '' && $this->normalizeHeader($code) !== 'matapelajaran') {
                    $result['mapel'][$c] = $this->normalizeKodeMapel($code);
                }
            }
        }

        if ($ekskulLabelCol !== null && $subjectHeaderRow !== null) {
            for ($c = $ekskulLabelCol; $c <= $highestCol; $c++) {
                $name = $this->cleanText($this->stringify($grid[$subjectHeaderRow][$c] ?? null));
                if ($name !== '' && $this->normalizeHeader($name) !== 'ekstrakurikuler') {
                    $result['ekskul'][$c] = $name;
                }
            }
        }

        return $result;
    }

    private function normalizeKodeMapel(string $value): string
    {
        $value = $this->cleanText($value);

        return Str::upper($value);
    }

    private function normalizeNisn(mixed $raw): string
    {
        $text = $this->cleanText($this->stringify($raw));
        if ($text === '') {
            return '';
        }

        if (is_numeric($text)) {
            $text = sprintf('%.0F', (float) $text);
        }

        $digits = preg_replace('/\D/', '', $text) ?? '';
        if ($digits !== '' && strlen($digits) < 10) {
            $digits = str_pad($digits, 10, '0', STR_PAD_LEFT);
        }

        return $digits;
    }

    private function toNumber(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $text = $this->cleanText($this->stringify($value));
        if ($text === '') {
            return null;
        }
        $text = str_replace(',', '.', $text);
        if (! is_numeric($text)) {
            return null;
        }

        return (float) $text;
    }

    private function toInt(mixed $value): int
    {
        $number = $this->toNumber($value);

        return $number !== null && $number >= 0 ? (int) round($number) : 0;
    }

    /** @return array<string, string> */
    private function extractLegend(array $grid, int $headerRow, int $highestRow, int $highestCol): array
    {
        $legend = [];
        for ($r = $headerRow + 1; $r <= $highestRow; $r++) {
            for ($c = 1; $c <= $highestCol; $c++) {
                $text = $this->cleanText($this->stringify($grid[$r][$c] ?? null));
                if ($text !== '' && preg_match('/^([A-Z][A-Z0-9]{1,9})\s*:\s*(.+)$/u', $text, $m) === 1) {
                    $legend[$m[1]] = $this->cleanText($m[2]);
                }
            }
        }

        return $legend;
    }

    /** @return array{tahun_ajaran: ?string, semester: ?string, kelas: ?string} */
    private function extractMeta(array $grid, int $headerRow, int $highestRow, int $highestCol): array
    {
        $texts = [];
        for ($r = 1; $r <= min(15, $highestRow); $r++) {
            for ($c = 1; $c <= $highestCol; $c++) {
                $text = $this->cleanText($this->stringify($grid[$r][$c] ?? null));
                if ($text !== '') {
                    $texts[] = $text;
                }
            }
        }
        $all = implode(' | ', $texts);

        $tahunAjaran = null;
        if (preg_match('/(\d{4})\s*[\/\-]\s*(\d{4})/', $all, $m) === 1) {
            $tahunAjaran = $m[1].'/'.$m[2];
        }

        $semester = null;
        if (preg_match('/\b(ganjil|genap)\b/i', $all, $m) === 1) {
            $semester = ucfirst(strtolower($m[1]));
        } elseif (preg_match('/semester\s*([12])/i', $all, $m) === 1) {
            $semester = $m[1] === '1' ? 'Ganjil' : 'Genap';
        }

        $kelas = null;
        if (preg_match('/\bkelas\s*:?\s*(?:kelas\s*)?(\d+)\b/i', $all, $m) === 1) {
            $kelas = 'Kelas '.$m[1];
        }

        return [
            'tahun_ajaran' => $tahunAjaran,
            'semester' => $semester,
            'kelas' => $kelas,
        ];
    }
}
