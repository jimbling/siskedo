<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SchoolIdentity;
use App\Services\RekapBantuanService;
use Aws\S3\S3Client;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;

class RekapBantuanController extends Controller
{
    /** Generate and serve PDF rekap per tahun (Full R2) */
    public function download(int $tahun)
    {
        // Generate PDF via service (menyimpan ke R2)
        $sekolah = SchoolIdentity::instance();
        $url = url('/rekap-bantuan/' . $tahun . '/download');
        $relativePath = RekapBantuanService::generatePDF($tahun, $sekolah, $url);

        $disk = Storage::disk('r2');

        // Verifikasi file ada di R2
        if (! $disk->exists($relativePath)) {
            abort(404, 'File rekap tidak ditemukan di R2.');
        }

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

        $bucket = config('filesystems.disks.r2.bucket');
        $command = $s3->getCommand('GetObject', [
            'Bucket' => $bucket,
            'Key' => $relativePath,
            'ResponseContentDisposition' => 'attachment; filename="rekap-bantuan-' . $tahun . '.pdf"',
        ]);
        $request = $s3->createPresignedRequest($command, '+15 minutes');
        $signedUrl = (string) $request->getUri();

        // Redirect browser langsung ke R2 (tanpa lewat hosting)
        return redirect()->away($signedUrl);
    }
}

