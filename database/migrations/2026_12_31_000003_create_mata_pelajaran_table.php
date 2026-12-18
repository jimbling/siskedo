<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mata_pelajaran', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama');
            $table->text('alias')->nullable()
                ->comment('Sinonim / kode leger dipisah koma untuk pencocokan impor');
            $table->unsignedSmallInteger('urutan')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'urutan']);
        });

        $now = now();
        $defaults = [
            ['kode' => 'PAIDBP', 'nama' => 'Pendidikan Agama dan Budi Pekerti', 'alias' => 'PAIDBP, PABP, Pendidikan Agama, Agama dan Budi Pekerti, Pendidikan Agama Islam dan Budi Pekerti', 'urutan' => 10],
            ['kode' => 'PPDK', 'nama' => 'Pendidikan Pancasila', 'alias' => 'PPDK, PPKn, Pendidikan Pancasila dan Kewarganegaraan, Pancasila', 'urutan' => 20],
            ['kode' => 'BI', 'nama' => 'Bahasa Indonesia', 'alias' => 'BI, BIND, Bahasa Indonesia', 'urutan' => 30],
            ['kode' => 'MU', 'nama' => 'Matematika', 'alias' => 'MU, MAT, Matematika', 'urutan' => 40],
            ['kode' => 'PJODK', 'nama' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan (PJOK)', 'alias' => 'PJODK, PJOK, Penjas, Pendidikan Jasmani, Olahraga, dan Kesehatan', 'urutan' => 50],
            ['kode' => 'SB', 'nama' => 'Seni Budaya', 'alias' => 'SB, Seni Budaya dan Prakarya, SBdP, Seni Budaya', 'urutan' => 60],
            ['kode' => 'MLBD', 'nama' => 'Bahasa Jawa', 'alias' => 'MLBD, BJ, Bahasa Jawa, Muatan Lokal Bahasa Daerah', 'urutan' => 70],
        ];

        foreach ($defaults as $row) {
            DB::table('mata_pelajaran')->insertOrIgnore([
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
        Schema::dropIfExists('mata_pelajaran');
    }
};
