<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('backup_logs', function (Blueprint $table) {
            $table->string('r2_path')->nullable()->after('disk_path');
            $table->text('r2_error')->nullable()->after('r2_path');
        });
    }

    public function down(): void
    {
        Schema::table('backup_logs', function (Blueprint $table) {
            $table->dropColumn('r2_path');
            $table->dropColumn('r2_error');
        });
    }
};