<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // Menu Akademik -> Analisa Hasil Belajar
        if (Schema::hasTable('menus')) {
            $akademik = DB::table('menus')->where('key', 'akademik')->first();
            if ($akademik && ! DB::table('menus')->where('key', 'akademik.rapor')->exists()) {
                DB::table('menus')->insert([
                    'key' => 'akademik.rapor',
                    'label' => 'Analisa Hasil Belajar',
                    'icon' => 'chart-bar',
                    'route' => 'akademik.rapor',
                    'permission' => 'rapor.view',
                    'sort' => 35,
                    'is_active' => true,
                    'parent_id' => $akademik->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Permission rapor: hanya Super Admin yang diberi akses awal
        if (Schema::hasTable('permissions')) {
            $permissions = ['rapor.view', 'rapor.import', 'rapor.manage'];
            foreach ($permissions as $name) {
                DB::table('permissions')->insertOrIgnore([
                    'name' => $name,
                    'guard_name' => 'web',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $roleId = DB::table('roles')->where('name', 'Super Admin')->where('guard_name', 'web')->value('id');
            if ($roleId) {
                $permissionIds = DB::table('permissions')->whereIn('name', $permissions)->pluck('id');
                foreach ($permissionIds as $permissionId) {
                    DB::table('role_has_permissions')->insertOrIgnore([
                        'permission_id' => $permissionId,
                        'role_id' => $roleId,
                    ]);
                }
            }
        }

        if (class_exists(\Spatie\Permission\PermissionRegistrar::class)) {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('menus')) {
            DB::table('menus')->where('key', 'akademik.rapor')->delete();
        }

        if (Schema::hasTable('permissions')) {
            $ids = DB::table('permissions')->whereIn('name', ['rapor.view', 'rapor.import', 'rapor.manage'])->pluck('id');
            if ($ids->isNotEmpty()) {
                DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
                DB::table('permissions')->whereIn('id', $ids)->delete();
            }
        }

        if (class_exists(\Spatie\Permission\PermissionRegistrar::class)) {
            app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
};
