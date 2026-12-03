<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengukuranPeriodik extends Model
{
    use HasFactory;

    protected $table = 'pengukuran_periodik';

    protected $fillable = [
        'siswa_id',
        'tanggal_periode',
        'tinggi_badan',
        'berat_badan',
        'lingkar_kepala',
        'catatan',
    ];

    protected $casts = [
        'tinggi_badan' => 'float',
        'berat_badan' => 'float',
        'lingkar_kepala' => 'float',
    ];

    public $timestamps = true;

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }
}