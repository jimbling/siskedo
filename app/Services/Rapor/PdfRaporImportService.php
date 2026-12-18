<?php

declare(strict_types=1);

namespace App\Services\Rapor;

use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

class PdfRaporImportService
{
    /**
     * Jalankan parser Python (pdfplumber) dan kembalikan hasil terstruktur
     * dengan bentuk yang sama seperti ExcelRaporParser.
     *
     * @return array{meta: array<string, mixed>, siswa: list<array<string, mixed>>, peringatan: list<string>}
     */
    public function parse(string $pdfPath): array
    {
        if (! is_file($pdfPath)) {
            throw new RuntimeException('Berkas PDF tidak ditemukan.');
        }

        $maxKb = (int) config('rapor.max_import_kb', 10240);
        if ($maxKb > 0 && filesize($pdfPath) > $maxKb * 1024) {
            throw new RuntimeException('Ukuran berkas PDF melebihi batas yang diizinkan.');
        }

        $script = (string) config('rapor.parser_script');
        if ($script === '' || ! is_file($script)) {
            throw new RuntimeException('Skrip parser PDF rapor tidak ditemukan. Pastikan scripts/rapor/parse_rapor.py tersedia.');
        }

        $lastError = 'Python/pdfplumber tidak tersedia di server.';
        foreach ($this->pythonCandidates($script) as $binary) {
            // Kandidat berupa path (venv) harus benar-benar ada; hindari error "path not found".
            if ($this->berupaPath($binary) && ! is_file($binary)) {
                continue;
            }

            try {
                $process = new Process([$binary, $script, $pdfPath]);
                $process->setTimeout(120);
                $process->setIdleTimeout(30);
                $process->run();

                if (! $process->isSuccessful()) {
                    $stderr = trim($process->getErrorOutput());
                    $stdout = trim($process->getOutput());
                    $message = $stderr !== '' ? $stderr : $stdout;

                    if ($message === '' || $this->binerTidakDitemukan($message)) {
                        $lastError = $message !== '' ? $message : $lastError;
                        continue;
                    }

                    // Proses berhasil dijalankan tetapi parser menolak berkas.
                    throw new RuntimeException($message);
                }

                return $this->normalisasi($this->decode($process->getOutput()));
            } catch (RuntimeException $e) {
                // Pesan dari parser (validasi isi PDF) langsung diteruskan.
                if (! $this->binerTidakDitemukan($e->getMessage())) {
                    throw $e;
                }
                $lastError = $e->getMessage();
            } catch (Throwable $e) {
                $lastError = $e->getMessage();
            }
        }

        throw new RuntimeException('Gagal menjalankan parser PDF: '.$lastError);
    }

    private function berupaPath(string $binary): bool
    {
        return str_contains($binary, '/') || str_contains($binary, '\\');
    }

    private function binerTidakDitemukan(string $message): bool
    {
        $lower = strtolower($message);
        foreach ([
            'not found',
            'cannot find the path',
            'cannot find the file',
            'no such file',
            'unable to launch',
            'not recognized',
            'tidak dapat',
            'tidak ditemukan',
            'no python at',
        ] as $needle) {
            if (str_contains($lower, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function pythonCandidates(string $script): array
    {
        $candidates = [];
        $configured = config('rapor.python_binary');
        if (is_string($configured) && trim($configured) !== '') {
            $candidates[] = trim($configured);
        }

        $baseDir = dirname($script);
        $candidates[] = $baseDir.DIRECTORY_SEPARATOR.'.venv'.DIRECTORY_SEPARATOR.'Scripts'.DIRECTORY_SEPARATOR.'python.exe';
        $candidates[] = $baseDir.DIRECTORY_SEPARATOR.'.venv'.DIRECTORY_SEPARATOR.'bin'.DIRECTORY_SEPARATOR.'python';
        $candidates[] = 'python3';
        $candidates[] = 'python';
        if (DIRECTORY_SEPARATOR === '\\') {
            array_splice($candidates, 2, 0, ['py']);
        }

        return array_values(array_unique($candidates));
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(string $stdout): array
    {
        $data = json_decode($stdout, true);
        if (! is_array($data) || ! isset($data['siswa']) || ! is_array($data['siswa'])) {
            throw new RuntimeException('Keluaran parser PDF tidak valid.');
        }

        return $data;
    }

    /**
     * Samakan bentuk data dengan ExcelRaporParser (capaian_kompetensi, peringatan).
     *
     * @param  array<string, mixed>  $data
     * @return array{meta: array<string, mixed>, siswa: list<array<string, mixed>>, peringatan: list<string>}
     */
    private function normalisasi(array $data): array
    {
        $siswa = [];
        foreach ($data['siswa'] as $row) {
            if (! is_array($row)) {
                continue;
            }

            $nilai = [];
            foreach ((array) ($row['nilai'] ?? []) as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $nilai[] = [
                    'kode' => $item['kode'] ?? null,
                    'nama_mapel' => $item['nama_mapel'] ?? null,
                    'nilai' => $item['nilai'] ?? null,
                    'capaian_kompetensi' => $item['capaian_kompetensi'] ?? ($item['capaian'] ?? null),
                ];
            }

            $ekskul = [];
            foreach ((array) ($row['ekstrakurikuler'] ?? []) as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $ekskul[] = [
                    'nama' => $item['nama'] ?? '',
                    'nilai' => $item['nilai'] ?? null,
                    'keterangan' => $item['keterangan'] ?? null,
                ];
            }

            $siswa[] = [
                'baris' => null,
                'nama' => $row['nama'] ?? null,
                'nisn' => $row['nisn'] ?? null,
                'nis' => $row['nis'] ?? null,
                'kelas' => $row['kelas'] ?? null,
                'tingkat' => $row['tingkat'] ?? null,
                'fase' => $row['fase'] ?? null,
                'semester' => $row['semester'] ?? null,
                'tahun_ajaran' => $row['tahun_ajaran'] ?? null,
                'nilai' => $nilai,
                'ekstrakurikuler' => $ekskul,
                'sakit' => (int) ($row['sakit'] ?? 0),
                'izin' => (int) ($row['izin'] ?? 0),
                'alpa' => (int) ($row['alpa'] ?? 0),
                'catatan_wali_kelas' => $row['catatan_wali_kelas'] ?? null,
                'kokurikuler_nama' => $row['kokurikuler_nama'] ?? null,
                'kokurikuler_deskripsi' => $row['kokurikuler_deskripsi'] ?? null,
                'tanggal_rapor' => $row['tanggal_rapor'] ?? null,
                'wali_kelas_nama' => $row['wali_kelas_nama'] ?? null,
                'wali_kelas_nip' => $row['wali_kelas_nip'] ?? null,
                'kepala_sekolah_nama' => $row['kepala_sekolah_nama'] ?? null,
                'kepala_sekolah_nip' => $row['kepala_sekolah_nip'] ?? null,
            ];
        }

        $first = $siswa[0] ?? [];
        $meta = array_merge((array) ($data['meta'] ?? []), [
            'sumber' => 'pdf',
            'jumlah_siswa' => count($siswa),
            'tahun_ajaran' => $first['tahun_ajaran'] ?? null,
            'semester' => $first['semester'] ?? null,
            'kelas' => $first['kelas'] ?? null,
            'tingkat' => $first['tingkat'] ?? null,
            'fase' => $first['fase'] ?? null,
        ]);

        return [
            'meta' => $meta,
            'siswa' => $siswa,
            'peringatan' => array_values((array) ($data['peringatan'] ?? [])),
        ];
    }
}
