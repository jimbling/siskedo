<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_identity', function (Blueprint $table) {
            $table->string('pangkat_golongan_kepala_sekolah')->nullable()->after('nip_kepala_sekolah');
            $table->string('dusun')->nullable()->after('alamat');
            $table->string('kelurahan')->nullable()->after('dusun');
            $table->string('kecamatan')->nullable()->after('kelurahan');
            $table->string('kabupaten')->nullable()->after('kecamatan');
            $table->string('provinsi')->nullable()->after('kabupaten');
            $table->string('kode_pos', 10)->nullable()->after('provinsi');
        });
    }

    public function down(): void
    {
        Schema::table('school_identity', function (Blueprint $table) {
            $table->dropColumn([
                'pangkat_golongan_kepala_sekolah',
                'dusun',
                'kelurahan',
                'kecamatan',
                'kabupaten',
                'provinsi',
                'kode_pos',
            ]);
        });
    }
};
