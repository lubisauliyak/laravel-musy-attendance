<?php

namespace App\Services;

use App\Models\MeetingType;
use App\Models\Participant;
use App\Models\Scopes\GroupScope;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MeetingTypeService
{
    /**
     * Build a preview summary before saving selected participants.
     *
     * @param  list<int|string>  $participantIds
     * @return array{
     *     total_selected: int,
     *     active_count: int,
     *     inactive_excluded_count: int,
     *     by_group: array<string, int>,
     *     by_position: array<string, int>
     * }
     */
    public function buildSelectionSummary(MeetingType $meetingType, array $participantIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $participantIds)));

        if ($ids === []) {
            return [
                'total_selected' => 0,
                'active_count' => 0,
                'inactive_excluded_count' => 0,
                'by_group' => [],
                'by_position' => [],
            ];
        }

        $participants = Participant::withoutGlobalScope(GroupScope::class)
            ->with(['group:id,name', 'position:id,name'])
            ->whereIn('id', $ids)
            ->get();

        $byGroup = [];
        $byPosition = [];
        $activeCount = 0;
        $inactiveCount = 0;

        foreach ($participants as $participant) {
            if (! $participant->is_active) {
                $inactiveCount++;

                continue;
            }

            $activeCount++;

            $groupName = $participant->group?->name ?? '-';
            $positionName = $participant->position?->name ?? '-';

            $byGroup[$groupName] = ($byGroup[$groupName] ?? 0) + 1;
            $byPosition[$positionName] = ($byPosition[$positionName] ?? 0) + 1;
        }

        return [
            'total_selected' => $participants->count(),
            'active_count' => $activeCount,
            'inactive_excluded_count' => $inactiveCount,
            'by_group' => $byGroup,
            'by_position' => $byPosition,
        ];
    }

    /**
     * Replace participants on a MeetingType inside a single transaction.
     *
     * @param  list<int|string>  $participantIds
     * @return array{
     *     total_selected: int,
     *     active_count: int,
     *     inactive_excluded_count: int,
     *     by_group: array<string, int>,
     *     by_position: array<string, int>
     * }
     */
    public function syncParticipants(MeetingType $meetingType, array $participantIds, User $actor): array
    {
        $accessibleGroupIds = $actor->accessibleGroupIds();

        if (! $actor->is_active || ! $actor->isAdmin() || ! in_array((int) $meetingType->group_id, $accessibleGroupIds, true)) {
            throw new AuthorizationException('Anda tidak berhak mengubah Jenis Musy ini.');
        }

        $ids = array_values(array_unique(array_map('intval', $participantIds)));

        if ($ids !== []) {
            $outsideScopeExists = Participant::withoutGlobalScope(GroupScope::class)
                ->whereIn('id', $ids)
                ->whereNotIn('group_id', $accessibleGroupIds)
                ->exists();

            if ($outsideScopeExists) {
                throw new InvalidArgumentException('Terdapat peserta di luar lingkup grup Anda.');
            }
        }

        $summary = $this->buildSelectionSummary($meetingType, $ids);

        DB::transaction(function () use ($meetingType, $ids): void {
            DB::table('meeting_type_participant')
                ->where('meeting_type_id', $meetingType->getKey())
                ->delete();

            if ($ids === []) {
                return;
            }

            $rows = array_map(
                static fn (int $participantId): array => [
                    'meeting_type_id' => $meetingType->getKey(),
                    'participant_id' => $participantId,
                ],
                $ids
            );

            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('meeting_type_participant')->insertOrIgnore($chunk);
            }
        });

        return $summary;
    }

    /**
     * Attach additional participants to a MeetingType inside a single transaction.
     *
     * @param  list<int|string>  $participantIds
     * @return array{
     *     total_selected: int,
     *     active_count: int,
     *     inactive_excluded_count: int,
     *     by_group: array<string, int>,
     *     by_position: array<string, int>
     * }
     */
    public function attachParticipants(MeetingType $meetingType, array $participantIds, User $actor): array
    {
        $accessibleGroupIds = $actor->accessibleGroupIds();

        if (! $actor->is_active || ! $actor->isAdmin() || ! in_array((int) $meetingType->group_id, $accessibleGroupIds, true)) {
            throw new AuthorizationException('Anda tidak berhak mengubah Jenis Musy ini.');
        }

        $ids = array_values(array_unique(array_map('intval', $participantIds)));

        if ($ids !== []) {
            $outsideScopeExists = Participant::withoutGlobalScope(GroupScope::class)
                ->whereIn('id', $ids)
                ->whereNotIn('group_id', $accessibleGroupIds)
                ->exists();

            if ($outsideScopeExists) {
                throw new InvalidArgumentException('Terdapat peserta di luar lingkup grup Anda.');
            }
        }

        $summary = $this->buildSelectionSummary($meetingType, $ids);

        DB::transaction(function () use ($meetingType, $ids): void {
            if ($ids === []) {
                return;
            }

            $rows = array_map(
                static fn (int $participantId): array => [
                    'meeting_type_id' => $meetingType->getKey(),
                    'participant_id' => $participantId,
                ],
                $ids
            );

            foreach (array_chunk($rows, 500) as $chunk) {
                DB::table('meeting_type_participant')->insertOrIgnore($chunk);
            }
        });

        return $summary;
    }
}
