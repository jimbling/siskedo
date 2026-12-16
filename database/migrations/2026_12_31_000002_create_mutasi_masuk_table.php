<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_masuk', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            // Identitas calon peserta didik (diinput manual, terpisah dari tabel siswa)
            $table->string('nisn', 10)->unique();
            $table->string('nama_lengkap');
            $table->string('jenis_kelamin', 1);
            $table->string('tempat_lahir');
            $table->date('tanggal_lahir');
            $table->string('nama_ayah');
            $table->string('nama_ibu');

            // Sekolah asal
            $table->string('sekolah_asal');
            $table->string('npsn_sekolah_asal', 20);
            $table->text('alamat_sekolah_asal');

            // Surat rekomendasi
            $table->string('nomor_surat')->unique();
            $table->date('tanggal_surat');
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajaran')->restrictOnDelete();
            $table->text('keterangan')->nullable();

            // Status alur: menunggu | cocok | dibatalkan
            $table->string('status', 20)->default('menunggu')->index();

            // Hasil rekonsiliasi dengan data induk (NISN)
            $table->foreignId('siswa_id')->nullable()->unique()->constrained('siswa')->nullOnDelete();
            $table->timestamp('dicocokkan_at')->nullable();
            $table->foreignId('dicocokkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->json('snapshot_siswa')->nullable();

            // Surat pindah hasil cetak Dapodik (diunggah menyusul, arsip privat)
            $table->string('surat_pindah_path')->nullable();
            $table->string('surat_pindah_mime', 100)->nullable();
            $table->unsignedBigInteger('surat_pindah_ukuran')->nullable();

            // Pembatalan (tidak menghapus data)
            $table->timestamp('dibatalkan_at')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('alasan_pembatalan')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'tahun_ajaran_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_masuk');
    }
};
