<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrangTuaWali extends Model
{
    use HasFactory;

    protected $table = 'orang_tua_wali';

    protected $fillable = [
        'siswa_id',
        'hubungan',
        'nama',
        'nik',
        'nik_hash',
        'tahun_lahir',
        'pendidikan_id',
        'pekerjaan_id',
        'penghasilan_id',
        'masih_hidup',
        'keterangan',
    ];

    protected $casts = [
        'tahun_lahir' => 'integer',
        'masih_hidup' => 'boolean',
        'pendidikan_id' => 'integer',
        'pekerjaan_id' => 'integer',
        'penghasilan_id' => 'integer',
        'nik' => 'encrypted',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            $model->nik_hash = ! empty($model->nik) ? hash('sha256', $model->nik) : null;
        });
    }

    public $timestamps = true;

    /**
     * Tampilkan NIK termasker: **********1234
     */
    public function nikMasked(): string
    {
        if (empty($this->nik)) {
            return '-';
        }

        return str_repeat('*', max(0, strlen($this->nik) - 4)).substr($this->nik, -4);
    }

    // Relations
    public function pendidikan(): BelongsTo
    {
        return $this->belongsTo(Pendidikan::class, 'pendidikan_id');
    }

    public function pekerjaan(): BelongsTo
    {
        return $this->belongsTo(Pekerjaan::class, 'pekerjaan_id');
    }

    public function penghasilan(): BelongsTo
    {
        return $this->belongsTo(PenghasilanRangkaian::class, 'penghasilan_id');
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }
}