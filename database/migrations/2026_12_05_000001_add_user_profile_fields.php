<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('uuid')->unique()->after('id');
            $table->string('avatar_path')->nullable()->after('uuid');
            $table->string('nomor_telepon')->nullable()->after('avatar_path');
            $table->string('jabatan')->nullable()->after('nomor_telepon');
            $table->text('alamat')->nullable()->after('jabatan');
            $table->timestamp('last_login_at')->nullable()->after('alamat');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['uuid', 'avatar_path', 'nomor_telepon', 'jabatan', 'alamat', 'last_login_at']);
        });
    }
};
