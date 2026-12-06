<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BukuIndukCetak extends Model
{
    use HasFactory;

    protected $table = 'buku_induk_cetak';

    protected $fillable = [
        'siswa_id',
        'tanggal_cetak',
        'dicetak_oleh',
        'file_path',
    ];

    protected $casts = [
        'tanggal_cetak' => 'date',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function pencetak(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicetak_oleh');
    }
}
