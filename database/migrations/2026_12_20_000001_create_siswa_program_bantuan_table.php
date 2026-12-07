<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel hubungan siswa <-> program_bantuan (penerimaan bantuan per tahun).
     *
     * Setiap siswa dapat menerima banyak jenis bantuan per tahun.
     * Identitas siswa tetap di tabel `siswa`; di sini hanya menyimpan
     * field khusus bantuan + `nisn` sebagai salinan untuk cetak/export cepat.
     */
    public function up(): void
    {
        Schema::create('siswa_program_bantuan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('program_bantuan_id')->constrained('program_bantuan')->cascadeOnDelete();
            $table->string('tahun_terima', 9)->index();          // misal: '2026'
            $table->decimal('besaran_dana', 15, 2)->default(0);  // nominal dari SIPINTAR
            $table->enum('status', ['aktif', 'verifikasi', 'cair', 'tolak'])->default('aktif');
            $table->string('nisn', 10)->nullable();              // salinan nisn untuk cetak/export
            $table->string('tahap')->nullable();                 // 'Tahap 1', 'Tahap 2', 'Lulus', dll
            $table->boolean('layak_pip')->default(false);

            // Data rekening & pencairan
            $table->string('no_rekening')->nullable();
            $table->string('nama_rekening')->nullable();
            $table->string('status_cair')->nullable();           // status dari SIPINTAR (Cair/Belum)
            $table->string('no_kip')->nullable();
            $table->string('no_kks')->nullable();
            $table->string('no_kps')->nullable();
            $table->string('virtual_acc')->nullable();
            $table->string('nama_kartu')->nullable();

            // Surat keterangan
            $table->string('nomor_sk')->nullable();
            $table->date('tanggal_sk')->nullable();
            $table->string('file_surat_keterangan')->nullable(); // path file PDF surat

            // Keterangan tambahan
            $table->string('semester_id')->nullable();
            $table->text('keterangan_pencairan')->nullable();
            $table->text('confirmation_text')->nullable();
            $table->string('nama_pengusul')->nullable();

            $table->timestamps();

            // Unik: satu siswa bisa menerima beberapa jenis bantuan di tahun yang sama,
            // tetapi tidak boleh duplikat untuk jenis + tahun yang sama.
            $table->unique(['siswa_id', 'program_bantuan_id', 'tahun_terima'], 'siswa_bantuan_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('siswa_program_bantuan');
    }
};