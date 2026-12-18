<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Kelas;
use App\Models\Rapor;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Rapor> */
class RaporFactory extends Factory
{
    protected $model = Rapor::class;

    public function definition(): array
    {
        $kelas = Kelas::factory();

        return [
            'siswa_id' => Siswa::factory(),
            'tahun_ajaran_id' => TahunAjaran::factory(),
            'kelas_id' => $kelas,
            'tingkat' => 1,
            'semester' => Rapor::SEMESTER_GANJIL,
            'fase' => 'A',
            'sakit' => 0,
            'izin' => 0,
            'alpa' => 0,
            'sumber' => Rapor::SUMBER_MANUAL,
        ];
    }
}
