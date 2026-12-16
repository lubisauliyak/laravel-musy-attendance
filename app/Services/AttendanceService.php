<?php

namespace App\Services;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Enums\AuditAction;
use App\Enums\MeetingStatus;
use App\Models\Attendance;
use App\Models\AttendanceAction;
use App\Models\Meeting;
use App\Models\MeetingParticipant;
use App\Models\Participant;
use App\Models\Scopes\GroupScope;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AttendanceService
{
    public const int CLOCK_SKEW_THRESHOLD_SECONDS = 300; // 5 menit

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Record or update attendance for a published meeting.
     *
     * @param  array{
     *     client_uuid: string,
     *     status: AttendanceStatus|string,
     *     source: AttendanceSource|string,
     *     member_code?: string|null,
     *     meeting_participant_id?: int|string|null,
     *     scanned_at?: string|\DateTimeInterface|null,
     *     represented_by?: string|null
     * }  $payload
     * @return array{
     *     outcome: 'created'|'changed'|'unchanged'|'rejected',
     *     message: string,
     *     reason?: string|null,
     *     participant: MeetingParticipant|null,
     *     attendance: Attendance|null
     * }
     */
    public function record(Meeting $meeting, User $actor, array $payload): array
    {
        $this->authorizeRecorder($meeting, $actor);

        if ($meeting->status !== MeetingStatus::Published) {
            throw new InvalidArgumentException('Presensi hanya dapat dicatat saat pertemuan berstatus dipublikasikan.');
        }

        $status = $payload['status'] instanceof AttendanceStatus
            ? $payload['status']
            : AttendanceStatus::from((string) $payload['status']);

        $source = $payload['source'] instanceof AttendanceSource
            ? $payload['source']
            : AttendanceSource::from((string) $payload['source']);

        $clientUuid = (string) $payload['client_uuid'];
        $representedBy = isset($payload['represented_by']) && trim((string) $payload['represented_by']) !== ''
            ? trim((string) $payload['represented_by'])
            : null;
        $rawRepresentedParticipantId = $payload['represented_participant_id'] ?? null;
        $serverNow = CarbonImmutable::now();
        $clockSkewSeconds = 0;

        if (! empty($payload['device_now'])) {
            $deviceNow = CarbonImmutable::parse($payload['device_now']);
            $clockSkewSeconds = $serverNow->getTimestamp() - $deviceNow->getTimestamp();
        }

        $rawScannedAt = $payload['scanned_at'] ?? null;
        $scannedAt = $rawScannedAt !== null
            ? CarbonImmutable::parse($rawScannedAt)->addSeconds($clockSkewSeconds)
            : $serverNow;

        $snapshot = $this->findSnapshotParticipant($meeting, $source, $payload);

        if ($snapshot === null) {
            return $this->handleRejected($meeting, $actor, $source, $clientUuid, $payload['member_code'] ?? null);
        }

        $representedParticipant = $this->resolveRepresentedParticipant($meeting, $snapshot, $rawRepresentedParticipantId);

        return DB::transaction(function () use (
            $meeting,
            $actor,
            $snapshot,
            $status,
            $source,
            $clientUuid,
            $scannedAt,
            $representedBy,
            $representedParticipant,
            $clockSkewSeconds,
        ): array {
            if (AttendanceAction::query()->where('client_uuid', $clientUuid)->exists()) {
                $existingAttendance = Attendance::query()
                    ->where('meeting_participant_id', $snapshot->getKey())
                    ->first();

                return [
                    'outcome' => 'unchanged',
                    'message' => "Sugeng rawuh, {$snapshot->name}",
                    'participant' => $snapshot,
                    'attendance' => $existingAttendance,
                ];
            }

            $idempotent = Attendance::query()
                ->where('client_uuid', $clientUuid)
                ->first();

            if (
                $idempotent !== null
                && (int) $idempotent->meeting_id === (int) $meeting->getKey()
                && (int) $idempotent->meeting_participant_id === (int) $snapshot->getKey()
            ) {
                return [
                    'outcome' => 'unchanged',
                    'message' => "Sugeng rawuh, {$snapshot->name}",
                    'participant' => $snapshot,
                    'attendance' => $idempotent,
                ];
            }

            $existing = Attendance::query()
                ->where('meeting_participant_id', $snapshot->getKey())
                ->lockForUpdate()
                ->first();

            if ($existing === null) {
                $attendance = Attendance::query()->create([
                    'meeting_id' => $meeting->getKey(),
                    'meeting_participant_id' => $snapshot->getKey(),
                    'status' => $status,
                    'source' => $source,
                    'client_uuid' => $clientUuid,
                    'scanned_at' => $scannedAt,
                    'represented_by' => $representedBy,
                    'represented_participant_id' => $representedParticipant?->getKey(),
                    'recorded_by' => $actor->getKey(),
                ]);

                $this->auditLogger->log(
                    action: AuditAction::AttendanceCreated,
                    user: $actor,
                    meeting: $meeting,
                    subject: $attendance,
                    meta: array_merge([
                        'status' => $status->value,
                        'source' => $source->value,
                        'client_uuid' => $clientUuid,
                        'represented_by' => $representedBy,
                        'represented_participant_id' => $representedParticipant?->getKey(),
                    ], $this->clockSkewMeta($clockSkewSeconds)),
                );

                $this->recordActionHistory($meeting, $clientUuid, 'created');

                return [
                    'outcome' => 'created',
                    'message' => "Sugeng rawuh, {$snapshot->name}",
                    'participant' => $snapshot,
                    'attendance' => $attendance,
                ];
            }

            $oldStatus = $existing->status;
            $statusChanged = $oldStatus !== $status;
            $existingScannedAt = $existing->scanned_at?->toImmutable();
            $isIncomingOlder = $existingScannedAt !== null && $scannedAt->lessThan($existingScannedAt);

            if ($statusChanged && $isIncomingOlder) {
                $this->auditLogger->log(
                    action: AuditAction::AttendanceConflict,
                    user: $actor,
                    meeting: $meeting,
                    subject: $existing,
                    meta: array_merge([
                        'winner' => 'existing',
                        'old_status' => $oldStatus->value,
                        'new_status' => $status->value,
                        'existing_scanned_at' => $existingScannedAt->toIso8601String(),
                        'incoming_scanned_at' => $scannedAt->toIso8601String(),
                        'existing_recorded_by' => $existing->recorded_by,
                        'incoming_recorded_by' => $actor->getKey(),
                        'source' => $source->value,
                        'client_uuid' => $clientUuid,
                    ], $this->clockSkewMeta($clockSkewSeconds)),
                );

                $this->recordActionHistory($meeting, $clientUuid, 'unchanged');

                return [
                    'outcome' => 'unchanged',
                    'message' => "Sugeng rawuh, {$snapshot->name}",
                    'participant' => $snapshot,
                    'attendance' => $existing,
                ];
            }

            $wasDelegated = $existing->represented_participant_id !== null || $existing->represented_by !== null;
            $isDirectPresent = $status === AttendanceStatus::Present && $representedParticipant === null && $representedBy === null;
            $delegateReset = $wasDelegated && $isDirectPresent;

            $existing->update([
                'status' => $status,
                'source' => $source,
                'client_uuid' => $clientUuid,
                'scanned_at' => $scannedAt,
                'represented_by' => $representedBy,
                'represented_participant_id' => $representedParticipant?->getKey(),
                'recorded_by' => $actor->getKey(),
            ]);

            if ($statusChanged) {
                $this->auditLogger->log(
                    action: AuditAction::AttendanceChanged,
                    user: $actor,
                    meeting: $meeting,
                    subject: $existing,
                    meta: array_merge([
                        'old_status' => $oldStatus->value,
                        'new_status' => $status->value,
                        'source' => $source->value,
                        'client_uuid' => $clientUuid,
                        'represented_by' => $representedBy,
                        'represented_participant_id' => $representedParticipant?->getKey(),
                        'delegate_reset' => $delegateReset,
                    ], $this->clockSkewMeta($clockSkewSeconds)),
                );

                $this->auditLogger->log(
                    action: AuditAction::AttendanceConflict,
                    user: $actor,
                    meeting: $meeting,
                    subject: $existing,
                    meta: array_merge([
                        'winner' => 'incoming',
                        'old_status' => $oldStatus->value,
                        'new_status' => $status->value,
                        'existing_scanned_at' => $existingScannedAt?->toIso8601String(),
                        'incoming_scanned_at' => $scannedAt->toIso8601String(),
                        'existing_recorded_by' => $existing->getOriginal('recorded_by'),
                        'incoming_recorded_by' => $actor->getKey(),
                        'source' => $source->value,
                        'client_uuid' => $clientUuid,
                    ], $this->clockSkewMeta($clockSkewSeconds)),
                );

                $this->recordActionHistory($meeting, $clientUuid, 'changed');

                return [
                    'outcome' => 'changed',
                    'message' => "Sugeng rawuh, {$snapshot->name}",
                    'participant' => $snapshot,
                    'attendance' => $existing->fresh(),
                ];
            }

            $this->auditLogger->log(
                action: AuditAction::AttendanceUnchanged,
                user: $actor,
                meeting: $meeting,
                subject: $existing,
                meta: array_merge([
                    'status' => $status->value,
                    'source' => $source->value,
                    'client_uuid' => $clientUuid,
                    'represented_by' => $representedBy,
                    'represented_participant_id' => $representedParticipant?->getKey(),
                    'delegate_reset' => $delegateReset,
                ], $this->clockSkewMeta($clockSkewSeconds)),
            );

            $this->recordActionHistory($meeting, $clientUuid, 'unchanged');

            return [
                'outcome' => 'unchanged',
                'message' => "Sugeng rawuh, {$snapshot->name}",
                'participant' => $snapshot,
                'attendance' => $existing->fresh(),
            ];
        });
    }

    /**
     * Correct or set attendance after a meeting is closed (admin only, reason required).
     */
    public function correctAfterClosed(
        Meeting $meeting,
        MeetingParticipant $snapshot,
        User $actor,
        AttendanceStatus $newStatus,
        string $reason,
        ?string $representedBy = null,
        ?int $representedParticipantId = null,
    ): Attendance {
        if (
            ! $actor->is_active
            || ! $actor->isAdmin()
            || ! in_array((int) $meeting->group_id, $actor->accessibleGroupIds(), true)
        ) {
            throw new AuthorizationException('Hanya admin dalam lingkup grup yang dapat mengoreksi presensi pasca-tutup.');
        }

        if ($meeting->status !== MeetingStatus::Closed) {
            throw new InvalidArgumentException('Koreksi pasca-tutup hanya berlaku untuk pertemuan berstatus ditutup.');
        }

        if ((int) $snapshot->meeting_id !== (int) $meeting->getKey()) {
            throw new InvalidArgumentException('Peserta bukan bagian dari pertemuan ini.');
        }

        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException('Alasan koreksi wajib diisi.');
        }

        $trimmedRepresentedBy = $representedBy !== null && trim($representedBy) !== ''
            ? trim($representedBy)
            : null;
        $representedParticipant = $this->resolveRepresentedParticipant($meeting, $snapshot, $representedParticipantId);

        return DB::transaction(function () use (
            $meeting,
            $snapshot,
            $actor,
            $newStatus,
            $trimmedReason,
            $trimmedRepresentedBy,
            $representedParticipant,
        ): Attendance {
            $existing = Attendance::query()
                ->where('meeting_participant_id', $snapshot->getKey())
                ->lockForUpdate()
                ->first();

            $oldStatus = $existing?->status?->value ?? 'tidak_hadir';
            $clientUuid = (string) Str::uuid();

            if ($existing === null) {
                $attendance = Attendance::query()->create([
                    'meeting_id' => $meeting->getKey(),
                    'meeting_participant_id' => $snapshot->getKey(),
                    'status' => $newStatus,
                    'source' => AttendanceSource::Manual,
                    'client_uuid' => $clientUuid,
                    'scanned_at' => null,
                    'represented_by' => $trimmedRepresentedBy,
                    'represented_participant_id' => $representedParticipant?->getKey(),
                    'recorded_by' => $actor->getKey(),
                ]);
            } else {
                $existing->update([
                    'status' => $newStatus,
                    'source' => AttendanceSource::Manual,
                    'client_uuid' => $clientUuid,
                    'represented_by' => $trimmedRepresentedBy,
                    'recorded_by' => $actor->getKey(),
                ]);

                $attendance = $existing->fresh();
            }

            $this->auditLogger->log(
                action: AuditAction::AttendanceCorrected,
                user: $actor,
                meeting: $meeting,
                subject: $attendance,
                reason: $trimmedReason,
                meta: [
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus->value,
                    'represented_by' => $trimmedRepresentedBy,
                    'client_uuid' => $clientUuid,
                ],
            );

            return $attendance;
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function findSnapshotParticipant(Meeting $meeting, AttendanceSource $source, array $payload): ?MeetingParticipant
    {
        if ($source === AttendanceSource::Qr) {
            $memberCode = trim((string) ($payload['member_code'] ?? ''));

            if ($memberCode === '') {
                return null;
            }

            return MeetingParticipant::query()
                ->where('meeting_id', $meeting->getKey())
                ->where('member_code', $memberCode)
                ->first();
        }

        $meetingParticipantId = $payload['meeting_participant_id'] ?? null;

        if (empty($meetingParticipantId)) {
            return null;
        }

        return MeetingParticipant::query()
            ->where('meeting_id', $meeting->getKey())
            ->where('id', (int) $meetingParticipantId)
            ->first();
    }

    /**
     * @return array{
     *     outcome: 'rejected',
     *     message: string,
     *     reason: string,
     *     participant: null,
     *     attendance: null
     * }
     */
    private function handleRejected(
        Meeting $meeting,
        User $actor,
        AttendanceSource $source,
        string $clientUuid,
        ?string $memberCode,
    ): array {
        $code = trim((string) ($memberCode ?? ''));
        $masterParticipant = $code !== ''
            ? Participant::withoutGlobalScope(GroupScope::class)
                ->with(['group:id,name,level', 'position:id,name'])
                ->where('member_code', $code)
                ->first()
            : null;

        $knownInMaster = $masterParticipant !== null;
        $reason = $knownInMaster ? 'not_in_meeting' : 'unknown_code';
        $message = $knownInMaster
            ? 'Peserta tidak terdaftar pada pertemuan ini.'
            : 'QR tidak dikenal.';

        $nonTargetParticipant = null;
        if (
            $masterParticipant !== null
            && $masterParticipant->is_active
            && $masterParticipant->group !== null
            && MeetingParticipant::query()
                ->where('meeting_id', $meeting->getKey())
                ->where('group_id', $masterParticipant->group_id)
                ->where('level', $masterParticipant->group->level->value)
                ->exists()
        ) {
            $nonTargetParticipant = [
                'name' => $masterParticipant->name,
                'position_name' => $masterParticipant->position?->name ?? '-',
                'group_id' => (int) $masterParticipant->group_id,
                'group_name' => $masterParticipant->group->name,
                'level' => $masterParticipant->group->level->value,
            ];
        }

        $this->auditLogger->log(
            action: AuditAction::AttendanceRejected,
            user: $actor,
            meeting: $meeting,
            meta: [
                'member_code' => $code,
                'reason' => $reason,
                'source' => $source->value,
                'client_uuid' => $clientUuid,
            ],
        );

        return [
            'outcome' => 'rejected',
            'reason' => $reason,
            'message' => $message,
            'participant' => null,
            'attendance' => null,
            'non_target_participant' => $nonTargetParticipant,
        ];
    }

    private function resolveRepresentedParticipant(
        Meeting $meeting,
        MeetingParticipant $snapshot,
        mixed $rawId,
    ): ?MeetingParticipant {
        if ($rawId === null || $rawId === '') {
            return null;
        }

        $id = (int) $rawId;
        if ($id === (int) $snapshot->getKey()) {
            throw new InvalidArgumentException('Peserta tidak dapat mewakili dirinya sendiri.');
        }

        $delegate = MeetingParticipant::query()
            ->where('meeting_id', $meeting->getKey())
            ->where('id', $id)
            ->first();

        if ($delegate === null) {
            throw new InvalidArgumentException('Peserta utusan tidak terdaftar pada pertemuan ini.');
        }

        return $delegate;
    }

    private function authorizeRecorder(Meeting $meeting, User $actor): void
    {
        if (
            ! $actor->is_active
            || (! $actor->isAdmin() && ! $actor->isScanner())
            || ! in_array((int) $meeting->group_id, $actor->accessibleGroupIds(), true)
        ) {
            throw new AuthorizationException('Anda tidak berhak mencatat presensi pada pertemuan ini.');
        }
    }

    private function recordActionHistory(Meeting $meeting, string $clientUuid, string $result): void
    {
        AttendanceAction::query()->firstOrCreate(
            ['client_uuid' => $clientUuid],
            [
                'meeting_id' => $meeting->getKey(),
                'result' => $result,
                'processed_at' => now(),
            ]
        );
    }

    /**
     * @return array<string, int|bool>
     */
    private function clockSkewMeta(int $clockSkewSeconds): array
    {
        if (abs($clockSkewSeconds) <= self::CLOCK_SKEW_THRESHOLD_SECONDS) {
            return [];
        }

        return [
            'clock_skew_flagged' => true,
            'clock_skew_seconds' => $clockSkewSeconds,
        ];
    }
}
