<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AlasanMutasi extends Model
{
    use HasFactory;

    protected $table = 'alasan_mutasi';

    protected $fillable = [
        'kode',
        'label',
        'alias',
        'keterangan',
        'sort',
        'is_active',
    ];

    protected $casts = [
        'sort' => 'integer',
        'is_active' => 'boolean',
    ];

    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiSiswa::class, 'alasan_id');
    }

    public function scopeAktif($query)
    {
        return $query->where('is_active', true);
    }
}
