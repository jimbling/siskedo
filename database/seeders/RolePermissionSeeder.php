<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /** Daftar permission inti SISKEDO. */
    private const PERMISSIONS = [
        'siswa.view',
        'siswa.create',
        'siswa.edit',
        'siswa.delete',
        'bantuan.view',
        'bantuan.verify',
        'referensi.manage',
        'custom-field.manage',
        'importer.run',
        'exporter.run',
        'settings.manage',
        'update.run',
        'backup.manage',
        'audit.view',
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'web');
        }

        $superAdmin = Role::findOrCreate('Super Admin', 'web');
        $superAdmin->syncPermissions(self::PERMISSIONS);
    }
}
