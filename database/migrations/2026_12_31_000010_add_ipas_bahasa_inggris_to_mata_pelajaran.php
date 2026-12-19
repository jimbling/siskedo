<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mata_pelajaran')) {
            return;
        }

        $now = now();
        $defaults = [
            [
                'kode' => 'IPAS',
                'nama' => 'Ilmu Pengetahuan Alam dan Sosial (IPAS)',
                'alias' => 'IPAS, Ilmu Pengetahuan Alam dan Sosial, Ilmu Pengetahuan Alam dan Sosial (IPAS), IPAS (Ilmu Pengetahuan Alam dan Sosial)',
                'urutan' => 45,
            ],
            [
                'kode' => 'BING',
                'nama' => 'Bahasa Inggris',
                'alias' => 'BING, BIG, Inggris, Bahasa Inggris',
                'urutan' => 80,
            ],
        ];

        foreach ($defaults as $row) {
            if (DB::table('mata_pelajaran')->where('kode', $row['kode'])->exists()) {
                continue;
            }
            if (DB::table('mata_pelajaran')->where('nama', $row['nama'])->exists()) {
                continue;
            }

            DB::table('mata_pelajaran')->insert([
                'kode' => $row['kode'],
                'nama' => $row['nama'],
                'alias' => $row['alias'],
                'urutan' => $row['urutan'],
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('mata_pelajaran')) {
            return;
        }

        foreach (['IPAS', 'BING'] as $kode) {
            $id = DB::table('mata_pelajaran')->where('kode', $kode)->value('id');
            if (! $id) {
                continue;
            }
            if (Schema::hasTable('rapor_nilai') && DB::table('rapor_nilai')->where('mata_pelajaran_id', $id)->exists()) {
                continue;
            }

            DB::table('mata_pelajaran')->where('id', $id)->delete();
        }
    }
};
