<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class MataPelajaran extends Model
{
    use HasFactory;

    protected $table = 'mata_pelajaran';

    protected $fillable = [
        'kode',
        'nama',
        'alias',
        'urutan',
        'is_active',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'is_active' => 'boolean',
    ];

    public function nilai(): HasMany
    {
        return $this->hasMany(RaporNilai::class, 'mata_pelajaran_id');
    }

    /**
     * Daftar alias (dipisah koma) yang sudah dibersihkan.
     *
     * @return list<string>
     */
    public function aliasList(): array
    {
        if (! $this->alias) {
            return [];
        }

        return collect(explode(',', (string) $this->alias))
            ->map(fn (string $alias) => trim($alias))
            ->filter(fn (string $alias) => $alias !== '')
            ->values()
            ->all();
    }

    public function scopeAktif($query)
    {
        return $query->where('is_active', true)->orderBy('urutan')->orderBy('nama');
    }

    /** @return Collection<int, self> */
    public static function aktif(): Collection
    {
        return static::query()->aktif()->get();
    }
}
