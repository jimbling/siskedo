<?php

use App\Services\Import\ReferenceResolver;
use App\Models\Agama;
use App\Models\Pendidikan;
use App\Models\Siswa;
use App\Models\Concerns\HasUuidRouteKey;
use Tests\TestCase;

uses(RefreshDatabase::class);

// ──────────────────────────────────────────────────────────
// ReferenceResolver: impor referensi Dapodik (kode/label/alias)
// ──────────────────────────────────────────────────────────
it('resolves agama by exact kode', function () {
    Agama::create(['kode' => '01', 'label' => 'Islam', 'alias' => 'Islam, Agama Islam', 'sort' => 1, 'is_active' => true]);

    $resolver = new ReferenceResolver();
    $result = $resolver->resolve('agama', '01');

    expect($result['found'])->toBeTrue();
    expect($result['id'])->toBeInt();
    expect($result['reason'])->toBe('kode persis');
});

it('resolves agama by label', function () {
    Agama::create(['kode' => '02', 'label' => 'Kristen Protestan', 'alias' => 'Protestan', 'sort' => 2, 'is_active' => true]);

    $resolver = new ReferenceResolver();
    $result = $resolver->resolve('agama', 'Kristen Protestan');

    expect($result['found'])->toBeTrue();
    expect($result['reason'])->toBe('label/alias');
});

it('resolves agama by alias', function () {
    Agama::create(['kode' => '03', 'label' => 'Kristen Katolik', 'alias' => 'Katolik, Agama Katolik', 'sort' => 3, 'is_active' => true]);

    $resolver = new ReferenceResolver();
    $result = $resolver->resolve('agama', 'Katolik');

    expect($result['found'])->toBeTrue();
});

it('returns not-found for unknown value', function () {
    $resolver = new ReferenceResolver();
    $result = $resolver->resolve('agama', 'Sikap Kebenaran');

    expect($result['found'])->toBeFalse();
    expect($result['reason'])->toBe('tidak ditemukan di referensi');
});

it('returns not-found for empty value', function () {
    $resolver = new ReferenceResolver();
    $result = $resolver->resolve('agama', '');

    expect($result['found'])->toBeFalse();
    expect($result['reason'])->toBe('nilai kosong');
});

it('knows which categories are loaded', function () {
    $resolver = new ReferenceResolver();

    expect($resolver->hasCategory('agama'))->toBeTrue();
    expect($resolver->hasCategory('tidak-ada-kategori'))->toBeFalse();
});

it('returns id list for dry-run preview', function () {
    Pendidikan::create(['kode' => '01', 'label' => 'Tidak Sekolah', 'alias' => 'Belum Sekolah', 'sort' => 1, 'is_active' => true]);
    Pendidikan::create(['kode' => '05', 'label' => 'SMA Sederajat', 'alias' => 'SMA / sederajat', 'sort' => 2, 'is_active' => true]);

    $resolver = new ReferenceResolver();
    $ids = $resolver->ids('pendidikan');

    expect($ids)->toHaveCount(2);
    expect($ids[0]['id'])->toBeInt();
    expect($ids[0]['key'])->toBeString();
});

// ──────────────────────────────────────────────────────────
// HasUuidRouteKey: anti-enumerasi route key untuk model sensitif
// ──────────────────────────────────────────────────────────
it('generates uuid on creating and uses uuid as route key', function () {
    $siswa = Siswa::create([
        'nipd' => '1234567890',
        'nama_lengkap' => 'Test Siswa',
        'jenis_kelamin' => 'L',
        'tanggal_lahir' => '2015-03-10',
    ]);

    expect($siswa->uuid)->toBeString()->not->toBeEmpty();
    expect($siswa->getRouteKeyName())->toBe('uuid');
    expect($siswa->getKey())->toBe($siswa->id); // id internal tetap integer
});
