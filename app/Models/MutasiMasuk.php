<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiMasuk extends Model
{
    use HasFactory;
    use HasUuidRouteKey;

    protected $table = 'mutasi_masuk';

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_COCOK = 'cocok';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $fillable = [
        'uuid',
        'nisn',
        'nama_lengkap',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'nama_ayah',
        'nama_ibu',
        'sekolah_asal',
        'npsn_sekolah_asal',
        'alamat_sekolah_asal',
        'nomor_surat',
        'tanggal_surat',
        'tahun_ajaran_id',
        'keterangan',
        'status',
        'siswa_id',
        'dicocokkan_at',
        'dicocokkan_oleh',
        'snapshot_siswa',
        'surat_pindah_path',
        'surat_pindah_mime',
        'surat_pindah_ukuran',
        'dibatalkan_at',
        'dibatalkan_oleh',
        'alasan_pembatalan',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date',
        'tanggal_surat' => 'date',
        'dicocokkan_at' => 'datetime',
        'dibatalkan_at' => 'datetime',
        'snapshot_siswa' => 'array',
        'surat_pindah_ukuran' => 'integer',
    ];

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function pencocok(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicocokkan_oleh');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pembatal(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibatalkan_oleh');
    }

    public function scopeMenunggu($query)
    {
        return $query->where('status', self::STATUS_MENUNGGU);
    }

    public function scopeCocok($query)
    {
        return $query->where('status', self::STATUS_COCOK);
    }

    public function isMenunggu(): bool
    {
        return $this->status === self::STATUS_MENUNGGU;
    }

    public function isCocok(): bool
    {
        return $this->status === self::STATUS_COCOK;
    }

    public function isDibatalkan(): bool
    {
        return $this->status === self::STATUS_DIBATALKAN;
    }

    public function jenisKelaminLabel(): string
    {
        return match ($this->jenis_kelamin) {
            'L' => 'Laki-laki',
            'P' => 'Perempuan',
            default => '-',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_MENUNGGU => 'Menunggu Dapodik',
            self::STATUS_COCOK => 'Cocok dengan Data Siswa',
            self::STATUS_DIBATALKAN => 'Dibatalkan',
            default => ucfirst((string) $this->status),
        };
    }

    public function statusBadgeColor(): string
    {
        return match ($this->status) {
            self::STATUS_MENUNGGU => 'amber',
            self::STATUS_COCOK => 'green',
            self::STATUS_DIBATALKAN => 'red',
            default => 'gray',
        };
    }

    public function punyaSuratPindah(): bool
    {
        return ! empty($this->surat_pindah_path);
    }
}
