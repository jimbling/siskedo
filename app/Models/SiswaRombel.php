<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiswaRombel extends Model
{
    use HasFactory, HasUuidRouteKey;

    protected $table = 'siswa_rombel';

    public const STATUS_AKTIF = 'aktif';
    public const STATUS_NAIK_KELAS = 'naik_kelas';
    public const STATUS_TINGGAL_KELAS = 'tinggal_kelas';
    public const STATUS_LULUS = 'lulus';
    public const STATUS_PINDAH = 'pindah';
    public const STATUS_KELUAR = 'keluar';

    public const STATUSES = [
        self::STATUS_AKTIF,
        self::STATUS_NAIK_KELAS,
        self::STATUS_TINGGAL_KELAS,
        self::STATUS_LULUS,
        self::STATUS_PINDAH,
        self::STATUS_KELUAR,
    ];

    protected $fillable = [
        'uuid',
        'siswa_id',
        'tahun_ajaran_id',
        'kelas_id',
        'status',
        'tanggal_mulai',
        'tanggal_selesai',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_id');
    }

    public function isAktif(): bool
    {
        return $this->status === self::STATUS_AKTIF;
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            self::STATUS_AKTIF => 'Aktif',
            self::STATUS_NAIK_KELAS => 'Naik Kelas',
            self::STATUS_TINGGAL_KELAS => 'Tinggal Kelas',
            self::STATUS_LULUS => 'Lulus',
            self::STATUS_PINDAH => 'Pindah',
            self::STATUS_KELUAR => 'Keluar',
            default => ucfirst(str_replace('_', ' ', $status)),
        };
    }
}
