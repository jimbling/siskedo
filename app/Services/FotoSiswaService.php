<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\FotoSiswa;
use App\Models\Siswa;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

/**
 * Menyimpan / mengganti / menghapus foto siswa per jenis (masuk & lulus).
 * Berkas disimpan privat di R2 (siswa/foto/{uuid}/...) dan diakses lewat
 * route terotorisasi (signed URL).
 */
final class FotoSiswaService
{
    public function simpan(
        Siswa $siswa,
        string $jenis,
        UploadedFile $file,
        ?int $tahunAjaranId = null,
        ?int $userId = null,
    ): FotoSiswa {
        if (! FotoSiswa::jenisValid($jenis)) {
            throw new InvalidArgumentException("Jenis foto tidak valid: {$jenis}");
        }

        $ext = strtolower((string) ($file->extension() ?: $file->getClientOriginalExtension() ?: 'jpg'));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }

        $dir = 'siswa/foto/' . $siswa->uuid;
        $filename = $jenis . '-' . now()->format('YmdHis') . '-' . Str::lower(Str::random(6)) . '.' . $ext;
        $path = $dir . '/' . $filename;

        $mime = $file->getMimeType() ?: null;
        $ukuran = $file->getSize() ?: null;

        $disk = Storage::disk('r2');
        $stored = $disk->putFileAs($dir, $file, $filename);

        if (! $stored || ! $disk->exists($path)) {
            throw new RuntimeException('Gagal menyimpan foto siswa ke penyimpanan awan (R2).');
        }

        $oldPath = null;

        try {
            $existing = $siswa->fotoSiswa()->where('jenis', $jenis)->first();
            $oldPath = $existing?->path;

            $record = FotoSiswa::updateOrCreate(
                [
                    'siswa_id' => $siswa->id,
                    'jenis' => $jenis,
                ],
                [
                    'tahun_ajaran_id' => $tahunAjaranId,
                    'path' => $path,
                    'mime' => $mime,
                    'ukuran' => $ukuran,
                    'uploaded_by' => $userId ?? auth()->id(),
                ]
            );
        } catch (\Throwable $e) {
            try {
                $disk->delete($path);
            } catch (\Throwable) {
                // abaikan kegagalan cleanup
            }

            throw $e;
        }

        if ($oldPath && $oldPath !== $path) {
            $this->hapusBerkas($oldPath);
            $this->lepasFotoLama($siswa, $oldPath);
        }

        AuditLogger::record(
            $oldPath ? 'siswa.foto.ganti' : 'siswa.foto.unggah',
            $siswa,
            ['jenis' => $jenis, 'path' => $oldPath],
            ['jenis' => $jenis, 'path' => $path, 'tahun_ajaran_id' => $tahunAjaranId]
        );

        return $record;
    }

    public function hapus(Siswa $siswa, string $jenis, ?int $userId = null): bool
    {
        if (! FotoSiswa::jenisValid($jenis)) {
            throw new InvalidArgumentException("Jenis foto tidak valid: {$jenis}");
        }

        $record = $siswa->fotoSiswa()->where('jenis', $jenis)->first();
        if (! $record) {
            return false;
        }

        $path = $record->path;
        $record->delete();
        $this->hapusBerkas($path);
        $this->lepasFotoLama($siswa, $path);

        AuditLogger::record(
            'siswa.foto.hapus',
            $siswa,
            ['jenis' => $jenis, 'path' => $path],
            []
        );

        return true;
    }

    /**
     * Bersihkan kolom legacy `foto_path` bila menunjuk berkas yang sama.
     */
    private function lepasFotoLama(Siswa $siswa, string $path): void
    {
        if ($siswa->foto_path === $path) {
            $siswa->forceFill(['foto_path' => null])->save();
        }
    }

    private function hapusBerkas(string $path): void
    {
        $path = ltrim($path, '/');

        try {
            if (str_starts_with($path, 'siswa/foto/')) {
                $disk = Storage::disk('r2');
                if ($disk->exists($path)) {
                    $disk->delete($path);
                }
            }

            // Legacy local (termasuk prefix public/)
            $local = Storage::disk('local');
            foreach ([$path, 'public/' . $path] as $candidate) {
                if ($local->exists($candidate)) {
                    $local->delete($candidate);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Gagal menghapus berkas foto siswa', [
                'path' => $path,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
