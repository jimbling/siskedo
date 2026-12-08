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
        if (! Schema::hasTable('siswa_program_bantuan')) {
            return;
        }

        Schema::table('siswa_program_bantuan', function (Blueprint $table) {
            if (! Schema::hasColumn('siswa_program_bantuan', 'nama_ayah')) {
                $table->string('nama_ayah')->nullable()->after('nama_rekening');
            }
            if (! Schema::hasColumn('siswa_program_bantuan', 'nama_ibu')) {
                $table->string('nama_ibu')->nullable()->after('nama_ayah');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('siswa_program_bantuan')) {
            return;
        }

        Schema::table('siswa_program_bantuan', function (Blueprint $table) {
            if (Schema::hasColumn('siswa_program_bantuan', 'nama_ibu')) {
                $table->dropColumn('nama_ibu');
            }
            if (Schema::hasColumn('siswa_program_bantuan', 'nama_ayah')) {
                $table->dropColumn('nama_ayah');
            }
        });
    }
};