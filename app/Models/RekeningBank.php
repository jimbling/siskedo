<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekeningBank extends Model
{
    use HasFactory;

    protected $table = 'rekening_bank';

    protected $fillable = [
        'siswa_id',
        'bank_name',
        'no_rekening',
        'no_rekening_last4',
        'atas_nama',
    ];

    protected $casts = [
        'no_rekening' => 'encrypted',
    ];

    protected $hidden = [
        'no_rekening',
    ];

    public $timestamps = true;

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            $plain = trim((string) ($model->no_rekening ?? ''));
            $model->no_rekening_last4 = $plain !== '' ? substr(preg_replace('/\s+/', '', $plain), -4) : null;
        });
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function nomorMasked(): string
    {
        return $this->no_rekening_last4 ? '•••• '.$this->no_rekening_last4 : '-';
    }
}
