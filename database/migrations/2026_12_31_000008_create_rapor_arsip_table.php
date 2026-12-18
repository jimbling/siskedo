<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rapor_arsip', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->cascadeOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->enum('semester', ['Ganjil', 'Genap']);

            $table->string('nama_file_asli');
            $table->string('path');
            $table->unsignedBigInteger('ukuran_bytes')->default(0);
            $table->unsignedTinyInteger('jumlah_siswa')->default(0);
            $table->string('sumber', 20)->default('pdf');
            $table->foreignId('diunggah_oleh')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['tahun_ajaran_id', 'semester', 'kelas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rapor_arsip');
    }
};
