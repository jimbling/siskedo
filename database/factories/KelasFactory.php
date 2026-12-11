<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Kelas;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Kelas>
 */
class KelasFactory extends Factory
{
    public function definition(): array
    {
        $tingkat = $this->faker->numberBetween(1, 6);

        return [
            'uuid' => (string) $this->faker->uuid(),
            'tingkat' => $tingkat,
            'nama' => 'Kelas ' . $tingkat,
            'kode' => null,
            'urutan' => $tingkat,
            'is_active' => true,
        ];
    }
}
