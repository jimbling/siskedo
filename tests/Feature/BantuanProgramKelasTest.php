<?php

namespace Tests\Feature;

use App\Livewire\Bantuan\BantuanProgramIndex;
use App\Models\ProgramBantuan;
use App\Models\Siswa;
use App\Models\SiswaProgramBantuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class BantuanProgramKelasTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(): User
    {
        $user = User::factory()->create();
        Permission::findOrCreate('bantuan.view', 'web');
        $user->givePermissionTo('bantuan.view');

        return $user;
    }

    private function buatPip(): ProgramBantuan
    {
        return ProgramBantuan::query()->create([
            'kode' => 'PIP',
            'label' => 'Program Indonesia Pintar',
            'alias' => 'PIP',
        ]);
    }

    public function test_halaman_bantuan_menampilkan_kelas_dan_filter_kelas(): void
    {
        $pip = $this->buatPip();

        $siswaSatu = Siswa::factory()->create(['nama_lengkap' => 'Siswa Dummy Kelas Satu']);
        $siswaEmpat = Siswa::factory()->create(['nama_lengkap' => 'Siswa Dummy Kelas Empat']);

        SiswaProgramBantuan::create([
            'siswa_id' => $siswaSatu->id,
            'program_bantuan_id' => $pip->id,
            'tahun_terima' => '2026',
            'tahap' => '1',
            'status' => 'aktif',
            'kelas' => '1',
        ]);
        SiswaProgramBantuan::create([
            'siswa_id' => $siswaEmpat->id,
            'program_bantuan_id' => $pip->id,
            'tahun_terima' => '2026',
            'tahap' => '1',
            'status' => 'aktif',
            'kelas' => '4',
        ]);

        $user = $this->buatUser();

        Livewire::actingAs($user)
            ->test(BantuanProgramIndex::class)
            ->assertSee('Kelas 1')
            ->assertSee('Kelas 4')
            ->assertSee('Siswa Dummy Kelas Satu')
            ->assertSee('Siswa Dummy Kelas Empat')
            ->set('kelas', '1')
            ->assertSee('Siswa Dummy Kelas Satu')
            ->assertDontSee('Siswa Dummy Kelas Empat')
            ->set('kelas', '4')
            ->assertSee('Siswa Dummy Kelas Empat')
            ->assertDontSee('Siswa Dummy Kelas Satu')
            ->set('kelas', '')
            ->assertSee('Siswa Dummy Kelas Satu')
            ->assertSee('Siswa Dummy Kelas Empat');
    }
}
