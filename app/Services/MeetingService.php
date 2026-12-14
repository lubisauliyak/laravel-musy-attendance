<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\AuditAction;
use App\Enums\MeetingStatus;
use App\Models\Meeting;
use App\Models\MeetingAgenda;
use App\Models\MeetingParticipant;
use App\Models\Participant;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MeetingService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Cari pertemuan lain di grup yang sama yang waktunya beririsan.
     *
     * @return Collection<int, Meeting>
     */
    public function findScheduleConflicts(
        int $groupId,
        CarbonInterface $startsAt,
        ?CarbonInterface $endsAt = null,
        ?int $ignoreMeetingId = null,
    ): Collection {
        $targetStart = $startsAt->toImmutable();
        $targetEnd = ($endsAt ?? $targetStart->addHours(2))->toImmutable();

        if ($targetEnd->lessThanOrEqualTo($targetStart)) {
            $targetEnd = $targetStart->addHours(2);
        }

        return Meeting::query()
            ->where('group_id', $groupId)
            ->where('starts_at', '<', $targetEnd->format('Y-m-d H:i:s'))
            ->when($ignoreMeetingId !== null, fn ($q) => $q->whereKeyNot($ignoreMeetingId))
            ->orderBy('starts_at')
            ->get()
            ->filter(function (Meeting $other) use ($targetStart): bool {
                $otherStart = $other->starts_at?->toImmutable();
                if ($otherStart === null) {
                    return false;
                }

                $otherEnd = $other->ends_at?->toImmutable() ?? $otherStart->addHours(2);

                return $otherEnd->greaterThan($targetStart);
            })
            ->values();
    }

    /**
     * Preview active and excluded inactive participant counts before publishing.
     *
     * @return array{active_count: int, excluded_inactive_count: int}
     */
    public function previewPublish(Meeting $meeting): array
    {
        if ($meeting->meeting_type_id === null) {
            return [
                'active_count' => 0,
                'excluded_inactive_count' => 0,
            ];
        }

        $activeCount = DB::table('meeting_type_participant as mtp')
            ->join('participants as p', 'p.id', '=', 'mtp.participant_id')
            ->where('mtp.meeting_type_id', $meeting->meeting_type_id)
            ->where('p.is_active', true)
            ->whereNull('p.deleted_at')
            ->count();

        $excludedCount = DB::table('meeting_type_participant as mtp')
            ->join('participants as p', 'p.id', '=', 'mtp.participant_id')
            ->where('mtp.meeting_type_id', $meeting->meeting_type_id)
            ->where(static function ($query): void {
                $query->where('p.is_active', false)
                    ->orWhereNotNull('p.deleted_at');
            })
            ->count();

        return [
            'active_count' => $activeCount,
            'excluded_inactive_count' => $excludedCount,
        ];
    }

    /**
     * Publish a draft meeting and create an immutable participant snapshot.
     *
     * @return array{snapshot_count: int, excluded_inactive_count: int}
     */
    public function publish(Meeting $meeting, User $actor): array
    {
        $this->authorizeAdmin($meeting, $actor);

        if ($meeting->status !== MeetingStatus::Draft) {
            throw new InvalidArgumentException('Hanya pertemuan berstatus draf yang dapat dipublikasikan.');
        }

        if ($meeting->meeting_type_id === null) {
            throw new InvalidArgumentException('Pertemuan harus memilih Jenis Musy sebelum dipublikasikan.');
        }

        return DB::transaction(function () use ($meeting, $actor): array {
            $now = now();

            $activeRows = DB::table('meeting_type_participant as mtp')
                ->join('participants as p', 'p.id', '=', 'mtp.participant_id')
                ->join('positions as pos', 'pos.id', '=', 'p.position_id')
                ->join('groups as g', 'g.id', '=', 'p.group_id')
                ->where('mtp.meeting_type_id', $meeting->meeting_type_id)
                ->where('p.is_active', true)
                ->whereNull('p.deleted_at')
                ->select([
                    'p.id as participant_id',
                    'p.group_id',
                    'pos.level as level',
                    'p.member_code',
                    'p.name',
                    'pos.name as position_name',
                    'g.name as group_name',
                ])
                ->get();

            if ($activeRows->isEmpty()) {
                throw new InvalidArgumentException('Pertemuan tidak dapat dipublikasikan karena belum memiliki peserta aktif.');
            }

            $excludedCount = DB::table('meeting_type_participant as mtp')
                ->join('participants as p', 'p.id', '=', 'mtp.participant_id')
                ->where('mtp.meeting_type_id', $meeting->meeting_type_id)
                ->where(static function ($query): void {
                    $query->where('p.is_active', false)
                        ->orWhereNotNull('p.deleted_at');
                })
                ->count();

            $snapshotRows = $activeRows->map(static fn (object $row): array => [
                'meeting_id' => $meeting->getKey(),
                'participant_id' => $row->participant_id,
                'group_id' => $row->group_id,
                'level' => $row->level,
                'member_code' => $row->member_code,
                'name' => $row->name,
                'position_name' => $row->position_name,
                'group_name' => $row->group_name,
                'created_at' => $now,
                'updated_at' => $now,
            ])->all();

            foreach (array_chunk($snapshotRows, 500) as $chunk) {
                MeetingParticipant::query()->insert($chunk);
            }

            $meeting->update([
                'status' => MeetingStatus::Published,
                'published_at' => $now,
            ]);

            $snapshotCount = count($snapshotRows);

            $this->auditLogger->log(
                action: AuditAction::MeetingPublished,
                user: $actor,
                meeting: $meeting,
                subject: $meeting,
                meta: [
                    'snapshot_count' => $snapshotCount,
                    'excluded_inactive_count' => $excludedCount,
                ],
            );

            return [
                'snapshot_count' => $snapshotCount,
                'excluded_inactive_count' => $excludedCount,
            ];
        });
    }

    /**
     * Clone an existing meeting (title, location, type, agendas) into a new draft.
     */
    public function clone(Meeting $source, User $actor): Meeting
    {
        $this->authorizeAdmin($source, $actor);

        return DB::transaction(function () use ($source, $actor): Meeting {
            $cloned = Meeting::query()->create([
                'group_id' => $source->group_id,
                'meeting_type_id' => $source->meeting_type_id,
                'title' => $source->title,
                'location' => $source->location,
                'starts_at' => now()->addDay()->startOfHour(),
                'ends_at' => null,
                'status' => MeetingStatus::Draft,
                'minutes' => null,
                'published_at' => null,
                'closed_at' => null,
                'created_by' => $actor->getKey(),
            ]);

            $now = now();
            $agendaRows = $source->agendas()
                ->orderBy('sort_order')
                ->get()
                ->map(static fn (MeetingAgenda $agenda): array => [
                    'meeting_id' => $cloned->getKey(),
                    'sort_order' => $agenda->sort_order,
                    'title' => $agenda->title,
                    'description' => $agenda->description,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
                ->all();

            if ($agendaRows !== []) {
                MeetingAgenda::query()->insert($agendaRows);
            }

            return $cloned;
        });
    }

    /**
     * Preview attendance counts before closing a published meeting.
     *
     * @return array{present: int, excused: int, unrecorded: int}
     */
    public function previewClose(Meeting $meeting): array
    {
        $row = DB::table('meeting_participants as mp')
            ->leftJoin('attendances as a', 'a.meeting_participant_id', '=', 'mp.id')
            ->where('mp.meeting_id', $meeting->getKey())
            ->selectRaw('COALESCE(SUM(CASE WHEN a.status = ? THEN 1 ELSE 0 END), 0) as present_count', [AttendanceStatus::Present->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN a.status = ? THEN 1 ELSE 0 END), 0) as excused_count', [AttendanceStatus::Excused->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN a.id IS NULL THEN 1 ELSE 0 END), 0) as unrecorded_count')
            ->first();

        return [
            'present' => (int) ($row->present_count ?? 0),
            'excused' => (int) ($row->excused_count ?? 0),
            'unrecorded' => (int) ($row->unrecorded_count ?? 0),
        ];
    }

    /**
     * Close a published meeting, lock scanner, and record final H/I/TH summary.
     *
     * @return array{present: int, excused: int, absent: int}
     */
    public function close(Meeting $meeting, User $actor): array
    {
        $this->authorizeAdmin($meeting, $actor);

        if ($meeting->status !== MeetingStatus::Published) {
            throw new InvalidArgumentException('Hanya pertemuan berstatus dipublikasikan yang dapat ditutup.');
        }

        return DB::transaction(function () use ($meeting, $actor): array {
            $preview = $this->previewClose($meeting);

            $meeting->update([
                'status' => MeetingStatus::Closed,
                'closed_at' => now(),
            ]);

            $summary = [
                'present' => $preview['present'],
                'excused' => $preview['excused'],
                'absent' => $preview['unrecorded'],
            ];

            $this->auditLogger->log(
                action: AuditAction::MeetingClosed,
                user: $actor,
                meeting: $meeting,
                subject: $meeting,
                meta: $summary,
            );

            return $summary;
        });
    }

    /**
     * Add a missed active participant from master to a published meeting snapshot.
     */
    public function addParticipantToPublished(Meeting $meeting, Participant $participant, User $actor): MeetingParticipant
    {
        $this->authorizeAdmin($meeting, $actor);

        if ($meeting->status !== MeetingStatus::Published) {
            throw new InvalidArgumentException('Peserta hanya dapat ditambahkan ke snapshot saat pertemuan berstatus dipublikasikan.');
        }

        if (! $participant->is_active || $participant->trashed()) {
            throw new InvalidArgumentException('Peserta nonaktif atau terhapus tidak dapat ditambahkan.');
        }

        if (! in_array((int) $participant->group_id, $actor->accessibleGroupIds(), true)) {
            throw new AuthorizationException('Peserta berada di luar lingkup grup Anda.');
        }

        $exists = MeetingParticipant::query()
            ->where('meeting_id', $meeting->getKey())
            ->where('participant_id', $participant->getKey())
            ->exists();

        if ($exists) {
            throw new InvalidArgumentException('Peserta sudah terdaftar pada pertemuan ini.');
        }

        $participant->loadMissing(['group', 'position']);

        return DB::transaction(function () use ($meeting, $participant, $actor): MeetingParticipant {
            $snapshot = MeetingParticipant::query()->create([
                'meeting_id' => $meeting->getKey(),
                'participant_id' => $participant->getKey(),
                'group_id' => $participant->group_id,
                'level' => $participant->position->level,
                'member_code' => $participant->member_code,
                'name' => $participant->name,
                'position_name' => $participant->position->name,
                'group_name' => $participant->group->name,
            ]);

            $this->auditLogger->log(
                action: AuditAction::MeetingParticipantAdded,
                user: $actor,
                meeting: $meeting,
                subject: $snapshot,
                meta: [
                    'participant_id' => $participant->getKey(),
                    'member_code' => $participant->member_code,
                ],
            );

            return $snapshot;
        });
    }

    private function authorizeAdmin(Meeting $meeting, User $actor): void
    {
        if (
            ! $actor->is_active
            || ! $actor->isAdmin()
            || ! in_array((int) $meeting->group_id, $actor->accessibleGroupIds(), true)
        ) {
            throw new AuthorizationException('Anda tidak berhak mengelola pertemuan ini.');
        }
    }
}
