<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Kelas;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class KelasSeeder extends Seeder
{
    public function run(): void
    {
        foreach (range(1, 6) as $tingkat) {
            $existing = Kelas::query()->where('tingkat', $tingkat)->whereNull('kode')->first();
            if ($existing) {
                $existing->update([
                    'nama' => 'Kelas ' . $tingkat,
                    'urutan' => $tingkat,
                    'is_active' => true,
                ]);
                continue;
            }

            Kelas::query()->create([
                'uuid' => (string) Str::uuid(),
                'tingkat' => $tingkat,
                'nama' => 'Kelas ' . $tingkat,
                'kode' => null,
                'urutan' => $tingkat,
                'is_active' => true,
            ]);
        }
    }
}
