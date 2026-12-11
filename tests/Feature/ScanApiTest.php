<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Meeting;
use App\Models\MeetingParticipant;
use App\Models\MeetingType;
use App\Models\Participant;
use App\Models\Position;
use App\Models\User;
use App\Services\MeetingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ScanApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_scanner_can_list_published_meetings_and_fetch_participants_api(): void
    {
        $group = Group::factory()->daerah()->create(['name' => 'DAERAH TEST']);
        $position = Position::factory()->create(['name' => 'Ketua']);
        $admin = User::factory()->admin()->create(['group_id' => $group->getKey()]);
        $scanner = User::factory()->scanner()->create(['group_id' => $group->getKey()]);
        $meetingType = MeetingType::factory()->create(['group_id' => $group->getKey()]);

        $participant = Participant::factory()->create([
            'group_id' => $group->getKey(),
            'position_id' => $position->getKey(),
            'name' => 'Budi Santoso',
        ]);
        $meetingType->participants()->attach([$participant->getKey()]);

        $meeting = Meeting::factory()->create([
            'group_id' => $group->getKey(),
            'meeting_type_id' => $meetingType->getKey(),
            'title' => 'Musy Daerah Test',
            'created_by' => $admin->getKey(),
        ]);
        app(MeetingService::class)->publish($meeting, $admin);
        $meeting->refresh();

        $this->actingAs($scanner);

        $this->get('/scan')->assertOk()->assertSee('Musy Daerah Test');
        $this->get("/scan/{$meeting->uid}")->assertOk()->assertSee('Musy Daerah Test');

        $this->getJson("/api/meetings/{$meeting->uid}/participants?q=Budi")
            ->assertOk()
            ->assertJsonCount(1, 'participants')
            ->assertJsonPath('participants.0.name', 'Budi Santoso');
    }

    public function test_scanner_can_record_attendance_via_api_and_rejects_unknown_qr(): void
    {
        $group = Group::factory()->daerah()->create();
        $position = Position::factory()->create();
        $admin = User::factory()->admin()->create(['group_id' => $group->getKey()]);
        $scanner = User::factory()->scanner()->create(['group_id' => $group->getKey()]);
        $meetingType = MeetingType::factory()->create(['group_id' => $group->getKey()]);

        $participant = Participant::factory()->create([
            'group_id' => $group->getKey(),
            'position_id' => $position->getKey(),
            'name' => 'Siti Aminah',
        ]);
        $meetingType->participants()->attach([$participant->getKey()]);

        $meeting = Meeting::factory()->create([
            'group_id' => $group->getKey(),
            'meeting_type_id' => $meetingType->getKey(),
            'created_by' => $admin->getKey(),
        ]);
        app(MeetingService::class)->publish($meeting, $admin);
        $meeting->refresh();

        $snapshot = MeetingParticipant::query()->where('meeting_id', $meeting->getKey())->firstOrFail();

        $this->actingAs($scanner);

        $this->postJson("/api/meetings/{$meeting->uid}/attendances", [
            'client_uuid' => (string) Str::uuid(),
            'status' => 'present',
            'source' => 'qr',
            'member_code' => $participant->member_code,
        ])
            ->assertOk()
            ->assertJsonPath('outcome', 'created')
            ->assertJsonPath('message', 'Sugeng rawuh, Siti Aminah');

        $this->postJson("/api/meetings/{$meeting->uid}/attendances", [
            'client_uuid' => (string) Str::uuid(),
            'status' => 'excused',
            'source' => 'manual',
            'meeting_participant_id' => $snapshot->getKey(),
            'represented_by' => 'diwakili Ibu Y',
        ])
            ->assertOk()
            ->assertJsonPath('outcome', 'changed')
            ->assertJsonPath('attendance.represented_by', 'diwakili Ibu Y');

        $this->postJson("/api/meetings/{$meeting->uid}/attendances", [
            'client_uuid' => (string) Str::uuid(),
            'status' => 'present',
            'source' => 'qr',
            'member_code' => 'XXXX0000',
        ])
            ->assertStatus(422)
            ->assertJsonPath('outcome', 'rejected')
            ->assertJsonPath('reason', 'unknown_code');
    }
}
