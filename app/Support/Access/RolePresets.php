<?php

declare(strict_types=1);

namespace App\Support\Access;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Peran bawaan SISKEDO beserta izin awal.
 *
 * Sync hanya membuat peran yang belum ada dan mengisi izinnya saat pembuatan,
 * sehingga penyesuaian yang dilakukan admin lewat UI tidak tertimpa.
 */
final class RolePresets
{
    public const ROLES = [
        'Operator Sekolah' => [
            'siswa.view', 'siswa.create', 'siswa.edit', 'siswa.delete', 'siswa.uploadFoto', 'siswa.view.niik',
            'bantuan.view', 'bantuan.verify',
            'dokumen.view', 'dokumen.verify', 'dokumen.upload', 'dokumen.download', 'dokumen.delete',
            'kesehatan.manage', 'tahun_ajaran.manage', 'rombel.manage',
            'nonaktif.view', 'nonaktif.manage', 'nonaktif.batalkan',
            'mutasi_masuk.view', 'mutasi_masuk.manage',
            'rapor.view', 'rapor.import', 'rapor.manage',
            'referensi.manage', 'agama.manage', 'pendidikan.manage', 'pekerjaan.manage',
            'penghasilan.manage', 'kebutuhan_khusus.manage', 'tempat_tinggal.manage',
            'moda_transportasi.manage', 'alasan_layak_pip.manage', 'program_bantuan.manage',
            'importer.run', 'exporter.run', 'audit.view',
        ],
        'Kepala Sekolah' => [
            'siswa.view', 'siswa.view.niik', 'bantuan.view', 'dokumen.view', 'dokumen.download',
            'nonaktif.view', 'mutasi_masuk.view', 'rapor.view', 'tahun_ajaran.manage',
            'audit.view', 'exporter.run',
        ],
        'Guru/Wali Kelas' => [
            'siswa.view', 'dokumen.view', 'dokumen.download', 'kesehatan.manage',
            'nonaktif.view', 'mutasi_masuk.view', 'rapor.view', 'rapor.import', 'exporter.run',
        ],
        'Viewer' => [
            'siswa.view', 'bantuan.view', 'dokumen.view', 'dokumen.download',
            'nonaktif.view', 'mutasi_masuk.view', 'rapor.view', 'audit.view', 'exporter.run',
        ],
    ];

    /**
     * Pastikan peran bawaan ada. Mengembalikan daftar peran yang baru dibuat.
     *
     * @return list<string>
     */
    public static function ensure(): array
    {
        $created = [];

        foreach (self::ROLES as $name => $permissions) {
            $role = Role::query()->where('name', $name)->where('guard_name', 'web')->first();
            if ($role) {
                continue;
            }

            $role = Role::create(['name' => $name, 'guard_name' => 'web']);
            $available = Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('name', $permissions)
                ->pluck('name')
                ->all();

            if ($available !== []) {
                $role->syncPermissions($available);
            }

            $created[] = $name;
        }

        if (class_exists(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }

        return $created;
    }
}
