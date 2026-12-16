<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiSiswa extends Model
{
    use HasFactory;
    use HasUuidRouteKey;

    protected $table = 'mutasi_siswa';

    public const TIPE_LULUS = 'lulus';
    public const TIPE_PINDAH = 'pindah';
    public const TIPE_KELUAR = 'keluar';
    public const TIPE_MASUK = 'masuk';

    public const STATUS_AKTIF = 'aktif';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $fillable = [
        'uuid',
        'siswa_id',
        'tipe',
        'alasan_id',
        'tanggal_kejadian',
        'tahun_ajaran_id',
        'kelas_asal_id',
        'sekolah_tujuan',
        'sekolah_asal',
        'no_surat',
        'tanggal_surat',
        'tahun_lulus',
        'no_ijazah',
        'tanggal_ijazah',
        'no_skhun',
        'keterangan',
        'status',
        'dibatalkan_at',
        'dibatalkan_oleh',
        'alasan_pembatalan',
        'batch_uuid',
        'snapshot_sebelum',
        'snapshot_sesudah',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tanggal_kejadian' => 'date',
        'tanggal_surat' => 'date',
        'tanggal_ijazah' => 'date',
        'dibatalkan_at' => 'datetime',
        'snapshot_sebelum' => 'array',
        'snapshot_sesudah' => 'array',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function alasan(): BelongsTo
    {
        return $this->belongsTo(AlasanMutasi::class, 'alasan_id');
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function kelasAsal(): BelongsTo
    {
        return $this->belongsTo(Kelas::class, 'kelas_asal_id');
    }

    public function dibatalkanOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeAktif($query)
    {
        return $query->where('status', self::STATUS_AKTIF);
    }

    public function scopeDibatalkan($query)
    {
        return $query->where('status', self::STATUS_DIBATALKAN);
    }

    public function isAktif(): bool
    {
        return $this->status === self::STATUS_AKTIF;
    }

    public static function tipeLabel(string $tipe): string
    {
        return match ($tipe) {
            self::TIPE_LULUS => 'Lulus / Alumni',
            self::TIPE_PINDAH => 'Mutasi Keluar (Pindah)',
            self::TIPE_KELUAR => 'Keluar',
            self::TIPE_MASUK => 'Mutasi Masuk',
            default => ucfirst($tipe),
        };
    }

    public static function tipeBadgeColor(string $tipe): string
    {
        return match ($tipe) {
            self::TIPE_LULUS => 'green',
            self::TIPE_PINDAH => 'amber',
            self::TIPE_KELUAR => 'red',
            self::TIPE_MASUK => 'blue',
            default => 'gray',
        };
    }
}
