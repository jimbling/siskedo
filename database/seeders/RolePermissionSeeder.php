<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\Access\RolePresets;
use App\Support\Modules\ModuleRegistry;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = app(ModuleRegistry::class)->permissions();

        foreach ($permissions as $name) {
            \Spatie\Permission\Models\Permission::findOrCreate($name, 'web');
        }

        $superAdmin = Role::findOrCreate('Super Admin', 'web');
        $superAdmin->syncPermissions($permissions);

        RolePresets::ensure();
    }
}
