<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\MataPelajaran;
use App\Models\Rapor;
use App\Models\RaporNilai;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RaporNilai> */
class RaporNilaiFactory extends Factory
{
    protected $model = RaporNilai::class;

    public function definition(): array
    {
        return [
            'rapor_id' => Rapor::factory(),
            'mata_pelajaran_id' => MataPelajaran::factory(),
            'nilai' => fake()->numberBetween(65, 95),
            'capaian_kompetensi' => null,
        ];
    }
}
