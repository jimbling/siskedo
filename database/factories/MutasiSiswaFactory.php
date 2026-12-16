<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\MutasiSiswa;
use App\Models\Siswa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MutasiSiswa>
 */
class MutasiSiswaFactory extends Factory
{
    protected $model = MutasiSiswa::class;

    public function definition(): array
    {
        return [
            'siswa_id' => Siswa::factory(),
            'tipe' => MutasiSiswa::TIPE_LULUS,
            'tanggal_kejadian' => now()->toDateString(),
            'status' => MutasiSiswa::STATUS_AKTIF,
        ];
    }
}
