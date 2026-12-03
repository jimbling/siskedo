<?php

namespace Tests\Feature;

use App\Livewire\BukuInduk\BukuIndukIndex;
use App\Livewire\BukuInduk\BukuIndukShow;
use App\Models\Siswa;
use Livewire\Livewire;
use Tests\TestCase;

class BukuIndukTest extends TestCase
{
    public function test_index_component_renders(): void
    {
        Livewire::test(BukuIndukIndex::class)->assertOk();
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