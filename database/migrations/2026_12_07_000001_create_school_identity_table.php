<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('school_identity', function (Blueprint $table) {
            $table->id();
            $table->string('nama_satuan_pendidikan')->nullable();
            $table->text('alamat')->nullable();
            $table->string('npsn')->unique()->nullable();
            $table->string('email')->nullable();
            $table->string('no_telp')->nullable();
            $table->string('kop_path')->nullable();       // path file .png di storage/private
            $table->string('logo_path')->nullable();      // path file .png di storage/private
            $table->string('nama_kepala_sekolah')->nullable();
            $table->string('nip_kepala_sekolah')->nullable();
            $table->string('favicon_path')->nullable();   // path file .ico di storage/private
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_identity');
    }
};