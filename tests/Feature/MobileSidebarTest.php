<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileSidebarTest extends TestCase
{
    use RefreshDatabase;

    public function test_layout_menyediakan_tombol_dan_drawer_sidebar_mobile(): void
    {
        Menu::query()->create([
            'key' => 'uji.sidebar',
            'label' => 'Dasbor Uji',
            'icon' => 'home',
            'route' => 'dashboard',
            'sort' => 1,
            'is_active' => true,
        ]);

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('aria-label="Buka menu navigasi"', false);
        $response->assertSee('id="sidebar-mobile"', false);
        $response->assertSee('aria-label="Tutup menu"', false);
        $response->assertSee('lg:hidden', false);

        // Menu harus dirender di sidebar desktop dan drawer mobile.
        $this->assertSame(2, substr_count($response->getContent(), 'Dasbor Uji'));
    }
}
