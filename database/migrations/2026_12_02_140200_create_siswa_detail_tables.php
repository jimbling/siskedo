<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel relasi/histori siswa: orang tua/wali, pengukuran periodik,
     * prestasi, beasiswa, kartu kesejahteraan, dan rekening bank.
     *
     * Semua tabel berelasi ke `siswa` dengan cascade delete agar bersih
     * saat siswa dihapus permanen (soft delete tetap aman).
     */
    public function up(): void
    {
        // Ayah / Ibu / Wali dalam satu tabel dengan kolom `hubungan`.
        Schema::create('orang_tua_wali', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->enum('hubungan', ['ayah', 'ibu', 'wali'])->index();
            $table->string('nama')->nullable();
            $table->text('nik')->nullable(); // terenkripsi
            $table->string('nik_hash', 64)->nullable()->index();
            $table->unsignedSmallInteger('tahun_lahir')->nullable();
            $table->foreignId('pendidikan_id')->nullable()->constrained('pendidikan')->nullOnDelete();
            $table->foreignId('pekerjaan_id')->nullable()->constrained('pekerjaan')->nullOnDelete();
            $table->foreignId('penghasilan_id')->nullable()->constrained('penghasilan_rangkaian')->nullOnDelete();
            $table->boolean('masih_hidup')->default(true);
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['siswa_id', 'hubungan']);
        });

        // Pengukuran fisik berulang per periode.
        Schema::create('pengukuran_periodik', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->date('tanggal_periode')->index();
            $table->decimal('tinggi_badan', 5, 2)->nullable();
            $table->decimal('berat_badan', 5, 2)->nullable();
            $table->decimal('lingkar_kepala', 5, 2)->nullable();
            $table->string('catatan')->nullable();
            $table->timestamps();
        });

        // Prestasi siswa (banyak baris).
        Schema::create('prestasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->string('jenis'); // sains / seni / olahraga / lain
            $table->string('tingkat'); // sekolah / kecamatan / kabupaten / provinsi / nasional / internasional
            $table->string('nama_prestasi');
            $table->unsignedSmallInteger('tahun')->nullable();
            $table->string('penyelenggara')->nullable();
            $table->string('peringkat')->nullable();
            $table->timestamps();
        });

        // Beasiswa (banyak baris).
        Schema::create('beasiswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->string('jenis');
            $table->text('keterangan')->nullable();
            $table->unsignedSmallInteger('tahun_mulai')->nullable();
            $table->unsignedSmallInteger('tahun_selesai')->nullable();
            $table->timestamps();
        });

        // Kartu kesejahteraan: PKH / PIP / KPS / KKS / Kesehatan.
        Schema::create('kesejahteraan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->string('jenis');
            $table->string('nomor_kartu')->nullable();
            $table->string('nama_di_kartu')->nullable();
            $table->timestamps();
        });

        // Rekening bank: no_rekening terenkripsi, last4 untuk masking UI.
        Schema::create('rekening_bank', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->string('bank_name');
            $table->text('no_rekening')->nullable(); // terenkripsi
            $table->string('no_rekening_last4', 4)->nullable();
            $table->string('atas_nama');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekening_bank');
        Schema::dropIfExists('kesejahteraan');
        Schema::dropIfExists('beasiswa');
        Schema::dropIfExists('prestasi');
        Schema::dropIfExists('pengukuran_periodik');
        Schema::dropIfExists('orang_tua_wali');
    }
};