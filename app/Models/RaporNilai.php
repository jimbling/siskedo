<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RaporNilai extends Model
{
    use HasFactory;

    protected $table = 'rapor_nilai';

    protected $fillable = [
        'rapor_id',
        'mata_pelajaran_id',
        'nilai',
        'capaian_kompetensi',
        'kekuatan',
        'perlu_peningkatan',
    ];

    protected $casts = [
        'nilai' => 'float',
    ];

    public function rapor(): BelongsTo
    {
        return $this->belongsTo(Rapor::class, 'rapor_id');
    }

    public function mataPelajaran(): BelongsTo
    {
        return $this->belongsTo(MataPelajaran::class, 'mata_pelajaran_id');
    }
}
