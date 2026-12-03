<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\DokumenSiswa;
use App\Models\Siswa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DokumenController extends Controller
{
    /**
     * Tampilkan foto profil siswa dari storage privat (akses terotorisasi).
     */
    public function foto(Request $request, Siswa $siswa): StreamedResponse
    {
        abort_unless($request->user() !== null, 403);

        if (empty($siswa->foto_path) || ! Storage::disk('local')->exists($siswa->foto_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($siswa->foto_path);
    }

    /**
     * Unduh dokumen siswa dari storage privat (akses terotorisasi).
     */
    public function download(Request $request, DokumenSiswa $dokumen): StreamedResponse
    {
        abort_unless($request->user() !== null, 403);

        if (empty($dokumen->file_path) || ! Storage::disk('local')->exists($dokumen->file_path)) {
            abort(404);
        }

        $dokumen->loadMissing('siswa');
        $rawName = (string) ($dokumen->siswa?->nama_lengkap ?? 'siswa');
        // Buang karakter yang tidak aman untuk nama file, rapikan spasi.
        $namaSiswa = trim(preg_replace('/[\\\\\\/:*?"<>|]+/', ' ', $rawName));
        $namaSiswa = preg_replace('/\s+/', ' ', $namaSiswa) ?: 'siswa';
        $ekstensi = pathinfo($dokumen->file_path, PATHINFO_EXTENSION);
        $namaAsli = $dokumen->jenis_label.'_'.$namaSiswa.'.'.$ekstensi;

        return Storage::disk('local')->download($dokumen->file_path, $namaAsli);
    }

    /**
     * Preview dokumen siswa (inline) dari storage privat (akses terotorisasi).
     */
    public function preview(Request $request, DokumenSiswa $dokumen): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        abort_unless($request->user() !== null, 403);

        if (empty($dokumen->file_path) || ! Storage::disk('local')->exists($dokumen->file_path)) {
            abort(404);
        }

        $path = Storage::disk('local')->path($dokumen->file_path);
        $namaAsli = $dokumen->jenis_label . '.' . pathinfo($dokumen->file_path, PATHINFO_EXTENSION);
        $mime = $dokumen->mime
            ?: Storage::disk('local')->mimeType($dokumen->file_path)
            ?: 'application/octet-stream';

        return response()->file($path, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'inline; filename="'.$namaAsli.'"',
        ]);
    }
}