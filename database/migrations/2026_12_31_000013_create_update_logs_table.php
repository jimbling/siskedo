<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('update_logs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('from_version', 50)->nullable();
            $table->string('to_version', 50)->nullable();
            $table->string('status', 20)->default('running');
            $table->string('package_filename')->nullable();
            $table->string('package_sha256', 64)->nullable();
            $table->string('commit', 64)->nullable();
            $table->json('manifest')->nullable();
            $table->json('snapshot')->nullable();
            $table->json('steps')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        $now = now();

        if (Schema::hasTable('menus')) {
            $parent = DB::table('menus')->where('key', 'pengaturan')->first();
            if ($parent && ! DB::table('menus')->where('key', 'pengaturan.pembaruan')->exists()) {
                DB::table('menus')->insert([
                    'key' => 'pengaturan.pembaruan',
                    'label' => 'Pembaruan Aplikasi',
                    'icon' => 'download',
                    'route' => 'settings.update',
                    'permission' => 'update.run',
                    'sort' => 35,
                    'is_active' => true,
                    'parent_id' => $parent->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (Schema::hasTable('permissions')) {
            DB::table('permissions')->insertOrIgnore([
                'name' => 'update.run',
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $roleId = DB::table('roles')->where('name', 'Super Admin')->where('guard_name', 'web')->value('id');
            $permId = DB::table('permissions')->where('name', 'update.run')->where('guard_name', 'web')->value('id');
            if ($roleId && $permId) {
                DB::table('role_has_permissions')->insertOrIgnore([
                    'permission_id' => $permId,
                    'role_id' => $roleId,
                ]);
            }
        }

        if (class_exists(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('update_logs');

        if (Schema::hasTable('menus')) {
            DB::table('menus')->where('key', 'pengaturan.pembaruan')->delete();
        }
    }
};
