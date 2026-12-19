<?php

namespace Tests\Feature;

use App\Livewire\Auth\AccountSettings;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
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

    public function test_mulai_pengaturan_2fa_menghasilkan_qr_code(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        Livewire::test(AccountSettings::class)
            ->call('beginTwoFactorSetup')
            ->assertOk()
            ->assertSet('showTwoFactorSetup', true)
            ->assertSee('Scan QR Code')
            ->assertSee('data:image/svg+xml', false);
    }

    public function test_ubah_kata_sandi_dengan_sandi_lama_salah_menampilkan_galat_dan_toast(): void
    {
        $sandiLama = 'Lama-'.Str::random(12);
        $sandiBaru = 'Baru-'.Str::random(12);
        $user = User::factory()->create(['password' => Hash::make($sandiLama)]);

        $this->actingAs($user);

        Livewire::test(AccountSettings::class)
            ->set('currentPassword', 'sandi-yang-salah')
            ->set('newPassword', $sandiBaru)
            ->set('confirmPassword', $sandiBaru)
            ->call('updatePassword')
            ->assertHasErrors(['currentPassword'])
            ->assertSee('Kata sandi saat ini salah.')
            ->assertDispatched('toast-show');

        $this->assertTrue(Hash::check($sandiLama, $user->fresh()->password));
    }

    public function test_ubah_kata_sandi_berhasil_menampilkan_toast(): void
    {
        $sandiLama = 'Lama-'.Str::random(12);
        $sandiBaru = 'Baru-'.Str::random(12);
        $user = User::factory()->create(['password' => Hash::make($sandiLama)]);

        $this->actingAs($user);

        Livewire::test(AccountSettings::class)
            ->set('currentPassword', $sandiLama)
            ->set('newPassword', $sandiBaru)
            ->set('confirmPassword', $sandiBaru)
            ->call('updatePassword')
            ->assertHasNoErrors()
            ->assertDispatched('toast-show');

        $this->assertTrue(Hash::check($sandiBaru, $user->fresh()->password));
    }
}
