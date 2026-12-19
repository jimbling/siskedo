<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('menus')) {
            return;
        }

        DB::table('menus')
            ->where('key', 'akademik.rapor')
            ->update(['label' => 'Rapor PD', 'updated_at' => now()]);

        Cache::forever('siskedo.menus.version', ((int) Cache::get('siskedo.menus.version', 1)) + 1);
    }

    public function down(): void
    {
        if (! Schema::hasTable('menus')) {
            return;
        }

        DB::table('menus')
            ->where('key', 'akademik.rapor')
            ->update(['label' => 'Analisa Hasil Belajar', 'updated_at' => now()]);

        Cache::forever('siskedo.menus.version', ((int) Cache::get('siskedo.menus.version', 1)) + 1);
    }
};
