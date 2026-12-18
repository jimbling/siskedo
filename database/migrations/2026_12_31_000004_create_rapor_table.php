<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rapor', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();

            $table->unsignedTinyInteger('tingkat'); // 1-6
            $table->enum('semester', ['Ganjil', 'Genap']);
            $table->string('fase', 10)->nullable(); // A, B, C

            // Kokurikuler & catatan
            $table->string('kokurikuler_nama')->nullable();
            $table->text('kokurikuler_deskripsi')->nullable();
            $table->text('catatan_wali_kelas')->nullable();

            // Ketidakhadiran
            $table->unsignedSmallInteger('sakit')->default(0);
            $table->unsignedSmallInteger('izin')->default(0);
            $table->unsignedSmallInteger('alpa')->default(0);

            // Pengesahan
            $table->date('tanggal_rapor')->nullable();
            $table->string('wali_kelas_nama')->nullable();
            $table->string('wali_kelas_nip', 30)->nullable();
            $table->string('kepala_sekolah_nama')->nullable();
            $table->string('kepala_sekolah_nip', 30)->nullable();

            // Asal data: manual | excel | pdf
            $table->string('sumber', 20)->default('manual');
            $table->timestamp('diimpor_pada')->nullable();

            $table->timestamps();

            // Satu siswa hanya punya satu rapor per tahun ajaran + semester
            $table->unique(['siswa_id', 'tahun_ajaran_id', 'semester']);
            $table->index(['tahun_ajaran_id', 'semester', 'kelas_id']);
            $table->index(['kelas_id', 'tingkat']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rapor');
    }
};
