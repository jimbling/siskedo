<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class LoginSessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_form_login_tidak_menyediakan_ingat_saya(): void
    {
        Livewire::test(Login::class)
            ->assertOk()
            ->assertDontSee('Ingat saya')
            ->assertDontSee('name="remember"', false);
    }

    public function test_login_berhasil_masuk_ke_dashboard_tanpa_remember(): void
    {
        $password = Str::password(16);
        $user = User::factory()->create([
            'email' => 'pengguna@sekolah.test',
            'password' => Hash::make($password),
        ]);

        Livewire::test(Login::class)
            ->set('email', 'pengguna@sekolah.test')
            ->set('password', $password)
            ->call('login')
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }
}
