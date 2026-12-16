<?php

namespace Tests\Feature;

use App\Enums\GroupLevel;
use App\Enums\MeetingStatus;
use App\Enums\UserRole;
use App\Models\Group;
use App\Models\Meeting;
use App\Models\MeetingType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupCalendarSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_scanner_do_not_see_draft_meetings_or_admin_mode(): void
    {
        $group = Group::query()->create(['level' => GroupLevel::Daerah, 'name' => 'Daerah A', 'is_calendar_public' => true]);
        $admin = User::factory()->create(['group_id' => $group->id, 'role' => UserRole::Admin, 'is_active' => true]);
        $scanner = User::factory()->create(['group_id' => $group->id, 'role' => UserRole::Scanner, 'is_active' => true]);
        $superadmin = User::factory()->create(['group_id' => null, 'role' => UserRole::Superadmin, 'is_active' => true]);

        $mt = MeetingType::query()->create(['group_id' => $group->id, 'name' => 'Musy Daerah']);

        Meeting::query()->create([
            'group_id' => $group->id,
            'meeting_type_id' => $mt->id,
            'title' => 'Rapat Published',
            'starts_at' => now(),
            'status' => MeetingStatus::Published,
            'minutes' => 'Notulensi Rahasia',
            'created_by' => $admin->id,
        ]);

        Meeting::query()->create([
            'group_id' => $group->id,
            'meeting_type_id' => $mt->id,
            'title' => 'Rapat Draft Rahasia',
            'starts_at' => now()->addDay(),
            'status' => MeetingStatus::Draft,
            'created_by' => $admin->id,
        ]);

        // Guest
        $this->get(route('calendar.show', $group))
            ->assertOk()
            ->assertSee('Mode Preview Dasar')
            ->assertSee('Rapat Published')
            ->assertDontSee('Mode Admin')
            ->assertDontSee('Rapat Draft Rahasia')
            ->assertDontSee('Notulensi Rahasia');

        // Scanner
        $this->actingAs($scanner)
            ->get(route('calendar.show', $group))
            ->assertOk()
            ->assertSee('Mode Preview Dasar')
            ->assertSee('Rapat Published')
            ->assertDontSee('Mode Admin')
            ->assertDontSee('Rapat Draft Rahasia')
            ->assertDontSee('Notulensi Rahasia');

        // Admin
        $this->actingAs($admin)
            ->get(route('calendar.show', $group))
            ->assertOk()
            ->assertSee('Mode Admin')
            ->assertSee('Rapat Draft Rahasia')
            ->assertSee('Notulensi Rahasia');

        // Superadmin
        $this->actingAs($superadmin)
            ->get(route('calendar.show', $group))
            ->assertOk()
            ->assertSee('Mode Admin')
            ->assertSee('Rapat Draft Rahasia');
    }
}
