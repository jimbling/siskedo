<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alasan_mutasi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('label');
            $table->string('alias', 500)->nullable();
            $table->string('keterangan')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alasan_mutasi');
    }
};
