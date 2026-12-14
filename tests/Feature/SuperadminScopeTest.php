<?php

namespace Tests\Feature;

use App\Enums\GroupLevel;
use App\Enums\UserRole;
use App\Models\Group;
use App\Models\Participant;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperadminScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_access_all_groups_while_region_admin_is_isolated(): void
    {
        $daerahA = Group::create([
            'name' => 'Daerah A',
            'level' => GroupLevel::Daerah,
            'is_active' => true,
        ]);
        $daerahB = Group::create([
            'name' => 'Daerah B',
            'level' => GroupLevel::Daerah,
            'is_active' => true,
        ]);

        $posA = Position::create([
            'group_id' => $daerahA->id,
            'name' => 'Ketua',
            'level' => GroupLevel::Daerah,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $posB = Position::create([
            'group_id' => $daerahB->id,
            'name' => 'Ketua',
            'level' => GroupLevel::Daerah,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        Participant::create([
            'group_id' => $daerahA->id,
            'position_id' => $posA->id,
            'member_code' => 'A0000001',
            'name' => 'Peserta A',
            'is_active' => true,
        ]);
        Participant::create([
            'group_id' => $daerahB->id,
            'position_id' => $posB->id,
            'member_code' => 'B0000001',
            'name' => 'Peserta B',
            'is_active' => true,
        ]);

        $adminA = User::create([
            'group_id' => $daerahA->id,
            'name' => 'Admin A',
            'email' => 'admin-a@example.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $superadmin = User::create([
            'group_id' => null,
            'name' => 'Superadmin',
            'email' => 'super@example.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Superadmin,
            'is_active' => true,
        ]);

        $this->actingAs($adminA);
        $this->assertSame(1, Participant::query()->count());
        $this->assertFalse($adminA->can('view', $daerahB));

        $this->actingAs($superadmin);
        $this->assertSame(2, Participant::query()->count());
        $this->assertTrue($superadmin->can('view', $daerahA));
        $this->assertTrue($superadmin->can('view', $daerahB));
    }
}
