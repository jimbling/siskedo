<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Backfill siswa yang sudah berstatus lulus/pindah/keluar menjadi record mutasi_siswa
     * agar dashboard Peserta Didik Non-Aktif langsung berisi data lama.
     */
    public function up(): void
    {
        if (! Schema::hasTable('mutasi_siswa')) {
            return;
        }

        $now = now();

        $siswas = DB::table('siswa')
            ->whereIn('status', ['lulus', 'pindah', 'keluar'])
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('mutasi_siswa')
                    ->whereColumn('mutasi_siswa.siswa_id', 'siswa.id')
                    ->whereIn('mutasi_siswa.tipe', ['lulus', 'pindah', 'keluar'])
                    ->where('mutasi_siswa.status', 'aktif');
            })
            ->get(['id', 'status', 'updated_at']);

        foreach ($siswas as $siswa) {
            $rombel = DB::table('siswa_rombel')
                ->where('siswa_id', $siswa->id)
                ->orderByDesc('id')
                ->first();

            $tanggal = $rombel->tanggal_selesai ?? null;
            $tanggal = $tanggal ?: ($siswa->updated_at ? substr((string) $siswa->updated_at, 0, 10) : null);

            DB::table('mutasi_siswa')->insert([
                'uuid' => (string) Str::uuid(),
                'siswa_id' => $siswa->id,
                'tipe' => $siswa->status,
                'alasan_id' => null,
                'tanggal_kejadian' => $tanggal,
                'tahun_ajaran_id' => $rombel->tahun_ajaran_id ?? null,
                'kelas_asal_id' => $rombel->kelas_id ?? null,
                'status' => 'aktif',
                'snapshot_sebelum' => null,
                'snapshot_sesudah' => null,
                'created_by' => null,
                'updated_by' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus data backfill (event log).
    }
};
