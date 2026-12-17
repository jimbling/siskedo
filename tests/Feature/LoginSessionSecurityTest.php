<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
