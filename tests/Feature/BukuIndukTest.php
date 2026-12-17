<?php

namespace Tests\Feature;

use App\Livewire\BukuInduk\BukuIndukIndex;
use App\Livewire\BukuInduk\BukuIndukShow;
use App\Models\Siswa;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BukuIndukTest extends TestCase
{
    use RefreshDatabase;

    private function buatSiswa(array $attributes = []): Siswa
    {
        return Siswa::create(array_merge([
            'nama_lengkap' => 'Siswa Dummy',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ], $attributes));
    }

    public function test_index_component_renders(): void
    {
        Livewire::test(BukuIndukIndex::class)->assertOk();
    }

    public function test_filter_tahun_masuk_dan_hitungan_angkatan(): void
    {
        $this->buatSiswa(['nama_lengkap' => 'Budi Angkatan 2026', 'tahun_masuk' => '2026/2027']);
        $this->buatSiswa(['nama_lengkap' => 'Siti Angkatan 2025', 'tahun_masuk' => '2025']);
        $this->buatSiswa(['nama_lengkap' => 'Wati Tanggal 2024', 'tanggal_masuk' => '2024-07-15']);

        Livewire::test(BukuIndukIndex::class)
            ->assertSee('Angkatan 2026 (1 siswa)')
            ->set('tahunMasuk', '2026')
            ->assertSee('Budi Angkatan 2026')
            ->assertDontSee('Siti Angkatan 2025')
            ->assertSee('1 siswa tercatat masuk tahun 2026');

        Livewire::test(BukuIndukIndex::class)
            ->set('tahunMasuk', '2024')
            ->assertSee('Wati Tanggal 2024')
            ->assertDontSee('Budi Angkatan 2026');
    }

    public function test_tabel_menampilkan_thumbnail_foto_dan_fallback_inisial(): void
    {
        $berfoto = $this->buatSiswa([
            'nama_lengkap' => 'Budi Bergambar',
            'foto_path' => 'siswa/foto/dummy.jpg',
        ]);
        $this->buatSiswa(['nama_lengkap' => 'Sari Tanpa Foto']);

        Livewire::test(BukuIndukIndex::class)
            ->assertSee(route('siswa.foto', $berfoto), false)
            ->assertSee('BU')
            ->assertSee('SA');
    }

    public function test_show_component_renders(): void
    {
        $siswa = Siswa::first();

        if (! $siswa) {
            $this->markTestSkipped('Belum ada data siswa untuk diuji.');
        }

        Livewire::test(BukuIndukShow::class, ['siswa' => $siswa])->assertOk();
    }
}