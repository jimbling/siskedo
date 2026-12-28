<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Pindahkan referensi foto lama (siswa.foto_path) ke tabel foto_siswa.
     *
     * Kolom siswa.foto_path sengaja TIDAK dihapus/diubah agar tetap bisa
     * menjadi fallback untuk data yang belum sempat dimigrasikan.
     */
    public function up(): void
    {
        $now = now();

        DB::table('siswa')
            ->whereNotNull('foto_path')
            ->where('foto_path', '!=', '')
            ->orderBy('id')
            ->chunkById(100, function ($siswas) use ($now): void {
                foreach ($siswas as $siswa) {
                    $pernahKelas6 = DB::table('siswa_rombel')
                        ->join('kelas', 'kelas.id', '=', 'siswa_rombel.kelas_id')
                        ->where('siswa_rombel.siswa_id', $siswa->id)
                        ->where('kelas.tingkat', '>=', 6)
                        ->exists();

                    $jenis = ($siswa->status === 'lulus' || $pernahKelas6) ? 'lulus' : 'masuk';

                    $tahunAjaranId = DB::table('siswa_rombel')
                        ->where('siswa_id', $siswa->id)
                        ->when(
                            $jenis === 'lulus',
                            fn ($q) => $q->orderByDesc('tahun_ajaran_id'),
                            fn ($q) => $q->orderBy('tahun_ajaran_id')
                        )
                        ->value('tahun_ajaran_id');

                    if ($tahunAjaranId !== null
                        && ! DB::table('tahun_ajaran')->where('id', $tahunAjaranId)->exists()) {
                        $tahunAjaranId = null;
                    }

                    DB::table('foto_siswa')->insertOrIgnore([
                        'uuid' => (string) Str::uuid(),
                        'siswa_id' => $siswa->id,
                        'jenis' => $jenis,
                        'tahun_ajaran_id' => $tahunAjaranId,
                        'path' => $siswa->foto_path,
                        'mime' => null,
                        'ukuran' => null,
                        'uploaded_by' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            });
    }

    public function down(): void
    {
        // Data hasil backfill dibiarkan; kolom siswa.foto_path tetap utuh.
    }
};
