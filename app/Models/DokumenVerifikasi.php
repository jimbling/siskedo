<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidRouteKey;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class DokumenVerifikasi extends Model
{
    use HasFactory;
    use HasUuidRouteKey;

    public const STATUS_PENDING = 'pending';
    public const STATUS_VALID = 'valid';
    public const STATUS_SUPERSEDED = 'superseded';
    public const STATUS_REVOKED = 'revoked';

    protected $table = 'dokumen_verifikasi';

    protected $fillable = [
        'uuid',
        'token',
        'serial',
        'jenis',
        'verifiable_type',
        'verifiable_id',
        'status',
        'diterbitkan_pada',
        'tanggal_dokumen',
        'snapshot',
        'content_sha256',
        'pdf_sha256',
        'signature',
        'signature_algorithm',
        'signature_key_id',
        'superseded_by_id',
        'issued_by',
        'revoked_at',
        'revoked_by',
        'revocation_reason',
        'last_verified_at',
    ];

    protected $casts = [
        'diterbitkan_pada' => 'datetime',
        'tanggal_dokumen' => 'date',
        'snapshot' => 'array',
        'revoked_at' => 'datetime',
        'last_verified_at' => 'datetime',
    ];

    public function verifiable(): MorphTo
    {
        return $this->morphTo();
    }

    public function supersededBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'superseded_by_id');
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_VALID => 'Dokumen Sah',
            self::STATUS_SUPERSEDED => 'Digantikan',
            self::STATUS_REVOKED => 'Dicabut',
            self::STATUS_PENDING => 'Sedang Diproses',
            default => 'Tidak Diketahui',
        };
    }
}
