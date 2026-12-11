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
        Schema::table('siswa_program_bantuan', function (Blueprint $table) {
            $table->string('tahap_keterangan')->nullable()->after('tahap');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('siswa_program_bantuan', function (Blueprint $table) {
            $table->dropColumn('tahap_keterangan');
        });
    }
};
