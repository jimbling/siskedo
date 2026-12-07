<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SchoolIdentity;
use App\Services\RekapBantuanService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;

class RekapBantuanController extends Controller
{
    /** Generate and serve PDF rekap per tahun */
    public function download(int $tahun): BinaryFileResponse
    {
        // Generate PDF via service
        $sekolah = SchoolIdentity::instance();
        $url = url('/rekap-bantuan/' . $tahun . '/download');
        $relativePath = RekapBantuanService::generatePDF($tahun, $sekolah, $url);

        // Local disk root is storage/app/private, so resolve via the disk
        $filePath = Storage::disk('local')->path($relativePath);
        if (! is_file($filePath)) {
            abort(404, 'File rekap tidak ditemukan.');
        }

        $filename = 'rekap-bantuan-' . $tahun . '.pdf';

        return response()->download($filePath, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
