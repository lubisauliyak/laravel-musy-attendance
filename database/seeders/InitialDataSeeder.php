<?php

namespace Database\Seeders;

use App\Enums\GroupLevel;
use App\Models\Group;
use App\Models\Participant;
use App\Models\Position;
use App\Models\Scopes\GroupScope;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

// CARA MENJALANKAN INITIAL SAJA:
// php artisan db:seed --class=InitialDataSeeder

class InitialDataSeeder extends Seeder
{
    public function run(?string $path = null): void
    {
        $filePath = $path ?? database_path('seeders/.example/initial.json');

        if (!File::exists($filePath)) {
            throw new RuntimeException("File seeder tidak ditemukan: {$filePath}");
        }

        $payload = json_decode(File::get($filePath), true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($payload)) {
            throw new RuntimeException('Format JSON seeder tidak valid.');
        }

        DB::transaction(function () use ($payload): void {
            $groups = $payload['groups'] ?? [];
            $positions = $payload['positions'] ?? [];
            $participants = $payload['participants'] ?? [];

            if (!is_array($groups) || !is_array($positions) || !is_array($participants)) {
                throw new RuntimeException('Struktur groups/positions/participants pada JSON harus berupa array.');
            }

            $this->seedGroups($groups, null);
            $this->seedPositions($positions);
            $this->seedParticipants($participants);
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

            if (!empty($node['children']) && is_array($node['children'])) {
                $this->seedGroups($node['children'], (int) $group->getKey());
            }
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $positions
     */
    private function seedPositions(array $positions): void
    {
        foreach ($positions as $item) {
            Position::query()->firstOrCreate(
                [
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
    private function seedParticipants(array $participants): void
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

            $position = Position::query()
                ->where('name', $positionName)
                ->where('level', $positionLevel)
                ->first();

            if ($position === null) {
                throw new RuntimeException("Dapukan '{$positionName}' ({$positionLevel->value}) tidak ditemukan pada baris peserta #{$index}.");
            }

            $dedupKey = mb_strtolower($name) . '|' . $group->getKey() . '|' . $position->getKey();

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
}
