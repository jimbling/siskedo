<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\BackupLog;
use Aws\S3\S3Client;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class BackupDownloadController extends Controller
{
    public function download(string $uuid): \Symfony\Component\HttpFoundation\Response
    {
        $log = BackupLog::where('uuid', $uuid)->firstOrFail();

        abort_unless(Auth::user()?->can('backup.manage'), 403);

        $path = $log->disk_path ?: ('siskedo/backups/' . $log->filename);

        // 1) Utamakan file lokal (cadangan utama)
        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->download($path, $log->filename ?: basename($path));
        }

        // 2) Fallback ke salinan R2 (offsite)
        if ($log->r2_path && Storage::disk('r2')->exists($log->r2_path)) {
            $filename = $log->filename ?: basename($log->r2_path);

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
                'Key' => $log->r2_path,
                'ResponseContentDisposition' => 'attachment; filename="'.$filename.'"',
            ]);
            $request = $s3->createPresignedRequest($command, '+15 minutes');

            return redirect()->away((string) $request->getUri());
        }

        abort(404, 'File backup tidak ditemukan (lokal maupun R2).');
    }
}
