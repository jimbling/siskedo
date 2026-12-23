<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('menus')) {
            return;
        }

        DB::table('menus')->where('key', 'pengaturan.pembaruan')->update([
            'label' => 'Cek Update',
            'icon' => 'arrows-path',
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('menus')) {
            return;
        }

        DB::table('menus')->where('key', 'pengaturan.pembaruan')->update([
            'label' => 'Pembaruan Aplikasi',
            'icon' => 'download',
        ]);
    }
};
