<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class UpdateLog extends Model
{
    protected $fillable = [
        'uuid',
        'from_version',
        'to_version',
        'status',
        'package_filename',
        'package_sha256',
        'commit',
        'manifest',
        'snapshot',
        'steps',
        'error_message',
        'created_by',
    ];

    protected $casts = [
        'manifest' => 'array',
        'snapshot' => 'array',
        'steps' => 'array',
        'finished_at' => 'datetime',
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

    public function finish(string $status, ?string $errorMessage = null): void
    {
        $this->status = $status;
        $this->finished_at = now();
        if ($errorMessage !== null) {
            $this->error_message = $errorMessage;
        }
        $this->save();
    }

    public function canRollback(): bool
    {
        return in_array($this->status, ['success', 'failed'], true)
            && ! empty($this->snapshot['db'] ?? null);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'running' => 'Berjalan',
            'success' => 'Sukses',
            'failed' => 'Gagal',
            'rolled_back' => 'Dikembalikan',
            default => ucfirst((string) $this->status),
        };
    }

    public function statusColor(): string
    {
        return match ($this->status) {
            'success' => 'green',
            'failed' => 'red',
            'running', 'rolled_back' => 'amber',
            default => 'gray',
        };
    }
}
