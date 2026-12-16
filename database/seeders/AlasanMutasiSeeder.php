<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AlasanMutasiSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['kode' => '01', 'label' => 'Mutasi', 'alias' => 'Pindah,Mutasi,Pindah sekolah'],
            ['kode' => '02', 'label' => 'Dikeluarkan', 'alias' => 'Dikeluarkan,DO,Drop out'],
            ['kode' => '03', 'label' => 'Mengundurkan diri', 'alias' => 'Mengundurkan diri,Undur diri'],
            ['kode' => '04', 'label' => 'Putus sekolah', 'alias' => 'Putus sekolah,Putus'],
            ['kode' => '05', 'label' => 'Wafat', 'alias' => 'Wafat,Meninggal,Meninggal dunia'],
            ['kode' => '06', 'label' => 'Hilang', 'alias' => 'Hilang'],
            ['kode' => '07', 'label' => 'Lulus', 'alias' => 'Lulus,Alumni'],
        ];

        foreach ($rows as $i => $row) {
            DB::table('alasan_mutasi')->updateOrInsert(
                ['kode' => $row['kode']],
                [
                    'label' => $row['label'],
                    'alias' => $row['alias'],
                    'sort' => $i + 1,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }
}
