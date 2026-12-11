<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\SiswaRombel;
use App\Models\TahunAjaran;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiswaRombel>
 */
class SiswaRombelFactory extends Factory
{
    public function definition(): array
    {
        return [
            'uuid' => (string) $this->faker->uuid(),
            'siswa_id' => Siswa::factory(),
            'tahun_ajaran_id' => TahunAjaran::factory(),
            'kelas_id' => Kelas::factory(),
            'status' => SiswaRombel::STATUS_AKTIF,
            'tanggal_mulai' => null,
            'tanggal_selesai' => null,
            'keterangan' => null,
        ];
    }
}
