<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('buku_induk_cetak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswa')->cascadeOnDelete();
            $table->date('tanggal_cetak');
            $table->foreignId('dicetak_oleh')->constrained('users')->cascadeOnDelete();
            $table->string('file_path');  // storage/app/private/siskedo/buku-induk/{uuid}.pdf
            $table->timestamps();

            $table->unique(['siswa_id', 'tanggal_cetak']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('buku_induk_cetak');
    }
};