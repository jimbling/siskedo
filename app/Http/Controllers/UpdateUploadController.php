<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

/**
 * Penerima potongan (chunk) paket pembaruan agar unggahan tidak dibatasi
 * upload_max_filesize/post_max_size PHP. Setiap potongan < 1 MB.
 */
class UpdateUploadController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can('update.run'), 403);

        $data = $request->validate([
            'upload_id' => ['required', 'uuid'],
            'index' => ['required', 'integer', 'min:0', 'max:9999'],
            'total' => ['required', 'integer', 'min:1', 'max:5000'],
            'chunk' => ['required', 'file', 'max:2048'],
        ]);

        $index = (int) $data['index'];
        $total = (int) $data['total'];
        if ($index >= $total) {
            abort(422, 'Indeks potongan tidak valid.');
        }

        $chunk = $request->file('chunk');
        $maxChunk = (int) config('update.chunk_bytes', 524288) * 2;
        if ((int) $chunk->getSize() > $maxChunk) {
            abort(422, 'Potongan berkas terlalu besar.');
        }

        $baseDir = rtrim((string) config('update.work_dir', storage_path('app/private/siskedo/updates')), '/\\')
            .DIRECTORY_SEPARATOR.'uploads';
        $this->pruneStaleUploads($baseDir);

        $dir = $baseDir.DIRECTORY_SEPARATOR.$data['upload_id'];
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            return response()->json(['message' => 'Gagal menyiapkan folder unggahan.'], 500);
        }

        $metaFile = $dir.DIRECTORY_SEPARATOR.'meta.json';
        if (is_file($metaFile)) {
            $meta = json_decode((string) @file_get_contents($metaFile), true);
            if (is_array($meta) && isset($meta['total']) && (int) $meta['total'] !== $total) {
                abort(422, 'Jumlah potongan tidak konsisten dengan unggahan sebelumnya.');
            }
        } else {
            @file_put_contents($metaFile, json_encode(['total' => $total]));
        }

        $chunk->move($dir, sprintf('%05d.part', $index));

        $zipName = $data['upload_id'].'.zip';
        $zipPath = $baseDir.DIRECTORY_SEPARATOR.$zipName;

        // Rakit bila semua potongan sudah lengkap.
        $complete = false;
        for ($i = 0; $i < $total; $i++) {
            if (! is_file($dir.DIRECTORY_SEPARATOR.sprintf('%05d.part', $i))) {
                return response()->json(['complete' => false, 'upload_id' => $data['upload_id']]);
            }
        }

        $out = @fopen($zipPath, 'wb');
        if ($out === false) {
            return response()->json(['message' => 'Gagal menyusun paket.'], 500);
        }

        $bytes = 0;
        for ($i = 0; $i < $total; $i++) {
            $part = $dir.DIRECTORY_SEPARATOR.sprintf('%05d.part', $i);
            $in = @fopen($part, 'rb');
            if ($in === false) {
                fclose($out);
                @unlink($zipPath);

                return response()->json(['message' => 'Potongan paket hilang.'], 422);
            }
            while (! feof($in)) {
                $buffer = fread($in, 1048576);
                if ($buffer === false) {
                    break;
                }
                fwrite($out, $buffer);
                $bytes += strlen($buffer);
            }
            fclose($in);
        }
        fclose($out);

        if ($bytes > (int) config('update.max_package_bytes', 1073741824)) {
            @unlink($zipPath);
            File::deleteDirectory($dir);

            return response()->json(['message' => 'Ukuran paket melebihi batas.'], 422);
        }

        $sha256 = hash_file('sha256', $zipPath);
        File::deleteDirectory($dir);
        $complete = true;

        return response()->json([
            'complete' => $complete,
            'upload_id' => $data['upload_id'],
            'sha256' => $sha256,
        ]);
    }

    /**
     * Bersihkan sisa unggahan yang terbengkalai (potongan direktori atau ZIP
     * yang tidak pernah dipasang) agar storage tidak menumpuk.
     */
    private function pruneStaleUploads(string $baseDir): void
    {
        if (! is_dir($baseDir)) {
            return;
        }
        $ttl = max(1, (int) config('update.upload_ttl_hours', 24)) * 3600;
        $cutoff = time() - $ttl;

        foreach (glob($baseDir.DIRECTORY_SEPARATOR.'*') ?: [] as $path) {
            if ($this->lastModified($path) >= $cutoff) {
                continue;
            }
            if (is_dir($path)) {
                File::deleteDirectory($path);
            } elseif (preg_match('/^[0-9a-f\-]{36}\.zip$/i', basename($path)) === 1) {
                @unlink($path);
            }
        }
    }

    private function lastModified(string $path): int
    {
        $latest = (int) @filemtime($path);
        if (is_dir($path)) {
            foreach (glob($path.DIRECTORY_SEPARATOR.'*') ?: [] as $child) {
                $latest = max($latest, $this->lastModified($child));
            }
        }

        return $latest;
    }
}
