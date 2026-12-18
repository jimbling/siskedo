<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TahunAjaran extends Model
{
    use HasFactory;

    protected $table = 'tahun_ajaran';

    protected $fillable = [
        'tahun_ajaran',
        'semester_aktif',
        'aktif',
        'tanggal_mulai',
        'tanggal_selesai',
        'keterangan',
    ];

    protected $casts = [
        'semester_aktif' => 'string',
        'aktif' => 'boolean',
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    public $timestamps = true;

    public function pengukuranPeriodik(): HasMany
    {
        return $this->hasMany(PengukuranPeriodik::class, 'tahun_ajaran_id');
    }

    public function riwayatKesehatan(): HasMany
    {
        return $this->hasMany(PengukuranPeriodik::class, 'tahun_ajaran_id');
    }

    public function siswaRombel(): HasMany
    {
        return $this->hasMany(SiswaRombel::class, 'tahun_ajaran_id');
    }

    public function rapor(): HasMany
    {
        return $this->hasMany(Rapor::class, 'tahun_ajaran_id');
    }
}
