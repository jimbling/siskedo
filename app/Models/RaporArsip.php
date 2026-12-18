<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RaporArsip extends Model
{
    use HasFactory;
    use HasUuidRouteKey;

    protected $table = 'rapor_arsip';

    protected $fillable = [
        'uuid',
        'tahun_ajaran_id',
        'kelas_id',
        'semester',
        'nama_file_asli',
        'path',
        'ukuran_bytes',
        'jumlah_siswa',
        'sumber',
        'diunggah_oleh',
    ];

    protected $casts = [
        'ukuran_bytes' => 'integer',
        'jumlah_siswa' => 'integer',
    ];

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function diunggahOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diunggah_oleh');
    }

    /** Ukuran berkas dalam format MB (2 desimal) atau KB bila < 1 MB. */
    public function ukuranLabel(): string
    {
        $bytes = (int) $this->ukuran_bytes;
        if ($bytes <= 0) {
            return '-';
        }
        if ($bytes >= 1024 * 1024) {
            return round($bytes / (1024 * 1024), 2).' MB';
        }

        return round($bytes / 1024).' KB';
    }
}
