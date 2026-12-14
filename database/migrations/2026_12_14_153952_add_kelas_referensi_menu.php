<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $referensi = DB::table('menus')->where('key', 'referensi')->first();
        if (! $referensi) {
            return;
        }

        $exists = DB::table('menus')->where('key', 'referensi.kelas')->exists();
        if ($exists) {
            return;
        }

        DB::table('menus')->insert([
            'key' => 'referensi.kelas',
            'label' => 'Kelas',
            'icon' => 'graduation-cap',
            'route' => 'referensi.kelas',
            'permission' => 'referensi.manage',
            'sort' => 10,
            'is_active' => true,
            'parent_id' => $referensi->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('menus')->where('key', 'referensi.kelas')->delete();
    }
};
