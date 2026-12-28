<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('foto_siswa', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            // masuk = foto saat masuk / kelas 1, lulus = foto saat lulus / kelas 6
            $table->string('jenis', 20);
            $table->foreignId('tahun_ajaran_id')->nullable()->constrained('tahun_ajaran')->nullOnDelete();
            $table->string('path');
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('ukuran')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // Satu foto per jenis per siswa (2 slot tetap).
            $table->unique(['siswa_id', 'jenis']);
            $table->index('jenis');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foto_siswa');
    }
};
