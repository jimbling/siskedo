<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AlasanMutasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AlasanMutasi>
 */
class AlasanMutasiFactory extends Factory
{
    protected $model = AlasanMutasi::class;

    public function definition(): array
    {
        return [
            'kode' => str_pad((string) $this->faker->unique()->numberBetween(1, 99), 2, '0', STR_PAD_LEFT),
            'label' => $this->faker->words(2, true),
            'alias' => null,
            'keterangan' => null,
            'sort' => 0,
            'is_active' => true,
        ];
    }
}
