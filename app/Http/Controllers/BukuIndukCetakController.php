<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\BukuIndukCetak;
use App\Models\SchoolIdentity;
use App\Models\Siswa;
use App\Services\BukuIndukPdfService;
use Aws\S3\S3Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class BukuIndukCetakController extends Controller
{
    /**
     * Download/serve PDF Buku Induk yang sudah di-generate (Full R2).
     * Jika file hilang di R2 tapi record cetak ada, regenerate dari tanggal tersimpan.
     */
    public function download(Siswa $siswa)
    {
        $riwayat = BukuIndukCetak::where('siswa_id', $siswa->id)->first();

        abort_if(! $riwayat, 404, 'Buku induk belum di-generate untuk siswa ini.');

        $filePath = $riwayat->file_path ?: 'buku-induk/'.$siswa->uuid.'.pdf';
        $disk = Storage::disk('r2');

        if (! $disk->exists($filePath)) {
            // Regenerate menggunakan tanggal_cetak tersimpan
            $riwayat = BukuIndukPdfService::generate(
                $siswa,
                SchoolIdentity::query()->first(),
                $riwayat->tanggal_cetak?->toDateString(),
                Auth::id(),
            );
            $filePath = $riwayat->file_path ?: 'buku-induk/'.$siswa->uuid.'.pdf';
        }

        if ($disk->exists($filePath)) {
            return redirect()->away(
                $this->signedUrl($filePath, 'attachment; filename="'.$this->fileName($siswa).'"', 15)
            );
        }

        // Fallback legacy: file lokal lama
        if (Storage::disk('local')->exists($filePath)) {
            return response()->download(Storage::disk('local')->path($filePath), $this->fileName($siswa));
        }

        abort(404, 'File PDF Buku Induk tidak ditemukan.');
    }

    /**
     * Generate PDF untuk satu siswa dengan tanggal tertentu, lalu unduh (Full R2).
     */
    public function cetak(Request $request, Siswa $siswa)
    {
        $validated = $request->validate([
            'tanggal' => 'nullable|date|before_or_equal:today',
        ]);

        BukuIndukPdfService::generate(
            $siswa,
            SchoolIdentity::query()->first(),
            $validated['tanggal'] ?? now()->toDateString(),
            Auth::id(),
        );

        return $this->download($siswa);
    }

    /**
     * Buat signed URL R2 (temporary).
     */
    private function signedUrl(string $key, ?string $contentDisposition = null, int $minutes = 15): string
    {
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

        $params = [
            'Bucket' => config('filesystems.disks.r2.bucket'),
            'Key' => $key,
        ];
        if ($contentDisposition) {
            $params['ResponseContentDisposition'] = $contentDisposition;
        }

        $command = $s3->getCommand('GetObject', $params);
        $request = $s3->createPresignedRequest($command, '+'.$minutes.' minutes');

        return (string) $request->getUri();
    }

    private function fileName(Siswa $siswa): string
    {
        $nama = str_replace([' ', '/', '\\'], '_', (string) $siswa->nama_lengkap);

        return 'Buku_Induk_'.($siswa->nipd ?: $siswa->uuid).'_'.$nama.'.pdf';
    }
}

