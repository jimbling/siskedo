<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\MataPelajaran;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MataPelajaran> */
class MataPelajaranFactory extends Factory
{
    protected $model = MataPelajaran::class;

    public function definition(): array
    {
        return [
            'kode' => fake()->unique()->bothify('MP###'),
            'nama' => 'Mata Pelajaran '.fake()->unique()->word(),
            'alias' => null,
            'urutan' => fake()->numberBetween(1, 99),
            'is_active' => true,
        ];
    }
}
