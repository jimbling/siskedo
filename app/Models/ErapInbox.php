<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasUuidRouteKey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Antrean payload rapor yang diunggah Bridge e-Rapor dari laptop/sekolah.
 * Data belum masuk ke tabel rapor sebelum ditinjau & disimpan admin.
 */
class ErapInbox extends Model
{
    use HasUuidRouteKey;

    public const STATUS_PENDING = 'pending';

    public const STATUS_COMMITTED = 'committed';

    public const STATUS_REJECTED = 'rejected';

    protected $table = 'erapor_inbox';

    protected $fillable = [
        'uuid',
        'semester_id',
        'tahun_ajaran_erapor',
        'semester_label_erapor',
        'tahun_ajaran_id',
        'semester',
        'payload',
        'hasil',
        'jumlah_siswa',
        'checksum',
        'status',
        'client_id',
        'diterima_pada',
        'diproses_oleh',
        'diproses_pada',
        'catatan',
    ];

    protected $casts = [
        'payload' => 'array',
        'hasil' => 'array',
        'jumlah_siswa' => 'integer',
        'tahun_ajaran_id' => 'integer',
        'diproses_oleh' => 'integer',
        'diterima_pada' => 'datetime',
        'diproses_pada' => 'datetime',
    ];

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function pdfStaging(): HasMany
    {
        return $this->hasMany(ErapPdfStaging::class, 'inbox_uuid', 'uuid');
    }

    /** @return list<array<string, mixed>> */
    public function items(): array
    {
        $payload = is_array($this->payload) ? $this->payload : [];
        $items = $payload['items'] ?? [];

        return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
    }

    /** @return array<string, mixed>|null */
    public function infoSemester(): ?array
    {
        $payload = is_array($this->payload) ? $this->payload : [];
        $info = $payload['semester'] ?? null;

        return is_array($info) ? $info : null;
    }
}
