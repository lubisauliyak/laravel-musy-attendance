<?php

namespace Tests\Feature;

use App\Enums\MeetingStatus;
use App\Models\Group;
use App\Models\Meeting;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class ModelInvariantsAndPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_participant_generates_immutable_eight_char_member_code(): void
    {
        $first = Participant::factory()->create();
        $second = Participant::factory()->create();

        $this->assertSame(8, strlen($first->member_code));
        $this->assertSame(8, strlen($second->member_code));
        $this->assertNotSame($first->member_code, $second->member_code);

        $this->expectException(LogicException::class);
        $first->member_code = 'NEWCODE1';
        $first->save();
    }

    public function test_meeting_generates_ulid_uid_on_create(): void
    {
        $meeting = Meeting::factory()->create();

        $this->assertSame(26, strlen($meeting->uid));
        $this->assertSame(MeetingStatus::Draft, $meeting->status);
    }

    public function test_meeting_policy_allows_delete_only_for_draft(): void
    {
        $group = Group::factory()->daerah()->create();
        $admin = User::factory()->admin()->create(['group_id' => $group->getKey()]);

        $draft = Meeting::factory()->create(['group_id' => $group->getKey(), 'created_by' => $admin->getKey()]);
        $published = Meeting::factory()->published()->create(['group_id' => $group->getKey(), 'created_by' => $admin->getKey()]);
        $closed = Meeting::factory()->closed()->create(['group_id' => $group->getKey(), 'created_by' => $admin->getKey()]);

        $this->assertTrue($admin->can('delete', $draft));
        $this->assertFalse($admin->can('delete', $published));
        $this->assertFalse($admin->can('delete', $closed));
    }
}
