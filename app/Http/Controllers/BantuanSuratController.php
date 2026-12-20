<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SiswaProgramBantuan;
use App\Services\BantuanSuratService;
use Aws\S3\S3Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class BantuanSuratController extends Controller
{
    /**
     * Download PDF Surat Keterangan untuk record bantuan tertentu (Full R2).
     *
     * Jika file belum di-generate, service akan generate secara otomatis.
     */
    public function download(SiswaProgramBantuan $bantuan)
    {
        abort_unless(Auth::user()?->can('bantuan.view') || Auth::user()?->can('bantuan.verify'), 403);

        // Pastikan relasi ter-load
        $bantuan->load('siswa', 'programBantuan');

        abort_if(! $bantuan->siswa, 404, 'Data siswa tidak ditemukan pada record bantuan ini.');

        $relativePath = $bantuan->file_surat_keterangan;

        // Jika tipe surat tidak sesuai (mis. record berubah jadi nominasi), paksa regenerate.
        $isNominasi = BantuanSuratService::isNominasiPip($bantuan);
        if ($relativePath) {
            $isAktivasiPath = str_contains($relativePath, '-aktivasi-simpel');
            if ($isNominasi !== $isAktivasiPath) {
                $relativePath = null;
            }
        }

        // Jika belum pernah digenerate, generate dulu (disimpan ke R2)
        if (! $relativePath) {
            $relativePath = BantuanSuratService::generate($bantuan);
        }

        $disk = Storage::disk('r2');

        // Jika path ada tapi file belum ada di R2 (mis. migrasi), generate ulang
        if (! $disk->exists($relativePath)) {
            $relativePath = BantuanSuratService::generate($bantuan);
        }

        if (! $disk->exists($relativePath)) {
            abort(404, 'File PDF surat keterangan tidak ditemukan di R2.');
        }

        if ($isNominasi) {
            $prefix = 'Surat_Aktivasi_Simpel_PIP_';
        } else {
            $kodeProgram = trim((string) ($bantuan->programBantuan?->kode ?? '')) ?: 'PIP';
            $kodeProgram = preg_replace('/[^A-Za-z0-9_-]+/', '_', $kodeProgram) ?: 'PIP';
            $prefix = 'Surat_Keterangan_' . $kodeProgram . '_';
        }
        $namaFile = $prefix . str_replace([' ', '/', '\\'], '_', $bantuan->siswa->nama_lengkap) . '.pdf';

        // Buat signed URL (temporary, 15 menit) agar browser langsung unduh dari R2
        $s3 = new S3Client([
            'endpoint' => config('filesystems.disks.r2.endpoint'),
            'region' => config('filesystems.disks.r2.region', 'auto'),
            'version' => 'latest',
            'use_path_style_endpoint' => true,
            'credentials' => [
                'key' => config('filesystems.disks.r2.key'),
                'secret' => config('filesystems.disks.r2.secret'),
            ],
        ]);

        $command = $s3->getCommand('GetObject', [
            'Bucket' => config('filesystems.disks.r2.bucket'),
            'Key' => $relativePath,
            'ResponseContentDisposition' => 'attachment; filename="'.$namaFile.'"',
        ]);
        $request = $s3->createPresignedRequest($command, '+15 minutes');
        $signedUrl = (string) $request->getUri();

        return redirect()->away($signedUrl);
    }

    /**
     * Download PDF cetak masal (gabungan surat per Tahun + Tahap).
     * File disimpan di R2 path: bantuan/surat-masal/{filename}
     */
    public function downloadMasal(string $filename)
    {
        abort_unless(Auth::user()?->can('bantuan.view') || Auth::user()?->can('bantuan.verify'), 403);

        $safeName = basename($filename);
        if ($safeName !== $filename || preg_match('/\A[A-Za-z0-9._-]+\.pdf\z/', $safeName) !== 1) {
            abort(404);
        }

        $relativePath = 'bantuan/surat-masal/' . $safeName;
        $disk = Storage::disk('r2');

        if (! $disk->exists($relativePath)) {
            abort(404, 'File PDF cetak masal tidak ditemukan di R2.');
        }

        $s3 = new S3Client([
            'endpoint' => config('filesystems.disks.r2.endpoint'),
            'region' => config('filesystems.disks.r2.region', 'auto'),
            'version' => 'latest',
            'use_path_style_endpoint' => true,
            'credentials' => [
                'key' => config('filesystems.disks.r2.key'),
                'secret' => config('filesystems.disks.r2.secret'),
            ],
        ]);

        $command = $s3->getCommand('GetObject', [
            'Bucket' => config('filesystems.disks.r2.bucket'),
            'Key' => $relativePath,
            'ResponseContentDisposition' => 'attachment; filename="' . $safeName . '"',
        ]);
        $request = $s3->createPresignedRequest($command, '+15 minutes');
        $signedUrl = (string) $request->getUri();

        return redirect()->away($signedUrl);
    }
}

