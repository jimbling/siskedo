<?php

declare(strict_types=1);

use App\Support\Access\RolePresets;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        if (Schema::hasTable('permissions')) {
            foreach (['users.manage', 'audit.view', 'exporter.run'] as $name) {
                DB::table('permissions')->insertOrIgnore([
                    'name' => $name,
                    'guard_name' => 'web',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (Schema::hasTable('menus')) {
            $parent = DB::table('menus')->where('key', 'pengaturan')->first();
            if ($parent) {
                $menus = [
                    [
                        'key' => 'pengaturan.pengguna',
                        'label' => 'Pengguna & Peran',
                        'icon' => 'users',
                        'route' => 'settings.users',
                        'permission' => 'users.manage',
                        'sort' => 22,
                    ],
                    [
                        'key' => 'pengaturan.audit',
                        'label' => 'Jejak Audit',
                        'icon' => 'list',
                        'route' => 'settings.audit',
                        'permission' => 'audit.view',
                        'sort' => 25,
                    ],
                ];

                foreach ($menus as $menu) {
                    if (! DB::table('menus')->where('key', $menu['key'])->exists()) {
                        DB::table('menus')->insert($menu + [
                            'is_active' => true,
                            'parent_id' => $parent->id,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            }
        }

        // Existing installations already have permissions seeded; create default roles.
        if (Schema::hasTable('roles') && Schema::hasTable('permissions') && DB::table('permissions')->count() > 0) {
            RolePresets::ensure();
        }

        if (class_exists(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
        if (class_exists(\App\Models\Menu::class)) {
            \App\Models\Menu::bumpCacheVersion();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('menus')) {
            DB::table('menus')->whereIn('key', ['pengaturan.pengguna', 'pengaturan.audit'])->delete();
        }

        if (Schema::hasTable('roles')) {
            $roleIds = DB::table('roles')->whereIn('name', array_keys(RolePresets::ROLES))->pluck('id');
            if ($roleIds->isNotEmpty()) {
                DB::table('role_has_permissions')->whereIn('role_id', $roleIds)->delete();
                DB::table('model_has_roles')->whereIn('role_id', $roleIds)->delete();
                DB::table('roles')->whereIn('id', $roleIds)->delete();
            }
        }

        if (class_exists(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }
};
