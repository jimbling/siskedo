<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tables = [
            'agama',
            'pendidikan',
            'pekerjaan',
            'penghasilan_rangkaian',
            'kebutuhan_khusus',
            'tempat_tinggal',
            'moda_transportasi',
            'alasan_layak_pip',
            'program_bantuan',
        ];

        foreach ($tables as $table) {
            $rows = DB::table($table)->orderBy('sort')->orderBy('id')->get();
            foreach ($rows as $index => $row) {
                DB::table($table)->where('id', $row->id)->update(['sort' => $index + 1]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No-op: reversing sort renumber is not meaningful.
    }
};