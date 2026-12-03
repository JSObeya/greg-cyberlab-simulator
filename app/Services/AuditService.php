<?php

namespace App\Services;

use App\Models\ActivityAuditLog;
use Illuminate\Support\Facades\Auth;

class AuditService
{
    /**
     * @param  array<string, mixed>  $context
     */
    public static function record(
        string $action,
        ?string $subjectType = null,
        ?int $subjectId = null,
        array $context = [],
        ?int $userId = null
    ): ActivityAuditLog {
        $request = request();

        return ActivityAuditLog::create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'ip_address' => $request?->ip(),
            'user_agent' => substr((string) ($request?->userAgent() ?? ''), 0, 500),
            'context_json' => $context,
            'created_at' => now(),
        ]);
    }
}
