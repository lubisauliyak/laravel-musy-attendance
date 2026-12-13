<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\MeetingType;
use App\Models\Participant;
use App\Models\Position;
use App\Models\User;
use App\Services\MeetingTypeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class MeetingTypeServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_and_summary_500_participants_without_duplicates(): void
    {
        $group = Group::factory()->daerah()->create(['name' => 'SIDOARJO TENGAH']);
        $position = Position::factory()->create(['name' => 'Pengurus']);
        $admin = User::factory()->admin()->create(['group_id' => $group->getKey()]);
        $meetingType = MeetingType::factory()->create(['group_id' => $group->getKey()]);

        $active = Participant::factory()->count(500)->create([
            'group_id' => $group->getKey(),
            'position_id' => $position->getKey(),
        ]);
        $inactive = Participant::factory()->inactive()->count(3)->create([
            'group_id' => $group->getKey(),
            'position_id' => $position->getKey(),
        ]);

        $ids = $active->pluck('id')->merge($inactive->pluck('id'))->all();
        $service = new MeetingTypeService;

        $summary = $service->syncParticipants($meetingType, $ids, $admin);

        $this->assertSame(503, $summary['total_selected']);
        $this->assertSame(500, $summary['active_count']);
        $this->assertSame(3, $summary['inactive_excluded_count']);
        $this->assertSame(['SIDOARJO TENGAH' => 500], $summary['by_group']);
        $this->assertSame(['Pengurus' => 500], $summary['by_position']);
        $this->assertSame(503, $meetingType->participants()->count());

        // New participant created later must not auto-join existing MeetingType
        $newParticipant = Participant::factory()->create([
            'group_id' => $group->getKey(),
            'position_id' => $position->getKey(),
        ]);

        $this->assertFalse(
            $meetingType->participants()->where('participants.id', $newParticipant->getKey())->exists()
        );
    }

    public function test_sync_rejects_participants_outside_group_scope(): void
    {
        $groupA = Group::factory()->daerah()->create();
        $groupB = Group::factory()->daerah()->create();
        $position = Position::factory()->create();

        $adminA = User::factory()->admin()->create(['group_id' => $groupA->getKey()]);
        $meetingTypeA = MeetingType::factory()->create(['group_id' => $groupA->getKey()]);
        $participantB = Participant::factory()->create([
            'group_id' => $groupB->getKey(),
            'position_id' => $position->getKey(),
        ]);

        $this->expectException(InvalidArgumentException::class);

        (new MeetingTypeService)->syncParticipants($meetingTypeA, [$participantB->getKey()], $adminA);
    }

    public function test_admin_can_access_meeting_types_and_participant_selection_page(): void
    {
        $group = Group::factory()->daerah()->create();
        $admin = User::factory()->admin()->create(['group_id' => $group->getKey()]);
        $meetingType = MeetingType::factory()->create(['group_id' => $group->getKey()]);

        $this->actingAs($admin);
        $this->get('/admin/meeting-types')->assertOk();
        $this->get("/admin/meeting-types/{$meetingType->getRouteKey()}/participants")->assertOk();
    }
}
