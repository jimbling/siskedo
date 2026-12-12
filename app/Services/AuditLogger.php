<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Request;

final class AuditLogger
{
    public static function record(string $event, ?object $subject = null, ?array $oldValues = [], ?array $newValues = [], ?string $userId = null): void
    {
        $user = auth()->user();
        AuditLog::create([
            'user_id' => $userId ?? ($user ? $user->getKey() : null),
            'event' => $event,
            'auditable_type' => $subject ? get_class($subject) : null,
            'auditable_id' => $subject ? ($subject->getKey() ?? null) : null,
            'old_values' => $oldValues ?? [],
            'new_values' => $newValues ?? [],
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }
}
