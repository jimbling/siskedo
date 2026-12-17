<?php

namespace Tests\Feature;

use App\Livewire\Auth\AccountSettings;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AccountSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_hak_akses_ditampilkan_dengan_penjelasan_singkat(): void
    {
        $user = User::factory()->create(['name' => 'Pengguna Dummy']);
        foreach (['siswa.view', 'siswa.create', 'bantuan.verify', 'izin.tidak_dikenal'] as $name) {
            Permission::findOrCreate($name, 'web');
        }
        $user->givePermissionTo(['siswa.view', 'siswa.create', 'bantuan.verify', 'izin.tidak_dikenal']);

        $this->actingAs($user);

        Livewire::test(AccountSettings::class)
            ->assertOk()
            ->assertDontSee('My Account')
            ->assertSee('Hak Akses')
            ->assertSee('4 izin aktif')
            ->assertSee('Lihat data siswa')
            ->assertSee('Daftar, detail & Buku Induk siswa')
            ->assertSee('Tambah siswa')
            ->assertSee('Verifikasi bantuan')
            ->assertSee('siswa.view')
            ->assertSee('Tidak dikenal');
    }

    public function test_tanpa_izin_menampilkan_pesan_kosong(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test(AccountSettings::class)
            ->assertOk()
            ->assertSee('Belum ada izin akses');
    }
}
