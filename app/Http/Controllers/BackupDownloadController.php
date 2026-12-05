<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use App\Models\BackupLog;

class BackupDownloadController extends Controller
{
    public function download(string $uuid): \Symfony\Component\HttpFoundation\Response
    {
        $log = BackupLog::where('uuid', $uuid)->firstOrFail();

        abort_unless(Auth::user()?->can('backup.manage'), 403);

        $path = $log->disk_path ?: ('siskedo/backups/' . $log->filename);

        if (!Storage::disk('local')->exists($path)) {
            abort(404, 'File backup tidak ditemukan');
        }

        return Storage::disk('local')->download($path, $log->filename ?: basename($path));
    }
}