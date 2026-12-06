<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        // Ensure no duplicate siswa_id rows exist (keep latest per siswa)
        DB::statement("DELETE FROM buku_induk_cetak WHERE id NOT IN (SELECT MAX(id) FROM buku_induk_cetak GROUP BY siswa_id)");

        Schema::table('buku_induk_cetak', function (Blueprint $table) {
            // Drop composite unique index (SQLite auto-generated name)
            try {
                $table->dropUnique(['siswa_id', 'tanggal_cetak']);
            } catch (\Exception $e) {
                // Index may have different name; try by dropping all unique on table
            }
            // Add unique on siswa_id only (one tanggal per student)
            $table->unique('siswa_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('buku_induk_cetak', function (Blueprint $table) {
            try {
                $table->dropUnique('siswa_id');
            } catch (\Exception $e) {}
            // Re-add composite unique for backward compat
            $table->unique(['siswa_id', 'tanggal_cetak']);
        });
    }
};