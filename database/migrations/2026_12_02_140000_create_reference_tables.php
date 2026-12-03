<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel referensi SISKEDO.
     *
     * Semua tabel referensi memakai struktur seragam:
     * kode, label, alias (sinonim koma-pisah untuk impor), sort, is_active.
     * Dengan struktur ini admin dapat menambah/menghapus pilihan tanpa ubah kode.
     */
    public function up(): void
    {
        $references = [
            'agama'                 => 'Agama & kepercayaan',
            'pendidikan'            => 'Jenjang pendidikan',
            'pekerjaan'             => 'Pekerjaan',
            'penghasilan_rangkaian' => 'Rangkaian penghasilan',
            'kebutuhan_khusus'      => 'Kebutuhan khusus',
            'tempat_tinggal'        => 'Tempat tinggal',
            'moda_transportasi'     => 'Moda transportasi',
            'alasan_layak_pip'      => 'Alasan layak PIP',
            'program_bantuan'       => 'Program bantuan',
        ];

        foreach ($references as $table => $label) {
            Schema::create($table, function (Blueprint $blueprint) use ($label) {
                $blueprint->id();
                $blueprint->string('kode', 10)->unique();
                $blueprint->string('label');
                $blueprint->text('alias')->nullable()
                    ->comment('Sinonim dipisah koma untuk pencocokan impor: '.$label);
                $blueprint->string('keterangan')->nullable();
                $blueprint->unsignedSmallInteger('sort')->default(0);
                $blueprint->boolean('is_active')->default(true);
                $blueprint->timestamps();
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'agama', 'pendidikan', 'pekerjaan', 'penghasilan_rangkaian',
            'kebutuhan_khusus', 'tempat_tinggal', 'moda_transportasi',
            'alasan_layak_pip', 'program_bantuan',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};