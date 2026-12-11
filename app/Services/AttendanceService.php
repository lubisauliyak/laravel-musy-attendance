<?php

namespace App\Services;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Enums\AuditAction;
use App\Enums\MeetingStatus;
use App\Models\Attendance;
use App\Models\Meeting;
use App\Models\MeetingParticipant;
use App\Models\Participant;
use App\Models\Scopes\GroupScope;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AttendanceService
{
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
        $scannedAt = $payload['scanned_at'] ?? null;

        $snapshot = $this->findSnapshotParticipant($meeting, $source, $payload);

        if ($snapshot === null) {
            return $this->handleRejected($meeting, $actor, $source, $clientUuid, $payload['member_code'] ?? null);
        }

        return DB::transaction(function () use (
            $meeting,
            $actor,
            $snapshot,
            $status,
            $source,
            $clientUuid,
            $scannedAt,
            $representedBy,
        ): array {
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
                    'recorded_by' => $actor->getKey(),
                ]);

                $this->auditLogger->log(
                    action: AuditAction::AttendanceCreated,
                    user: $actor,
                    meeting: $meeting,
                    subject: $attendance,
                    meta: [
                        'status' => $status->value,
                        'source' => $source->value,
                        'client_uuid' => $clientUuid,
                    ],
                );

                return [
                    'outcome' => 'created',
                    'message' => "Sugeng rawuh, {$snapshot->name}",
                    'participant' => $snapshot,
                    'attendance' => $attendance,
                ];
            }

            $oldStatus = $existing->status;
            $statusChanged = $oldStatus !== $status;

            $existing->update([
                'status' => $status,
                'source' => $source,
                'client_uuid' => $clientUuid,
                'scanned_at' => $scannedAt,
                'represented_by' => $representedBy,
                'recorded_by' => $actor->getKey(),
            ]);

            if ($statusChanged) {
                $this->auditLogger->log(
                    action: AuditAction::AttendanceChanged,
                    user: $actor,
                    meeting: $meeting,
                    subject: $existing,
                    meta: [
                        'old_status' => $oldStatus->value,
                        'new_status' => $status->value,
                        'source' => $source->value,
                        'client_uuid' => $clientUuid,
                    ],
                );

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
                meta: [
                    'status' => $status->value,
                    'source' => $source->value,
                    'client_uuid' => $clientUuid,
                ],
            );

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

        return DB::transaction(function () use (
            $meeting,
            $snapshot,
            $actor,
            $newStatus,
            $trimmedReason,
            $trimmedRepresentedBy,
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
        $knownInMaster = $code !== '' && Participant::withoutGlobalScope(GroupScope::class)
            ->where('member_code', $code)
            ->exists();

        $reason = $knownInMaster ? 'not_in_meeting' : 'unknown_code';
        $message = $knownInMaster
            ? 'Peserta tidak terdaftar pada pertemuan ini.'
            : 'QR tidak dikenal.';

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
        ];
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
}
