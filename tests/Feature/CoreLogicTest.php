<?php

namespace Tests\Feature;

use App\Models\Agama;
use App\Models\Pendidikan;
use App\Models\Siswa;
use App\Services\Import\ReferenceResolver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreLogicTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolves_agama_by_label(): void
    {
        Agama::create(['kode' => '01', 'label' => 'Islam', 'alias' => 'Islam, Agama Islam', 'sort' => 1, 'is_active' => true]);

        $resolver = new ReferenceResolver();
        $result = $resolver->resolve('agama', 'Islam');

        $this->assertTrue($result['found']);
        $this->assertSame('label/alias', $result['reason']);
        $this->assertIsInt($result['id']);
    }

    public function test_resolves_agama_by_alias_case_insensitive(): void
    {
        Agama::create(['kode' => '03', 'label' => 'Kristen Katolik', 'alias' => 'Katolik, Agama Katolik', 'sort' => 3, 'is_active' => true]);

        $resolver = new ReferenceResolver();
        $result = $resolver->resolve('agama', 'katolik');

        $this->assertTrue($result['found']);
        $this->assertSame('label/alias', $result['reason']);
    }

    public function test_resolves_agama_by_kode_field(): void
    {
        Agama::create(['kode' => '02', 'label' => 'Kristen Protestan', 'alias' => 'Protestan', 'sort' => 2, 'is_active' => true]);

        $resolver = new ReferenceResolver();
        $result = $resolver->resolve('agama', '02');

        $this->assertTrue($result['found']);
    }

    public function test_returns_not_found_for_unknown_value(): void
    {
        Agama::create(['kode' => '01', 'label' => 'Islam', 'alias' => 'Islam', 'sort' => 1, 'is_active' => true]);

        $resolver = new ReferenceResolver();
        $result = $resolver->resolve('agama', 'Sikap Kebenaran');

        $this->assertFalse($result['found']);
        $this->assertSame('tidak ditemukan di referensi', $result['reason']);
        $this->assertNull($result['id']);
    }

    public function test_returns_not_found_for_empty_value(): void
    {
        $resolver = new ReferenceResolver();
        $result = $resolver->resolve('agama', '   ');

        $this->assertFalse($result['found']);
        $this->assertSame('nilai kosong', $result['reason']);
    }

    public function test_has_category_and_ids(): void
    {
        Pendidikan::create(['kode' => '01', 'label' => 'Tidak Sekolah', 'alias' => 'Belum Sekolah', 'sort' => 1, 'is_active' => true]);
        Pendidikan::create(['kode' => '05', 'label' => 'SMA Sederajat', 'alias' => 'SMA / sederajat', 'sort' => 2, 'is_active' => true]);

        $resolver = new ReferenceResolver();

        $this->assertTrue($resolver->hasCategory('pendidikan'));
        $this->assertFalse($resolver->hasCategory('tidak-ada'));

        $ids = $resolver->ids('pendidikan');
        $this->assertCount(2, $ids);
        $this->assertArrayHasKey('id', $ids[0]);
        $this->assertArrayHasKey('key', $ids[0]);
    }

    public function test_siswa_generates_uuid_and_uses_uuid_route_key(): void
    {
        $siswa = Siswa::create([
            'nama_lengkap' => 'Siswa Uji',
            'jenis_kelamin' => 'L',
            'status' => 'aktif',
        ]);

        $this->assertNotEmpty($siswa->uuid);
        $this->assertMatchesRegularExpression('/^[0-9a-f\-]{36}$/i', $siswa->uuid);
        $this->assertSame('uuid', $siswa->getRouteKeyName());
        $this->assertSame($siswa->id, $siswa->getKey());
        $this->assertNotSame((string) $siswa->id, $siswa->uuid);
    }
}