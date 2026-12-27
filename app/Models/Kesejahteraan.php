<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kesejahteraan extends Model
{
    use HasFactory;

    protected $table = 'kesejahteraan';

    protected $fillable = [
        'siswa_id',
        'jenis',
        'nomor_kartu',
        'nama_di_kartu',
    ];

    public $timestamps = true;

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }
}
