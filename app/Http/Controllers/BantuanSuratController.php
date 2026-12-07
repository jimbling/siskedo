<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SiswaProgramBantuan;
use App\Services\BantuanSuratService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class BantuanSuratController extends Controller
{
    /**
     * Download PDF Surat Keterangan untuk record bantuan tertentu.
     *
     * Jika file belum di-generate, service akan generate secara otomatis.
     */
    public function download(SiswaProgramBantuan $bantuan): BinaryFileResponse
    {
        abort_unless(Auth::user()?->can('bantuan.view') || Auth::user()?->can('bantuan.verify'), 403);

        // Pastikan relasi ter-load
        $bantuan->load('siswa', 'programBantuan');

        abort_if(!$bantuan->siswa, 404, 'Data siswa tidak ditemukan pada record bantuan ini.');

        $relativePath = $bantuan->file_surat_keterangan;

        // Jika file belum ada di storage, generate dulu
        if (! $relativePath || ! Storage::disk('local')->exists($relativePath)) {
            $relativePath = BantuanSuratService::generate($bantuan);
        }

        abort_unless(Storage::disk('local')->exists($relativePath), 404, 'File PDF surat keterangan tidak ditemukan.');

        $namaFile = 'Surat_Keterangan_'.str_replace([' ', '/', '\\'], '_', $bantuan->siswa->nama_lengkap).'.pdf';

        return response()->download(
            Storage::disk('local')->path($relativePath),
            $namaFile,
            ['Content-Type' => 'application/pdf']
        );
    }
}
