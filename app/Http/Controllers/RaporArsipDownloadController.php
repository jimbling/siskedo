<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\RaporArsip;
use App\Services\Rapor\RaporArsipService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class RaporArsipDownloadController extends Controller
{
    /**
     * Unduh satu berkas arsip rapor secara langsung.
     */
    public function unduhSatu(RaporArsip $arsip): Response
    {
        abort_unless(auth()->user()?->can('rapor.view'), 403);

        // Eager load relations needed for filename generation
        $arsip->load(['tahunAjaran', 'kelas']);

        $service = app(RaporArsipService::class);

        return $service->unduhSatu($arsip);
    }

    /**
     * Unduh massal berkas arsip rapor sesuai filter.
     * Menggunakan ZipArchive streaming untuk efisiensi memori di shared hosting.
     */
    public function unduhMassal(Request $request, RaporArsipService $service): Response
    {
        abort_unless(auth()->user()?->can('rapor.view'), 403);

        $tahunAjaranId = $request->get('tahun_ajaran_id');
        $semester = $request->get('semester');
        $kelasId = $request->get('kelas_id');

        $arsipList = $service->kumpulkanUntukZip($tahunAjaranId, $semester, $kelasId);

        if (empty($arsipList)) {
            return redirect()->route('akademik.rapor.arsip')
                ->with('error', 'Tidak ada berkas arsip yang sesuai dengan filter yang dipilih.');
        }

        $zip = new \ZipArchive;
        $zipName = 'rapor_arsip_'.now()->format('Ymd_His').'.zip';
        $tmpPath = tempnam(sys_get_temp_dir(), 'rapor_zip_');
        if ($tmpPath === false || $zip->open($tmpPath, \ZipArchive::OVERWRITE | \ZipArchive::CREATE) !== true) {
            throw new \RuntimeException('Gagal membuat berkas arsip ZIP.');
        }

        $disk = Storage::disk('local');

        foreach ($arsipList as $arsip) {
            if ($disk->exists($arsip->path)) {
                $content = $disk->get($arsip->path);
                $fileName = $service->namaUnduh($arsip);
                $zip->addFromString($fileName, $content);
            }
        }

        $zip->close();

        return response()->streamDownload(function () use ($tmpPath) {
            if (is_file($tmpPath)) {
                readfile($tmpPath);
                @unlink($tmpPath);
            }
        }, $zipName, [
            'Content-Type' => 'application/zip',
        ]);
    }
}
