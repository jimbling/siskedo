<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\TahunAjaran;
use Illuminate\Database\Seeder;

class AkademikSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['tahun_ajaran' => '2023/2024', 'semester_aktif' => 'Genap', 'aktif' => false],
            ['tahun_ajaran' => '2024/2025', 'semester_aktif' => 'Ganjil', 'aktif' => false],
            ['tahun_ajaran' => '2025/2026', 'semester_aktif' => 'Ganjil', 'aktif' => true],
            ['tahun_ajaran' => '2026/2027', 'semester_aktif' => 'Ganjil', 'aktif' => false],
        ];

        foreach ($rows as $row) {
            TahunAjaran::firstOrCreate(
                ['tahun_ajaran' => $row['tahun_ajaran']],
                $row + ['keterangan' => null]
            );
        }
    }
}
