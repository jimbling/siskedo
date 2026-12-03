<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel inti siswa (Buku Induk) + pivot kebutuhan khusus.
     *
     * Catatan privasi (UU PDP):
     * - `nik` & `no_kk` disimpan terenkripsi (cast `encrypted`), plus kolom hash
     *   agar pencarian/validasi duplikat tetap bisa dilakukan.
     * - Nomor rekening ada di tabel terpisah `rekening_bank` dan di-mask di UI.
     */
    public function up(): void
    {
        Schema::create('siswa', function (Blueprint $table) {
            $table->id();

            // Identitas akademik
            $table->string('nipd', 20)->nullable()->index();
            $table->string('nisn', 10)->nullable()->unique();
            $table->string('nis', 20)->nullable()->index();

            // Identitas pribadi
            $table->string('nama_lengkap');
            $table->string('nama_panggilan', 100)->nullable();
            $table->enum('jenis_kelamin', ['L', 'P'])->index();
            $table->string('tempat_lahir')->nullable();
            $table->date('tanggal_lahir')->nullable()->index();

            // Data sensitif: terenkripsi + hash untuk pencarian/duplikat
            $table->text('nik')->nullable();
            $table->string('nik_hash', 64)->nullable()->index();
            $table->text('no_kk')->nullable();
            $table->string('no_kk_hash', 64)->nullable()->index();

            $table->foreignId('agama_id')->nullable()->constrained('agama')->nullOnDelete();
            $table->string('kewarganegaraan', 3)->default('WNI');
            $table->string('nama_negara')->nullable();

            // Alamat
            $table->text('alamat_jalan')->nullable();
            $table->string('rt', 5)->nullable();
            $table->string('rw', 5)->nullable();
            $table->string('nama_dusun')->nullable();
            $table->string('kelurahan')->nullable();
            $table->string('kecamatan')->nullable();
            $table->string('kode_pos', 5)->nullable();
            $table->decimal('lintang', 10, 7)->nullable();
            $table->decimal('bujur', 10, 7)->nullable();
            $table->foreignId('tempat_tinggal_id')->nullable()->constrained('tempat_tinggal')->nullOnDelete();
            $table->foreignId('moda_transportasi_id')->nullable()->constrained('moda_transportasi')->nullOnDelete();

            // Kontak
            $table->string('telepon_rumah', 20)->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->string('email')->nullable();

            // Data rincian
            $table->decimal('jarak_rumah_ke_sekolah', 6, 2)->nullable();
            $table->unsignedSmallInteger('waktu_tempuh_jam')->nullable();
            $table->unsignedSmallInteger('waktu_tempuh_menit')->nullable();
            $table->unsignedSmallInteger('jumlah_saudara_kandung')->nullable();
            $table->unsignedSmallInteger('anak_ke_berapa')->nullable();

            // Kesejahteraan (relevan untuk modul bantuan)
            $table->boolean('penerima_kip')->default(false);
            $table->string('nomor_kip')->nullable();
            $table->string('nama_di_kip')->nullable();
            $table->boolean('penerima_kps')->default(false);
            $table->string('no_kps')->nullable();
            $table->string('nomor_kks')->nullable();
            $table->boolean('layak_pip')->default(false);
            $table->foreignId('alasan_layak_pip_id')->nullable()->constrained('alasan_layak_pip')->nullOnDelete();
            $table->string('alasan_menolak_pip')->nullable();

            // Registrasi
            $table->string('jenis_pendaftaran')->nullable(); // baru / pindahan / kembali
            $table->string('tahun_masuk', 9)->nullable();
            $table->date('tanggal_masuk')->nullable();
            $table->string('sekolah_asal')->nullable();
            $table->string('no_seri_ijazah')->nullable();

            // Status
            $table->enum('status', ['aktif', 'lulus', 'pindah', 'keluar'])->default('aktif')->index();
            $table->text('catatan')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });

        // Pivot siswa <-> kebutuhan khusus (multi-pilih)
        Schema::create('siswa_kebutuhan_khusus', function (Blueprint $table) {
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->foreignId('kebutuhan_khusus_id')->constrained('kebutuhan_khusus')->cascadeOnDelete();
            $table->primary(['siswa_id', 'kebutuhan_khusus_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('siswa_kebutuhan_khusus');
        Schema::dropIfExists('siswa');
    }
};