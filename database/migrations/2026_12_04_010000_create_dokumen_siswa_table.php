<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('dokumen_siswa', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedBigInteger('siswa_id');
            $table->string('jenis', 50);
            $table->string('nomor')->nullable();
            $table->date('tanggal_terbit')->nullable();
            $table->string('file_path')->nullable();
            $table->string('mime')->nullable();
            $table->integer('ukuran')->nullable();
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->timestamps();

            $table->foreign('siswa_id')->references('id')->on('siswa')->onDelete('cascade');
            $table->foreign('uploaded_by')->references('id')->on('users')->onDelete('set null');

            $table->index(['siswa_id', 'jenis']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dokumen_siswa');
    }
};