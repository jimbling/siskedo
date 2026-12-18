<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RaporEkstrakurikuler extends Model
{
    use HasFactory;

    protected $table = 'rapor_ekstrakurikuler';

    protected $fillable = [
        'rapor_id',
        'nama',
        'nilai',
        'keterangan',
    ];

    public function rapor(): BelongsTo
    {
        return $this->belongsTo(Rapor::class, 'rapor_id');
    }
}
