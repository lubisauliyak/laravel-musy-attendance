<?php

namespace Database\Seeders;

use App\Enums\GroupLevel;
use App\Models\Group;
use App\Models\Participant;
use App\Models\Position;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class ParticipantSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $path = database_path('seeders/.data/participant.json');

        if (! File::exists($path)) {
            throw new RuntimeException("File seeder peserta tidak ditemukan: {$path}");
        }

        $items = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($items)) {
            throw new RuntimeException('Format JSON pada participant.json tidak valid.');
        }

        $groupsByKey = Group::query()
            ->get(['id', 'name', 'level'])
            ->keyBy(fn (Group $g): string => $g->level->value.'|'.$g->name);

        $positionsByKey = Position::query()
            ->get(['id', 'name', 'level'])
            ->keyBy(fn (Position $p): string => $p->level->value.'|'.$p->name);

        DB::transaction(function () use ($items, $groupsByKey, $positionsByKey): void {
            foreach ($items as $item) {
                $name = trim((string) ($item['name'] ?? ''));
                $groupName = trim((string) ($item['group'] ?? ''));
                $groupLevel = GroupLevel::from((string) ($item['group_level'] ?? ''))->value;
                $positionName = trim((string) ($item['position'] ?? ''));
                $positionLevel = GroupLevel::from((string) ($item['position_level'] ?? ''))->value;
                $isActive = (bool) ($item['is_active'] ?? true);

                if ($name === '') {
                    continue;
                }

                $group = $groupsByKey->get($groupLevel.'|'.$groupName);
                if ($group === null) {
                    throw new RuntimeException("Grup tidak ditemukan untuk peserta '{$name}': {$groupName} ({$groupLevel})");
                }

                $position = $positionsByKey->get($positionLevel.'|'.$positionName);
                if ($position === null) {
                    throw new RuntimeException("Dapukan tidak ditemukan untuk peserta '{$name}': {$positionName} ({$positionLevel})");
                }

                Participant::query()->firstOrCreate(
                    [
                        'group_id' => $group->getKey(),
                        'position_id' => $position->getKey(),
                        'name' => $name,
                    ],
                    [
                        'is_active' => $isActive,
                    ]
                );
            }
        });
    }
}
