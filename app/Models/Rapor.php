<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rapor extends Model
{
    use HasFactory;
    use HasUuidRouteKey;

    public const SEMESTER_GANJIL = 'Ganjil';
    public const SEMESTER_GENAP = 'Genap';
    public const SEMESTERS = [self::SEMESTER_GANJIL, self::SEMESTER_GENAP];

    public const SUMBER_MANUAL = 'manual';
    public const SUMBER_EXCEL = 'excel';
    public const SUMBER_PDF = 'pdf';
    public const SUMBER_API = 'api';

    protected $table = 'rapor';

    protected $fillable = [
        'uuid',
        'siswa_id',
        'tahun_ajaran_id',
        'kelas_id',
        'tingkat',
        'semester',
        'fase',
        'kokurikuler_nama',
        'kokurikuler_deskripsi',
        'catatan_wali_kelas',
        'sakit',
        'izin',
        'alpa',
        'tanggal_rapor',
        'wali_kelas_nama',
        'wali_kelas_nip',
        'kepala_sekolah_nama',
        'kepala_sekolah_nip',
        'sumber',
        'diimpor_pada',
    ];

    protected $casts = [
        'tingkat' => 'integer',
        'sakit' => 'integer',
        'izin' => 'integer',
        'alpa' => 'integer',
        'tanggal_rapor' => 'date',
        'diimpor_pada' => 'datetime',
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

    public function nilai(): HasMany
    {
        return $this->hasMany(RaporNilai::class, 'rapor_id');
    }

    public function ekstrakurikuler(): HasMany
    {
        return $this->hasMany(RaporEkstrakurikuler::class, 'rapor_id');
    }

    public function rataRata(): ?float
    {
        $nilai = $this->relationLoaded('nilai') ? $this->nilai : $this->nilai()->get();
        $values = $nilai->pluck('nilai')
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->map(fn ($value) => (float) $value);

        return $values->isEmpty() ? null : round((float) $values->avg(), 2);
    }

    public function totalKetidakhadiran(): int
    {
        return (int) $this->sakit + (int) $this->izin + (int) $this->alpa;
    }

    public function sumberLabel(): string
    {
        return match ($this->sumber) {
            self::SUMBER_EXCEL => 'Impor Excel (Leger)',
            self::SUMBER_PDF => 'Impor PDF Rapor',
            self::SUMBER_API => 'Tarik e-Rapor',
            default => 'Input Manual',
        };
    }
}
