<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rapor_nilai', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rapor_id')->constrained('rapor')->cascadeOnDelete();
            $table->foreignId('mata_pelajaran_id')->constrained('mata_pelajaran')->restrictOnDelete();

            $table->decimal('nilai', 5, 2)->nullable();
            $table->text('capaian_kompetensi')->nullable();
            $table->text('kekuatan')->nullable();
            $table->text('perlu_peningkatan')->nullable();

            $table->timestamps();

            $table->unique(['rapor_id', 'mata_pelajaran_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rapor_nilai');
    }
};
