<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pengukuran_periodik', function (Blueprint $table) {
            $table->string('semester', 10)->nullable()->after('tanggal_periode');
            $table->string('tahun_ajaran', 20)->nullable()->after('semester');
            $table->foreignId('created_by')->nullable()->after('catatan')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pengukuran_periodik', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropColumn(['semester', 'tahun_ajaran', 'created_by']);
        });
    }
};
