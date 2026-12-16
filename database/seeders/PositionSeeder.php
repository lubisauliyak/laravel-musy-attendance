<?php

namespace Database\Seeders;

use App\Enums\GroupLevel;
use App\Models\Group;
use App\Models\Position;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class PositionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $path = database_path('seeders/.data/position.json');

        if (! File::exists($path)) {
            throw new RuntimeException("File seeder dapukan tidak ditemukan: {$path}");
        }

        $items = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($items)) {
            throw new RuntimeException('Format JSON pada position.json tidak valid.');
        }

        $daerah = Group::query()
            ->where('level', GroupLevel::Daerah)
            ->orderBy('id')
            ->first();

        if ($daerah === null) {
            throw new RuntimeException('Grup level daerah belum tersedia. Jalankan GroupSeeder terlebih dahulu.');
        }

        DB::transaction(function () use ($items, $daerah): void {
            foreach ($items as $item) {
                $name = trim((string) ($item['name'] ?? ''));
                $level = GroupLevel::from((string) ($item['level'] ?? ''));
                $sortOrder = (int) ($item['sort_order'] ?? 0);

                if ($name === '') {
                    continue;
                }

                Position::query()->firstOrCreate(
                    [
                        'group_id' => $daerah->getKey(),
                        'level' => $level,
                        'name' => $name,
                    ],
                    [
                        'sort_order' => $sortOrder,
                    ]
                );
            }
        });
    }
}
