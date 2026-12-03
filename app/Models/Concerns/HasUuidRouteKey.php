<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Standar SISKEDO: route key berbasis UUID untuk entitas sensitif.
 *
 * Pemakaian pada model:
 *   use HasUuidRouteKey;
 *
 * Prasyarat di tabel: kolom `uuid` (unique, indexed) + backfill data lama
 * lewat migrasi. Trait ini men-generate UUID otomatis saat `creating` dan
 * memakai `uuid` sebagai route key (mencegah enumerasi ID integer di URL).
 *
 * Catatan keamanan: UUID HANYA mencegah tebak-tebakan ID. Otorisasi tetap
 * wajib lewat Policy/RBAC.
 */
trait HasUuidRouteKey
{
    public static function bootHasUuidRouteKey(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
