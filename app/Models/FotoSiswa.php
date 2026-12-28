<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FotoSiswa extends Model
{
    use HasFactory;
    use HasUuidRouteKey;

    protected $table = 'foto_siswa';

    public const JENIS_MASUK = 'masuk';
    public const JENIS_LULUS = 'lulus';

    /**
     * Jenis foto dalam satu siklus kelas 1-6 (2 sesi foto).
     *
     * @var array<string, string>
     */
    public const JENIS = [
        self::JENIS_MASUK => 'Foto Masuk / Kelas 1',
        self::JENIS_LULUS => 'Foto Lulus / Kelas 6',
    ];

    /** @var array<string, string> */
    public const JENIS_SINGKAT = [
        self::JENIS_MASUK => 'Foto Masuk',
        self::JENIS_LULUS => 'Foto Lulus',
    ];

    /** @var array<string, string> */
    public const JENIS_KELAS = [
        self::JENIS_MASUK => 'Kelas 1',
        self::JENIS_LULUS => 'Kelas 6',
    ];

    protected $fillable = [
        'uuid',
        'siswa_id',
        'jenis',
        'tahun_ajaran_id',
        'path',
        'mime',
        'ukuran',
        'uploaded_by',
    ];

    protected $casts = [
        'ukuran' => 'integer',
    ];

    public static function labelJenis(string $jenis): string
    {
        return self::JENIS[$jenis] ?? ucfirst(str_replace('_', ' ', $jenis));
    }

    public static function labelSingkat(string $jenis): string
    {
        return self::JENIS_SINGKAT[$jenis] ?? ucfirst(str_replace('_', ' ', $jenis));
    }

    public static function labelKelas(string $jenis): string
    {
        return self::JENIS_KELAS[$jenis] ?? '';
    }

    public static function jenisValid(string $jenis): bool
    {
        return array_key_exists($jenis, self::JENIS);
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getJenisLabelAttribute(): string
    {
        return self::labelJenis((string) $this->jenis);
    }

    public function getJenisLabelSingkatAttribute(): string
    {
        return self::labelSingkat((string) $this->jenis);
    }

    public function getTahunAjaranLabelAttribute(): ?string
    {
        return $this->tahunAjaran?->tahun_ajaran;
    }
}
