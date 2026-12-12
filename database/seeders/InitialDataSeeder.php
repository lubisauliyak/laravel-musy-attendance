<?php

namespace Database\Seeders;

use App\Enums\GroupLevel;
use App\Enums\UserRole;
use App\Models\Group;
use App\Models\MeetingType;
use App\Models\Participant;
use App\Models\Position;
use App\Models\Scopes\GroupScope;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

// CARA MENJALANKAN INITIAL SAJA:
// php artisan db:seed --class=InitialDataSeeder

class InitialDataSeeder extends Seeder
{
    public function run(?string $path = null): void
    {
        $filePath = $path ?? database_path('seeders/.example/initial.json');

        if (! File::exists($filePath)) {
            throw new RuntimeException("File seeder tidak ditemukan: {$filePath}");
        }

        $payload = json_decode(File::get($filePath), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($payload)) {
            throw new RuntimeException('Format JSON seeder tidak valid.');
        }

        DB::transaction(function () use ($payload): void {
            $groups = $payload['groups'] ?? [];
            $positions = $payload['positions'] ?? [];
            $participants = $payload['participants'] ?? [];
            $users = $payload['users'] ?? [];
            $meetingTypes = $payload['meeting_types'] ?? [];

            if (! is_array($groups) || ! is_array($positions) || ! is_array($participants) || ! is_array($users) || ! is_array($meetingTypes)) {
                throw new RuntimeException('Struktur groups/positions/participants/users/meeting_types pada JSON harus berupa array.');
            }

            $this->seedGroups($groups, null);
            $defaultDaerahGroup = $this->resolveDefaultDaerahGroup($groups);

            $this->seedPositions($positions, $defaultDaerahGroup);
            $this->seedParticipants($participants, $defaultDaerahGroup);
            $this->seedUsers($users, $defaultDaerahGroup);
            $this->seedMeetingTypes($meetingTypes, $defaultDaerahGroup);
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     */
    private function seedGroups(array $nodes, ?int $parentId): void
    {
        foreach ($nodes as $node) {
            $group = Group::query()->firstOrCreate(
                [
                    'parent_id' => $parentId,
                    'level' => GroupLevel::from((string) $node['level']),
                    'name' => trim((string) $node['name']),
                ],
                [
                    'is_active' => (bool) ($node['is_active'] ?? true),
                ]
            );

            if (! empty($node['children']) && is_array($node['children'])) {
                $this->seedGroups($node['children'], (int) $group->getKey());
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $groups
     */
    private function resolveDefaultDaerahGroup(array $groups): ?Group
    {
        foreach ($groups as $node) {
            if (($node['level'] ?? null) === GroupLevel::Daerah->value) {
                return Group::query()
                    ->where('level', GroupLevel::Daerah)
                    ->where('name', trim((string) $node['name']))
                    ->first();
            }
        }

        return Group::query()
            ->where('level', GroupLevel::Daerah)
            ->orderBy('id')
            ->first();
    }

    /**
     * @param  array<int, array<string, mixed>>  $positions
     */
    private function seedPositions(array $positions, ?Group $defaultDaerahGroup): void
    {
        foreach ($positions as $index => $item) {
            $groupName = trim((string) ($item['group'] ?? ''));

            if ($groupName !== '') {
                $groupLevel = GroupLevel::from((string) ($item['group_level'] ?? GroupLevel::Daerah->value));
                $group = Group::query()
                    ->where('name', $groupName)
                    ->where('level', $groupLevel)
                    ->first();

                if ($group === null) {
                    throw new RuntimeException("Grup '{$groupName}' ({$groupLevel->value}) tidak ditemukan pada baris dapukan #{$index}.");
                }
            } else {
                $group = $defaultDaerahGroup;
            }

            if ($group === null) {
                throw new RuntimeException("Grup default daerah tidak ditemukan untuk baris dapukan #{$index}.");
            }

            Position::withoutGlobalScope(GroupScope::class)->firstOrCreate(
                [
                    'group_id' => $group->getKey(),
                    'name' => trim((string) $item['name']),
                    'level' => GroupLevel::from((string) $item['level']),
                ],
                [
                    'is_active' => (bool) ($item['is_active'] ?? true),
                ]
            );
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $participants
     */
    private function seedParticipants(array $participants, ?Group $defaultDaerahGroup): void
    {
        $seen = [];

        foreach ($participants as $index => $item) {
            $name = trim((string) ($item['name'] ?? ''));
            $groupName = trim((string) ($item['group'] ?? ''));
            $groupLevel = GroupLevel::from((string) ($item['group_level'] ?? GroupLevel::Daerah->value));
            $positionName = trim((string) ($item['position'] ?? ''));
            $positionLevel = GroupLevel::from((string) ($item['position_level'] ?? $groupLevel->value));

            $group = Group::query()
                ->where('name', $groupName)
                ->where('level', $groupLevel)
                ->first();

            if ($group === null) {
                throw new RuntimeException("Grup '{$groupName}' ({$groupLevel->value}) tidak ditemukan pada baris peserta #{$index}.");
            }

            $positionGroupIds = array_values(array_unique(array_filter([
                (int) $group->getKey(),
                $group->parent_id ? (int) $group->parent_id : null,
                $defaultDaerahGroup ? (int) $defaultDaerahGroup->getKey() : null,
            ])));

            $position = Position::withoutGlobalScope(GroupScope::class)
                ->whereIn('group_id', $positionGroupIds)
                ->where('name', $positionName)
                ->where('level', $positionLevel)
                ->first();

            if ($position === null) {
                throw new RuntimeException("Dapukan '{$positionName}' ({$positionLevel->value}) tidak ditemukan pada baris peserta #{$index}.");
            }

            $dedupKey = mb_strtolower($name).'|'.$group->getKey().'|'.$position->getKey();

            if (isset($seen[$dedupKey])) {
                throw new RuntimeException("Duplikat peserta '{$name}' pada grup '{$groupName}' dan dapukan '{$positionName}'.");
            }

            $seen[$dedupKey] = true;

            $exists = Participant::withoutGlobalScope(GroupScope::class)
                ->where('name', $name)
                ->where('group_id', $group->getKey())
                ->where('position_id', $position->getKey())
                ->exists();

            if ($exists) {
                continue;
            }

            Participant::query()->create([
                'group_id' => $group->getKey(),
                'position_id' => $position->getKey(),
                'name' => $name,
                'is_active' => (bool) ($item['is_active'] ?? true),
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $users
     */
    private function seedUsers(array $users, ?Group $defaultDaerahGroup): void
    {
        foreach ($users as $index => $item) {
            $email = trim((string) ($item['email'] ?? ''));
            $name = trim((string) ($item['name'] ?? ''));

            if ($email === '' || $name === '') {
                throw new RuntimeException("Nama dan email wajib diisi pada baris user #{$index}.");
            }

            $groupName = trim((string) ($item['group'] ?? ''));

            if ($groupName !== '') {
                $groupLevel = GroupLevel::from((string) ($item['group_level'] ?? GroupLevel::Daerah->value));
                $group = Group::query()
                    ->where('name', $groupName)
                    ->where('level', $groupLevel)
                    ->first();

                if ($group === null) {
                    throw new RuntimeException("Grup '{$groupName}' ({$groupLevel->value}) tidak ditemukan pada baris user #{$index}.");
                }
            } else {
                $group = $defaultDaerahGroup;
            }

            if ($group === null) {
                throw new RuntimeException("Grup default daerah tidak ditemukan untuk baris user #{$index}.");
            }

            User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make((string) ($item['password'] ?? 'GantiPasswordIni!')),
                    'role' => UserRole::from((string) ($item['role'] ?? UserRole::Admin->value)),
                    'group_id' => $group->getKey(),
                    'is_active' => (bool) ($item['is_active'] ?? true),
                ]
            );
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $meetingTypes
     */
    private function seedMeetingTypes(array $meetingTypes, ?Group $defaultDaerahGroup): void
    {
        foreach ($meetingTypes as $index => $item) {
            $name = trim((string) ($item['name'] ?? ''));

            if ($name === '') {
                throw new RuntimeException("Nama Jenis Musy wajib diisi pada baris #{$index}.");
            }

            $groupName = trim((string) ($item['group'] ?? ''));

            if ($groupName !== '') {
                $groupLevel = GroupLevel::from((string) ($item['group_level'] ?? GroupLevel::Daerah->value));
                $group = Group::query()
                    ->where('name', $groupName)
                    ->where('level', $groupLevel)
                    ->first();

                if ($group === null) {
                    throw new RuntimeException("Grup '{$groupName}' ({$groupLevel->value}) tidak ditemukan pada baris Jenis Musy #{$index}.");
                }
            } else {
                $group = $defaultDaerahGroup;
            }

            if ($group === null) {
                throw new RuntimeException("Grup default daerah tidak ditemukan untuk baris Jenis Musy #{$index}.");
            }

            $meetingType = MeetingType::withoutGlobalScope(GroupScope::class)->firstOrCreate(
                [
                    'group_id' => $group->getKey(),
                    'name' => $name,
                ],
                [
                    'default_title' => isset($item['default_title']) ? trim((string) $item['default_title']) : null,
                    'is_active' => (bool) ($item['is_active'] ?? true),
                ]
            );

            $participantItems = $item['participants'] ?? [];

            if (! is_array($participantItems) || $participantItems === []) {
                continue;
            }

            $participantIds = [];

            foreach ($participantItems as $participantName) {
                $resolvedName = is_array($participantName)
                    ? trim((string) ($participantName['name'] ?? ''))
                    : trim((string) $participantName);

                if ($resolvedName === '') {
                    continue;
                }

                $participant = Participant::withoutGlobalScope(GroupScope::class)
                    ->where('group_id', $group->getKey())
                    ->where('name', $resolvedName)
                    ->first();

                if ($participant !== null) {
                    $participantIds[] = $participant->getKey();
                }
            }

            if ($participantIds !== []) {
                $meetingType->participants()->syncWithoutDetaching($participantIds);
            }
        }
    }
}
