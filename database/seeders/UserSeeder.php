<?php

namespace Database\Seeders;

use App\Enums\GroupLevel;
use App\Enums\UserRole;
use App\Models\Group;
use App\Models\Scopes\GroupScope;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(?string $path = null): void
    {
        $filePath = $path ?? database_path('seeders/.data/user.json');

        if (! File::exists($filePath)) {
            throw new RuntimeException("File seeder user tidak ditemukan: {$filePath}");
        }

        $items = json_decode(File::get($filePath), true, 512, JSON_THROW_ON_ERROR);

        if (! is_array($items)) {
            throw new RuntimeException('Format JSON pada user.json tidak valid.');
        }

        DB::transaction(function () use ($items): void {
            foreach ($items as $index => $item) {
                $groupName = trim((string) ($item['group'] ?? ''));
                $groupLevel = GroupLevel::from((string) ($item['group_level'] ?? GroupLevel::Daerah->value));

                $group = Group::query()
                    ->where('name', $groupName)
                    ->where('level', $groupLevel)
                    ->first();

                if ($group === null) {
                    throw new RuntimeException("Grup '{$groupName}' ({$groupLevel->value}) tidak ditemukan pada baris user #{$index}.");
                }

                User::withoutGlobalScope(GroupScope::class)->firstOrCreate(
                    ['email' => trim((string) $item['email'])],
                    [
                        'group_id' => $group->getKey(),
                        'name' => trim((string) $item['name']),
                        'password' => Hash::make((string) $item['password']),
                        'role' => UserRole::from((string) $item['role']),
                        'is_active' => (bool) ($item['is_active'] ?? true),
                    ]
                );
            }
        });
    }
}
