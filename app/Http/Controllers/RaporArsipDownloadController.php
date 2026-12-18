<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\RaporArsip;
use App\Services\Rapor\RaporArsipService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RaporArsipDownloadController extends Controller
{
    /**
     * Unduh satu berkas arsip rapor secara langsung.
     */
    public function unduhSatu(RaporArsip $arsip): \Illuminate\Http\Response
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
    public function unduhMassal(Request $request, RaporArsipService $service): \Illuminate\Http\Response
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

        $zip = new \ZipArchive();
        $zipName = 'rapor_arsip_'.now()->format('Ymd_His').'.zip';

        $response = response()->streamDownload(function () use ($zip, $zipName, $arsipList, $service) {
            $zip->open('php://output', \ZipArchive::OVERWRITE | \ZipArchive::CREATE);

            $disk = Storage::disk('local');

            foreach ($arsipList as $arsip) {
                if ($disk->exists($arsip->path)) {
                    $content = $disk->get($arsip->path);
                    $fileName = $service->namaUnduh($arsip);
                    $zip->addFromString($fileName, $content);
                }
            }

            $zip->close();
        }, $zipName, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment',
        ]);

        return $response;
    }
}