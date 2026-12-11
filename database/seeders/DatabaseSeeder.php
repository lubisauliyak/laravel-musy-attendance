<?php

namespace Database\Seeders;

use App\Enums\GroupLevel;
use App\Enums\UserRole;
use App\Models\Group;
use App\Models\Scopes\GroupScope;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(GroupSeeder::class);

        $daerah = Group::query()
            ->where('level', GroupLevel::Daerah)
            ->where('name', 'SIDOARJO TENGAH')
            ->firstOrFail();

        User::withoutGlobalScope(GroupScope::class)->firstOrCreate(
            ['email' => 'admin@musy.test'],
            [
                'group_id' => $daerah->getKey(),
                'name' => 'Admin Daerah',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'is_active' => true,
            ]
        );

        User::withoutGlobalScope(GroupScope::class)->firstOrCreate(
            ['email' => 'scanner@musy.test'],
            [
                'group_id' => $daerah->getKey(),
                'name' => 'Petugas Presensi',
                'password' => Hash::make('password'),
                'role' => UserRole::Scanner,
                'is_active' => true,
            ]
        );
    }
}
