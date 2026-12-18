<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Rapor;
use App\Models\RaporEkstrakurikuler;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RaporEkstrakurikuler> */
class RaporEkstrakurikulerFactory extends Factory
{
    protected $model = RaporEkstrakurikuler::class;

    public function definition(): array
    {
        return [
            'rapor_id' => Rapor::factory(),
            'nama' => fake()->randomElement(['TBTQ', 'Seni Tari', 'Pramuka']),
            'nilai' => fake()->randomElement(['B', 'SB', 'C']),
            'keterangan' => null,
        ];
    }
}
