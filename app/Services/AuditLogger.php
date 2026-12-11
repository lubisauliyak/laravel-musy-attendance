<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    /**
     * Record an audit log entry.
     *
     * @param  array<string, mixed>|null  $meta
     */
    public function log(
        AuditAction $action,
        ?User $user = null,
        ?Meeting $meeting = null,
        ?Model $subject = null,
        ?string $reason = null,
        ?array $meta = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'user_id' => $user?->getKey(),
            'meeting_id' => $meeting?->getKey(),
            'action' => $action,
            'subject_type' => $subject !== null ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'reason' => $reason,
            'meta' => $meta,
        ]);
    }
}
