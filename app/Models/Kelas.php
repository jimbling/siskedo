<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kelas extends Model
{
    use HasFactory, HasUuidRouteKey;

    protected $table = 'kelas';

    protected $fillable = [
        'uuid',
        'tingkat',
        'nama',
        'kode',
        'urutan',
        'is_active',
    ];

    protected $casts = [
        'tingkat' => 'integer',
        'urutan' => 'integer',
        'is_active' => 'boolean',
    ];

    public function siswaRombel(): HasMany
    {
        return $this->hasMany(SiswaRombel::class, 'kelas_id');
    }

    public function rapor(): HasMany
    {
        return $this->hasMany(Rapor::class, 'kelas_id');
    }

    public function labelLengkap(): string
    {
        return trim($this->nama . ($this->kode ? ' ' . $this->kode : ''));
    }
}
