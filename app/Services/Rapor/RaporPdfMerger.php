<?php

declare(strict_types=1);

namespace App\Services\Rapor;

use Mpdf\Mpdf;
use RuntimeException;
use Throwable;

/**
 * Menggabungkan beberapa berkas PDF rapor (satu per siswa) menjadi satu PDF.
 * Memakai mPDF + FPDI yang sudah tersedia di dependensi proyek (aman untuk shared hosting).
 */
final class RaporPdfMerger
{
    /**
     * @param  list<string>  $files  path absolut berkas PDF
     * @return array{content: string, jumlah: int, gagal: list<string>}
     */
    public function gabung(array $files): array
    {
        $gagal = [];
        $berhasil = [];
        foreach ($files as $file) {
            if (! is_string($file) || $file === '' || ! is_file($file) || ! is_readable($file)) {
                $gagal[] = 'Berkas PDF tidak ditemukan.';

                continue;
            }
            $ukuran = @filesize($file);
            if ($ukuran === false || $ukuran <= 0) {
                $gagal[] = 'Berkas PDF kosong.';

                continue;
            }
            $berhasil[] = $file;
        }

        if ($berhasil === []) {
            throw new RuntimeException('Tidak ada berkas PDF yang dapat digabung.');
        }

        $mpdf = new Mpdf([
            'tempDir' => $this->tempDir(),
            'mode' => 'utf-8',
        ]);

        $jumlah = 0;
        $dipakai = [];

        foreach ($berhasil as $file) {
            try {
                $pages = $mpdf->setSourceFile($file);
            } catch (Throwable) {
                $gagal[] = 'Berkas PDF rusak atau tidak didukung: '.basename($file);

                continue;
            }

            if ($pages < 1) {
                $gagal[] = 'Berkas PDF tidak memiliki halaman: '.basename($file);

                continue;
            }

            $berkasDipakai = false;
            try {
                for ($i = 1; $i <= $pages; $i++) {
                    $template = $mpdf->importPage($i);
                    $size = $mpdf->getTemplateSize($template);
                    $mpdf->AddPageByArray([
                        'orientation' => $size['orientation'],
                        'sheet-size' => [$size['width'], $size['height']],
                    ]);
                    $mpdf->useTemplate($template);
                    $jumlah++;
                }
                $berkasDipakai = true;
            } catch (Throwable) {
                $gagal[] = 'Gagal menyalin halaman PDF: '.basename($file);
            }

            if ($berkasDipakai) {
                $dipakai[] = $file;
            }
        }

        if ($jumlah === 0) {
            throw new RuntimeException('Tidak ada halaman PDF yang berhasil digabung.');
        }

        $content = $mpdf->Output('', 'S');
        if (! is_string($content) || $content === '') {
            throw new RuntimeException('Gagal menghasilkan berkas PDF gabungan.');
        }

        // Lepaskan pembaca FPDI/berkas sumber (penting di Windows agar berkas staging tidak terkunci).
        unset($mpdf);
        gc_collect_cycles();

        return [
            'content' => $content,
            'jumlah' => count($dipakai),
            'gagal' => $gagal,
        ];
    }

    private function tempDir(): string
    {
        $dir = storage_path('framework/cache/mpdf');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        if (! is_dir($dir) || ! is_writable($dir)) {
            $fallback = rtrim(sys_get_temp_dir(), '\\/').DIRECTORY_SEPARATOR.'siskedo-mpdf';
            if (! is_dir($fallback)) {
                @mkdir($fallback, 0775, true);
            }
            $dir = $fallback;
        }

        return $dir;
    }
}
