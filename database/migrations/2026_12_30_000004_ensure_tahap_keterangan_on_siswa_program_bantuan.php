<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pastikan kolom tahap_keterangan tersedia pada instalasi baru maupun lama.
     */
    public function up(): void
    {
        if (! Schema::hasTable('siswa_program_bantuan')) {
            return;
        }

        if (! Schema::hasColumn('siswa_program_bantuan', 'tahap_keterangan')) {
            Schema::table('siswa_program_bantuan', function (Blueprint $table) {
                $table->string('tahap_keterangan')->nullable()->after('tahap');
            });
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus kolom agar aman untuk data yang sudah ada.
    }
};
