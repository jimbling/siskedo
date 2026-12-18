<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\TahunAjaran;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TahunAjaran> */
class TahunAjaranFactory extends Factory
{
    protected $model = TahunAjaran::class;

    public function definition(): array
    {
        $year = fake()->unique()->numberBetween(2020, 2035);

        return [
            'tahun_ajaran' => $year.'/'.($year + 1),
            'semester_aktif' => 'Ganjil',
            'aktif' => false,
        ];
    }
}
