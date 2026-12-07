<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('siswa_program_bantuan', function (Blueprint $table) {
            $table->boolean('sudah_dicetak')->default(false)->after('tahap');
        });
    }

    public function down(): void
    {
        Schema::table('siswa_program_bantuan', function (Blueprint $table) {
            $table->dropColumn('sudah_dicetak');
        });
    }
};
