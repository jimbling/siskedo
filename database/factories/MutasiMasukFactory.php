<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\MutasiMasuk;
use App\Models\TahunAjaran;
use Illuminate\Database\Eloquent\Factories\Factory;

class MutasiMasukFactory extends Factory
{
    protected $model = MutasiMasuk::class;

    public function definition(): array
    {
        $tahunAjaranId = TahunAjaran::query()->first()?->id;

        if (! $tahunAjaranId) {
            $tahunAjaranId = TahunAjaran::create([
                'tahun_ajaran' => '2026/2027',
                'semester_aktif' => 'Ganjil',
                'aktif' => true,
                'tanggal_mulai' => '2026-07-01',
                'tanggal_selesai' => '2027-06-30',
            ])->id;
        }

        return [
            'nisn' => (string) fake()->unique()->numerify('##########'),
            'nama_lengkap' => fake()->name(),
            'jenis_kelamin' => fake()->randomElement(['L', 'P']),
            'tempat_lahir' => fake()->city(),
            'tanggal_lahir' => fake()->date('2015-01-01', '2019-12-31'),
            'nama_ayah' => fake()->name('male'),
            'nama_ibu' => fake()->name('female'),
            'sekolah_asal' => 'SD Negeri Contoh '.fake()->numberBetween(1, 20),
            'npsn_sekolah_asal' => (string) fake()->numerify('########'),
            'alamat_sekolah_asal' => fake()->address(),
            'nomor_surat' => '400.3.5/'.fake()->unique()->numerify('###'),
            'tanggal_surat' => now()->toDateString(),
            'tahun_ajaran_id' => $tahunAjaranId,
            'keterangan' => null,
            'status' => MutasiMasuk::STATUS_MENUNGGU,
        ];
    }
}
