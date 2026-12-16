<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\MutasiMasuk;
use App\Services\AuditLogger;
use App\Services\MutasiMasukSuratService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MutasiMasukSuratController extends Controller
{
    /**
     * Cetak / unduh Surat Rekomendasi Telah Menerima Murid Pindahan.
     * Tambahkan ?preview=1 untuk tampil inline di browser.
     */
    public function surat(Request $request, MutasiMasuk $mutasiMasuk): Response
    {
        abort_unless($request->user()?->can('mutasi_masuk.view'), 403);
        abort_if($mutasiMasuk->isDibatalkan(), 422, 'Surat rekomendasi tidak dapat dicetak untuk mutasi yang sudah dibatalkan.');

        $service = app(MutasiMasukSuratService::class);
        $kurang = $service->identitasKurang();

        if ($kurang !== []) {
            abort(422, 'Lengkapi identitas sekolah terlebih dahulu: '.implode(', ', $kurang).'.');
        }

        $pdf = $service->generate($mutasiMasuk);

        AuditLogger::record(
            'mutasi_masuk.surat_dicetak',
            $mutasiMasuk,
            [],
            ['nomor_surat' => $mutasiMasuk->nomor_surat, 'tanggal_surat' => $mutasiMasuk->tanggal_surat?->toDateString()],
            (string) $request->user()->id,
        );

        $namaFile = 'Surat_Rekomendasi_Mutasi_Masuk_'
            .trim(preg_replace('/[^A-Za-z0-9]+/', '_', (string) $mutasiMasuk->nama_lengkap), '_')
            .'.pdf';
        $disposition = $request->boolean('preview') ? 'inline' : 'attachment';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$namaFile.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Lihat / unduh Surat Pindah hasil cetak Dapodik (dokumen privat).
     */
    public function suratPindah(Request $request, MutasiMasuk $mutasiMasuk): Response
    {
        abort_unless($request->user()?->can('mutasi_masuk.view'), 403);
        abort_if(empty($mutasiMasuk->surat_pindah_path), 404, 'Surat pindah Dapodik belum diunggah.');

        $disk = Storage::disk('local');
        if (! $disk->exists($mutasiMasuk->surat_pindah_path)) {
            abort(404, 'File surat pindah tidak ditemukan.');
        }

        $ext = pathinfo($mutasiMasuk->surat_pindah_path, PATHINFO_EXTENSION) ?: 'pdf';
        $namaFile = 'Surat_Pindah_Dapodik_'
            .trim(preg_replace('/[^A-Za-z0-9]+/', '_', (string) $mutasiMasuk->nama_lengkap), '_')
            .'.'.$ext;
        $absolute = $disk->path($mutasiMasuk->surat_pindah_path);
        $mime = $mutasiMasuk->surat_pindah_mime ?: ($disk->mimeType($mutasiMasuk->surat_pindah_path) ?: 'application/octet-stream');

        if ($request->boolean('preview')) {
            return response()->file($absolute, [
                'Content-Type' => $mime,
                'Content-Disposition' => 'inline; filename="'.$namaFile.'"',
            ]);
        }

        return $disk->download($mutasiMasuk->surat_pindah_path, $namaFile, ['Content-Type' => $mime]);
    }
}
