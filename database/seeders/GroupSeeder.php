<?php

namespace Database\Seeders;

use App\Enums\GroupLevel;
use App\Models\Group;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class GroupSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $path = database_path('seeders/.data/group.json');

        if (! File::exists($path)) {
            throw new RuntimeException("File seeder grup tidak ditemukan: {$path}");
        }

        $items = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($items)) {
            throw new RuntimeException('Format JSON pada group.json tidak valid.');
        }

        DB::transaction(function () use ($items): void {
            $this->seedNodes($items, null);
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $nodes
     */
    private function seedNodes(array $nodes, ?int $parentId): void
    {
        foreach ($nodes as $node) {
            $group = Group::query()->firstOrCreate(
                [
                    'parent_id' => $parentId,
                    'level' => GroupLevel::from((string) $node['level']),
                    'name' => (string) $node['name'],
                ],
                [
                    'is_active' => true,
                ]
            );

            if (! empty($node['children']) && is_array($node['children'])) {
                $this->seedNodes($node['children'], (int) $group->getKey());
            }
        }
    }
}
