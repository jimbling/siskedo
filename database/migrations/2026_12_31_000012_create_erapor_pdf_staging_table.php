<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('erapor_pdf_staging', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->uuid('inbox_uuid')->index();
            $table->string('semester_id', 20);
            $table->string('nisn', 20);
            $table->string('nama_file');
            $table->string('path');
            $table->unsignedBigInteger('ukuran_bytes')->default(0);

            $table->timestamps();

            $table->unique(['inbox_uuid', 'nisn']);
            $table->index(['semester_id', 'nisn']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erapor_pdf_staging');
    }
};
