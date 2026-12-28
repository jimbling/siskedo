<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\DokumenSiswa;
use App\Models\FotoSiswa;
use App\Models\Siswa;
use Aws\S3\S3Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DokumenController extends Controller
{
    /**
     * Tampilkan foto utama siswa (prioritas foto lulus, lalu foto masuk,
     * lalu fallback kolom legacy foto_path).
     */
    public function foto(Request $request, Siswa $siswa)
    {
        abort_unless($request->user()?->can('siswa.view'), 403);

        $foto = $siswa->fotoUtama;
        if ($foto && ! empty($foto->path)) {
            return $this->sajikanFoto($foto->path);
        }

        if (empty($siswa->foto_path)) {
            abort(404);
        }

        return $this->sajikanFoto($siswa->foto_path);
    }

    /**
     * Tampilkan foto siswa berdasarkan jenis (masuk / lulus).
     */
    public function fotoJenis(Request $request, Siswa $siswa, string $jenis)
    {
        abort_unless($request->user()?->can('siswa.view'), 403);
        abort_unless(FotoSiswa::jenisValid($jenis), 404);

        $foto = $siswa->fotoSiswa()->where('jenis', $jenis)->first();
        abort_if(! $foto || empty($foto->path), 404);

        return $this->sajikanFoto($foto->path);
    }

    /**
     * Sajikan berkas foto dari R2 (signed URL) atau fallback disk lokal.
     */
    private function sajikanFoto(string $path)
    {
        // R2 path. Jangan biarkan kegagalan kredensial/jaringan R2 menjadi 500;
        // fallback ke disk lokal atau 404 agar UI bisa menampilkan inisial.
        if (str_starts_with($path, 'siswa/foto/')) {
            try {
                $disk = Storage::disk('r2');
                if ($disk->exists($path)) {
                    return redirect()->away($this->signedUrl($path, null, 10));
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Foto siswa gagal diakses dari R2', [
                    'path' => $path,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Legacy local
        if (! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path);
    }

    /**
     * Unduh dokumen siswa dari storage (akses terotorisasi).
     * R2-first, fallback ke disk lokal untuk file legacy.
     */
    public function download(Request $request, DokumenSiswa $dokumen)
    {
        abort_unless($request->user()?->can('dokumen.download'), 403);
        abort_if(empty($dokumen->file_path), 404);

        $dokumen->loadMissing('siswa');
        $rawName = (string) ($dokumen->siswa?->nama_lengkap ?? 'siswa');
        $namaSiswa = trim(preg_replace('/[\\\\\\/:*?"<>|]+/', ' ', $rawName));
        $namaSiswa = preg_replace('/\s+/', ' ', $namaSiswa) ?: 'siswa';
        $ekstensi = pathinfo($dokumen->file_path, PATHINFO_EXTENSION);
        $namaAsli = $dokumen->jenis_label.'_'.$namaSiswa.'.'.$ekstensi;

        // R2 path
        if (str_starts_with($dokumen->file_path, 'dokumen/siswa/')) {
            $disk = Storage::disk('r2');
            if (! $disk->exists($dokumen->file_path)) {
                abort(404);
            }

            return redirect()->away($this->signedUrl($dokumen->file_path, 'attachment; filename="'.$namaAsli.'"', 10));
        }

        // Legacy local
        if (! Storage::disk('local')->exists($dokumen->file_path)) {
            abort(404);
        }

        return Storage::disk('local')->download($dokumen->file_path, $namaAsli);
    }

    /**
     * Preview dokumen siswa (inline) dari storage (akses terotorisasi).
     * R2-first, fallback ke disk lokal untuk file legacy.
     */
    public function preview(Request $request, DokumenSiswa $dokumen)
    {
        abort_unless($request->user()?->can('dokumen.view'), 403);
        abort_if(empty($dokumen->file_path), 404);

        $namaAsli = $dokumen->jenis_label.'.'.pathinfo($dokumen->file_path, PATHINFO_EXTENSION);
        $mime = $dokumen->mime ?: 'application/octet-stream';

        // R2 path
        if (str_starts_with($dokumen->file_path, 'dokumen/siswa/')) {
            $disk = Storage::disk('r2');
            if (! $disk->exists($dokumen->file_path)) {
                abort(404);
            }

            return redirect()->away($this->signedUrl($dokumen->file_path, 'inline; filename="'.$namaAsli.'"', 10, $mime));
        }

        // Legacy local
        if (! Storage::disk('local')->exists($dokumen->file_path)) {
            abort(404);
        }

        $path = Storage::disk('local')->path($dokumen->file_path);
        $resolvedMime = $dokumen->mime
            ?: Storage::disk('local')->mimeType($dokumen->file_path)
            ?: 'application/octet-stream';

        return response()->file($path, [
            'Content-Type' => $resolvedMime,
            'Content-Disposition' => 'inline; filename="'.$namaAsli.'"',
        ]);
    }

    /**
     * Buat signed URL R2 (temporary). Default 10 menit.
     */
    private function signedUrl(string $key, ?string $contentDisposition = null, int $minutes = 10, ?string $contentType = null): string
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
        if ($contentType) {
            $params['ResponseContentType'] = $contentType;
        }

        $command = $s3->getCommand('GetObject', $params);
        $request = $s3->createPresignedRequest($command, '+'.$minutes.' minutes');

        return (string) $request->getUri();
    }
}

