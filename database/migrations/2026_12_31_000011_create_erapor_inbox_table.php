<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('erapor_inbox', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('semester_id', 20);
            $table->string('tahun_ajaran_erapor', 30)->nullable();
            $table->string('semester_label_erapor', 20)->nullable();
            $table->foreignId('tahun_ajaran_id')->nullable()->constrained('tahun_ajaran')->nullOnDelete();
            $table->string('semester', 10)->nullable();
            $table->longText('payload');
            $table->longText('hasil')->nullable();
            $table->unsignedInteger('jumlah_siswa')->default(0);
            $table->string('checksum', 64);
            $table->string('status', 20)->default('pending')->index();
            $table->string('client_id', 100)->nullable();
            $table->timestamp('diterima_pada')->nullable();
            $table->foreignId('diproses_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diproses_pada')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->index(['semester_id', 'status']);
            $table->index(['checksum', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('erapor_inbox');
    }
};
