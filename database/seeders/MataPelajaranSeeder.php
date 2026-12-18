<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\MataPelajaran;
use Illuminate\Database\Seeder;

class MataPelajaranSeeder extends Seeder
{
    public function run(): void
    {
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
            MataPelajaran::query()->firstOrCreate(
                ['kode' => $row['kode']],
                [
                    'nama' => $row['nama'],
                    'alias' => $row['alias'],
                    'urutan' => $row['urutan'],
                    'is_active' => true,
                ],
            );
        }
    }
}
