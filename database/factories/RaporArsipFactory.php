<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Kelas;
use App\Models\Rapor;
use App\Models\RaporArsip;
use App\Models\TahunAjaran;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<RaporArsip> */
class RaporArsipFactory extends Factory
{
    protected $model = RaporArsip::class;

    public function definition(): array
    {
        $tahunAjaran = TahunAjaran::factory()->create();
        $kelas = Kelas::factory()->create();

        return [
            'tahun_ajaran_id' => $tahunAjaran->id,
            'kelas_id' => $kelas->id,
            'semester' => Rapor::SEMESTER_GANJIL,
            'nama_file_asli' => 'rapor-siswa.pdf',
            'path' => 'siskedo/rapor-arsip/'.Str::slug($tahunAjaran->tahun_ajaran, '-').'/'.Rapor::SEMESTER_GANJIL.'/'.Str::slug($kelas->labelLengkap(), '-').'.pdf',
            'ukuran_bytes' => rand(500, 5000),
            'jumlah_siswa' => rand(10, 50),
            'sumber' => 'pdf',
            'diunggah_oleh' => null,
        ];
    }
}