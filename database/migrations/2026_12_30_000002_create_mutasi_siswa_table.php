<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_siswa', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->string('tipe', 20)->index(); // lulus | pindah | keluar | masuk

            $table->foreignId('alasan_id')->nullable()->constrained('alasan_mutasi')->nullOnDelete();
            $table->date('tanggal_kejadian')->nullable()->index();
            $table->foreignId('tahun_ajaran_id')->nullable()->constrained('tahun_ajaran')->nullOnDelete();
            $table->foreignId('kelas_asal_id')->nullable()->constrained('kelas')->nullOnDelete();

            // Mutasi keluar / masuk
            $table->string('sekolah_tujuan')->nullable();
            $table->string('sekolah_asal')->nullable();
            $table->string('no_surat')->nullable();
            $table->date('tanggal_surat')->nullable();

            // Data kelulusan (alumni)
            $table->string('tahun_lulus', 9)->nullable();
            $table->string('no_ijazah')->nullable();
            $table->date('tanggal_ijazah')->nullable();
            $table->string('no_skhun')->nullable();

            $table->text('keterangan')->nullable();

            // Status event (tidak pernah dihapus, hanya dibatalkan)
            $table->string('status', 20)->default('aktif')->index();
            $table->timestamp('dibatalkan_at')->nullable();
            $table->foreignId('dibatalkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('alasan_pembatalan')->nullable();

            // Snapshot untuk rollback aman
            $table->uuid('batch_uuid')->nullable()->index();
            $table->json('snapshot_sebelum')->nullable();
            $table->json('snapshot_sesudah')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['siswa_id', 'status']);
            $table->index(['tipe', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_siswa');
    }
};
