<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BackupLog extends Model
{
    protected $fillable = [
        'uuid',
        'filename',
        'disk_path',
        'r2_path',
        'r2_error',
        'type',
        'status',
        'driver',
        'started_at',
        'finished_at',
        'size_bytes',
        'steps',
        'payload',
        'error_message',
        'created_by',
    ];

    protected $casts = [
        'steps' => 'array',
        'payload' => 'array',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'size_bytes' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Tambahkan satu baris log proses (timestamp + pesan).
     */
    public function appendStep(string $message): void
    {
        $steps = $this->steps ?? [];
        $steps[] = [
            'at' => now()->format('H:i:s'),
            'message' => $message,
        ];
        $this->steps = $steps;
        $this->save();
    }

    /**
     * Tandai log selesai (sukses/gagal).
     */
    public function finish(string $status, ?string $errorMessage = null, ?int $sizeBytes = null): void
    {
        $this->status = $status;
        $this->finished_at = now();
        if ($errorMessage !== null) {
            $this->error_message = $errorMessage;
        }
        if ($sizeBytes !== null) {
            $this->size_bytes = $sizeBytes;
        }
        $this->save();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'running' => 'Berjalan',
            'success' => 'Sukses',
            'failed' => 'Gagal',
            default => ucfirst((string) $this->status),
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'success' => 'green',
            'failed' => 'red',
            'running' => 'amber',
            default => 'zinc',
        };
    }

    /**
     * Label readable untuk tipe log backup.
     */
    public function typeLabel(): string
    {
        return match ($this->type) {
            'backup' => 'Backup',
            'prune' => 'Pembersihan',
            'restore' => 'Restore',
            default => ucfirst((string) $this->type),
        };
    }

    /**
     * Cek apakah log ini terkait file backup (bukan pembersihan/restore).
     */
    public function isBackup(): bool
    {
        return $this->type === 'backup';
    }
}