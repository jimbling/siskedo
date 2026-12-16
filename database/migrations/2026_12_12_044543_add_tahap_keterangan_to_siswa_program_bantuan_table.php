<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Pada instalasi baru, migrasi ini berjalan sebelum tabel dibuat (lihat
        // create_siswa_program_bantuan_table). Kolom ditambahkan ulang oleh
        // migrasi ensure_tahap_keterangan setelah tabel tersedia.
        if (! Schema::hasTable('siswa_program_bantuan') || Schema::hasColumn('siswa_program_bantuan', 'tahap_keterangan')) {
            return;
        }

        Schema::table('siswa_program_bantuan', function (Blueprint $table) {
            $table->string('tahap_keterangan')->nullable()->after('tahap');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('siswa_program_bantuan') || ! Schema::hasColumn('siswa_program_bantuan', 'tahap_keterangan')) {
            return;
        }

        Schema::table('siswa_program_bantuan', function (Blueprint $table) {
            $table->dropColumn('tahap_keterangan');
        });
    }
};
