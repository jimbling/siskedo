<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\FotoSiswa;
use App\Models\Siswa;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<FotoSiswa>
 */
class FotoSiswaFactory extends Factory
{
    protected $model = FotoSiswa::class;

    public function definition(): array
    {
        $jenis = fake()->randomElement([FotoSiswa::JENIS_MASUK, FotoSiswa::JENIS_LULUS]);
        $uuid = (string) Str::uuid();

        return [
            'uuid' => (string) Str::uuid(),
            'siswa_id' => Siswa::factory(),
            'jenis' => $jenis,
            'tahun_ajaran_id' => null,
            'path' => 'siswa/foto/' . $uuid . '/' . $jenis . '-dummy.jpg',
            'mime' => 'image/jpeg',
            'ukuran' => 1024,
            'uploaded_by' => null,
        ];
    }

    public function masuk(): static
    {
        return $this->state(fn (): array => [
            'jenis' => FotoSiswa::JENIS_MASUK,
        ]);
    }

    public function lulus(): static
    {
        return $this->state(fn (): array => [
            'jenis' => FotoSiswa::JENIS_LULUS,
        ]);
    }
}
