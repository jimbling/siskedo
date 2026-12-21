<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidRouteKey;
use Illuminate\Database\Eloquent\Model;

/**
 * Berkas PDF rapor e-Rapor yang diunggah lewat push dan menunggu antrean ditinjau.
 * Setelah antrean disimpan, PDF digabung per kelas ke arsip lalu staging dibersihkan.
 */
class ErapPdfStaging extends Model
{
    use HasUuidRouteKey;

    protected $table = 'erapor_pdf_staging';

    protected $fillable = [
        'uuid',
        'inbox_uuid',
        'semester_id',
        'nisn',
        'nama_file',
        'path',
        'ukuran_bytes',
    ];

    protected $casts = [
        'ukuran_bytes' => 'integer',
    ];
}
