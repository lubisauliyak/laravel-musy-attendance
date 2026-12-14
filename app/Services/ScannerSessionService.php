<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\MeetingStatus;
use App\Models\Meeting;
use App\Models\ScannerSession;
use App\Models\User;
use Illuminate\Support\Str;

class ScannerSessionService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @return array{session: ScannerSession, plain_token: string, claim_url: string}
     */
    public function create(Meeting $meeting, User $scanner, int $ttlHours = 24): array
    {
        $plainToken = Str::random(40);
        $tokenHash = hash('sha256', $plainToken);

        $session = ScannerSession::create([
            'meeting_id' => $meeting->getKey(),
            'user_id' => $scanner->getKey(),
            'token_hash' => $tokenHash,
            'mode' => $meeting->status === MeetingStatus::Closed ? 'sync_only' : 'active',
            'expires_at' => now()->addHours($ttlHours),
        ]);

        return [
            'session' => $session,
            'plain_token' => $plainToken,
            'claim_url' => route('scan.claim', ['token' => $plainToken]),
        ];
    }

    public function claim(string $plainToken): ?ScannerSession
    {
        $tokenHash = hash('sha256', $plainToken);

        $session = ScannerSession::query()
            ->with(['meeting', 'user'])
            ->where('token_hash', $tokenHash)
            ->first();

        if ($session === null || $session->claimed_at !== null || $session->isRevoked() || $session->isExpired()) {
            return null;
        }

        if ($session->user === null || ! $session->user->is_active) {
            return null;
        }

        $mode = $session->meeting?->status === MeetingStatus::Closed ? 'sync_only' : 'active';

        $session->update([
            'claimed_at' => now(),
            'mode' => $mode,
        ]);

        $this->auditLogger->log(
            action: AuditAction::ScannerSessionClaimed,
            user: $session->user,
            meeting: $session->meeting,
            subject: $session,
            meta: ['session_uid' => $session->uid, 'mode' => $mode],
        );

        return $session;
    }

    public function revoke(ScannerSession $session, User $actor): void
    {
        $session->update([
            'mode' => 'revoked',
            'revoked_at' => now(),
        ]);

        $this->auditLogger->log(
            action: AuditAction::ScannerSessionRevoked,
            user: $actor,
            meeting: $session->meeting,
            subject: $session,
            meta: ['session_uid' => $session->uid, 'target_user_id' => $session->user_id],
        );
    }

    public function markClosedSyncOnly(Meeting $meeting): void
    {
        $meeting->scannerSessions()
            ->where('mode', 'active')
            ->update(['mode' => 'sync_only']);
    }
}
