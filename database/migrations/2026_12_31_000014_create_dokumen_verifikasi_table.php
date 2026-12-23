<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_verifikasi', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('token', 64)->unique();
            $table->string('serial', 64)->nullable()->unique();
            $table->string('jenis', 50)->default('buku_induk');
            $table->nullableMorphs('verifiable');
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('diterbitkan_pada')->nullable();
            $table->date('tanggal_dokumen')->nullable();
            $table->json('snapshot')->nullable();
            $table->char('content_sha256', 64);
            $table->char('pdf_sha256', 64)->nullable();
            $table->text('signature')->nullable();
            $table->string('signature_algorithm', 30)->default('RSA-SHA256');
            $table->string('signature_key_id', 64)->nullable();
            $table->foreignId('superseded_by_id')->nullable()->constrained('dokumen_verifikasi')->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('revoked_at')->nullable();
            $table->foreignId('revoked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('revocation_reason')->nullable();
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamps();

            $table->index(['jenis', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_verifikasi');
    }
};
