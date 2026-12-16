<?php

namespace Tests\Feature;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Enums\GroupLevel;
use App\Enums\MeetingStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Group;
use App\Models\Meeting;
use App\Models\MeetingParticipant;
use App\Models\MeetingType;
use App\Models\Participant;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StructuredDelegateTest extends TestCase
{
    use RefreshDatabase;

    public function test_records_structured_delegate_and_displays_on_api_and_live(): void
    {
        $group = Group::query()->create(['level' => GroupLevel::Daerah, 'name' => 'Daerah A']);
        $pos = Position::query()->create(['group_id' => $group->id, 'level' => GroupLevel::Daerah, 'name' => 'Ketua', 'sort_order' => 1]);
        $scanner = User::factory()->create(['group_id' => $group->id, 'role' => UserRole::Scanner, 'is_active' => true]);

        $p1 = Participant::query()->create(['group_id' => $group->id, 'position_id' => $pos->id, 'name' => 'Ahmad', 'is_active' => true]);
        $p2 = Participant::query()->create(['group_id' => $group->id, 'position_id' => $pos->id, 'name' => 'Budi', 'is_active' => true]);

        $mt = MeetingType::query()->create(['group_id' => $group->id, 'name' => 'Musy Daerah']);
        $meeting = Meeting::query()->create([
            'group_id' => $group->id,
            'meeting_type_id' => $mt->id,
            'title' => 'Musyawarah Uji',
            'starts_at' => now(),
            'status' => MeetingStatus::Published,
            'created_by' => $scanner->id,
        ]);

        $mp1 = MeetingParticipant::query()->create([
            'meeting_id' => $meeting->id,
            'participant_id' => $p1->id,
            'group_id' => $group->id,
            'level' => GroupLevel::Daerah->value,
            'member_code' => $p1->member_code,
            'name' => $p1->name,
            'position_name' => $pos->name,
            'group_name' => $group->name,
        ]);
        $mp2 = MeetingParticipant::query()->create([
            'meeting_id' => $meeting->id,
            'participant_id' => $p2->id,
            'group_id' => $group->id,
            'level' => GroupLevel::Daerah->value,
            'member_code' => $p2->member_code,
            'name' => $p2->name,
            'position_name' => $pos->name,
            'group_name' => $group->name,
        ]);

        $this->actingAs($scanner)
            ->postJson(route('api.meetings.attendances', $meeting), [
                'client_uuid' => (string) Str::uuid(),
                'status' => AttendanceStatus::Present->value,
                'source' => AttendanceSource::Manual->value,
                'meeting_participant_id' => $mp1->id,
                'represented_participant_id' => $mp2->id,
            ])
            ->assertOk()
            ->assertJsonPath('attendance.represented_participant_id', $mp2->id)
            ->assertJsonPath('attendance.delegate_label', 'Budi (Ketua)');

        $this->actingAs($scanner)
            ->getJson(route('api.meetings.participants', $meeting))
            ->assertOk()
            ->assertJsonFragment([
                'id' => $mp1->id,
                'represented_participant_id' => $mp2->id,
                'delegate_label' => 'Budi (Ketua)',
            ]);

        $this->actingAs($scanner)
            ->get(route('meetings.live', $meeting))
            ->assertOk()
            ->assertSee('Budi (Ketua)');
    }

    public function test_rejects_self_or_cross_meeting_delegate(): void
    {
        $group = Group::query()->create(['level' => GroupLevel::Daerah, 'name' => 'Daerah A']);
        $pos = Position::query()->create(['group_id' => $group->id, 'level' => GroupLevel::Daerah, 'name' => 'Ketua', 'sort_order' => 1]);
        $scanner = User::factory()->create(['group_id' => $group->id, 'role' => UserRole::Scanner, 'is_active' => true]);

        $p1 = Participant::query()->create(['group_id' => $group->id, 'position_id' => $pos->id, 'name' => 'Ahmad', 'is_active' => true]);
        $mt = MeetingType::query()->create(['group_id' => $group->id, 'name' => 'Musy Daerah']);
        $meeting = Meeting::query()->create([
            'group_id' => $group->id,
            'meeting_type_id' => $mt->id,
            'title' => 'Musyawarah 1',
            'starts_at' => now(),
            'status' => MeetingStatus::Published,
            'created_by' => $scanner->id,
        ]);
        $otherMeeting = Meeting::query()->create([
            'group_id' => $group->id,
            'meeting_type_id' => $mt->id,
            'title' => 'Musyawarah 2',
            'starts_at' => now()->addDay(),
            'status' => MeetingStatus::Published,
            'created_by' => $scanner->id,
        ]);

        $mp1 = MeetingParticipant::query()->create([
            'meeting_id' => $meeting->id,
            'participant_id' => $p1->id,
            'group_id' => $group->id,
            'level' => GroupLevel::Daerah->value,
            'member_code' => $p1->member_code,
            'name' => $p1->name,
            'position_name' => $pos->name,
            'group_name' => $group->name,
        ]);
        $mpOther = MeetingParticipant::query()->create([
            'meeting_id' => $otherMeeting->id,
            'participant_id' => $p1->id,
            'group_id' => $group->id,
            'level' => GroupLevel::Daerah->value,
            'member_code' => $p1->member_code,
            'name' => $p1->name,
            'position_name' => $pos->name,
            'group_name' => $group->name,
        ]);

        $this->actingAs($scanner)
            ->postJson(route('api.meetings.attendances', $meeting), [
                'client_uuid' => (string) Str::uuid(),
                'status' => AttendanceStatus::Present->value,
                'source' => AttendanceSource::Manual->value,
                'meeting_participant_id' => $mp1->id,
                'represented_participant_id' => $mp1->id,
            ])
            ->assertStatus(422);

        $this->actingAs($scanner)
            ->postJson(route('api.meetings.attendances', $meeting), [
                'client_uuid' => (string) Str::uuid(),
                'status' => AttendanceStatus::Present->value,
                'source' => AttendanceSource::Manual->value,
                'meeting_participant_id' => $mp1->id,
                'represented_participant_id' => $mpOther->id,
            ])
            ->assertStatus(422);
    }

    public function test_auto_resets_delegate_when_target_attends_directly(): void
    {
        $group = Group::query()->create(['level' => GroupLevel::Daerah, 'name' => 'Daerah A']);
        $pos = Position::query()->create(['group_id' => $group->id, 'level' => GroupLevel::Daerah, 'name' => 'Ketua', 'sort_order' => 1]);
        $scanner = User::factory()->create(['group_id' => $group->id, 'role' => UserRole::Scanner, 'is_active' => true]);

        $p1 = Participant::query()->create(['group_id' => $group->id, 'position_id' => $pos->id, 'name' => 'Ahmad', 'is_active' => true]);
        $p2 = Participant::query()->create(['group_id' => $group->id, 'position_id' => $pos->id, 'name' => 'Budi', 'is_active' => true]);

        $mt = MeetingType::query()->create(['group_id' => $group->id, 'name' => 'Musy Daerah']);
        $meeting = Meeting::query()->create([
            'group_id' => $group->id,
            'meeting_type_id' => $mt->id,
            'title' => 'Musyawarah Uji',
            'starts_at' => now(),
            'status' => MeetingStatus::Published,
            'created_by' => $scanner->id,
        ]);

        $mp1 = MeetingParticipant::query()->create([
            'meeting_id' => $meeting->id,
            'participant_id' => $p1->id,
            'group_id' => $group->id,
            'level' => GroupLevel::Daerah->value,
            'member_code' => $p1->member_code,
            'name' => $p1->name,
            'position_name' => $pos->name,
            'group_name' => $group->name,
        ]);
        $mp2 = MeetingParticipant::query()->create([
            'meeting_id' => $meeting->id,
            'participant_id' => $p2->id,
            'group_id' => $group->id,
            'level' => GroupLevel::Daerah->value,
            'member_code' => $p2->member_code,
            'name' => $p2->name,
            'position_name' => $pos->name,
            'group_name' => $group->name,
        ]);

        $this->actingAs($scanner)
            ->postJson(route('api.meetings.attendances', $meeting), [
                'client_uuid' => (string) Str::uuid(),
                'status' => AttendanceStatus::Present->value,
                'source' => AttendanceSource::Manual->value,
                'meeting_participant_id' => $mp1->id,
                'represented_participant_id' => $mp2->id,
            ])
            ->assertOk();

        $this->actingAs($scanner)
            ->postJson(route('api.meetings.attendances', $meeting), [
                'client_uuid' => (string) Str::uuid(),
                'status' => AttendanceStatus::Present->value,
                'source' => AttendanceSource::Qr->value,
                'member_code' => $p1->member_code,
            ])
            ->assertOk()
            ->assertJsonPath('attendance.represented_participant_id', null)
            ->assertJsonPath('attendance.represented_by', null);

        $attendance = Attendance::query()->where('meeting_participant_id', $mp1->id)->firstOrFail();
        $this->assertNull($attendance->represented_participant_id);
        $this->assertNull($attendance->represented_by);
    }

    public function test_non_target_qr_returns_group_preview_without_auto_insert(): void
    {
        $group = Group::query()->create(['level' => GroupLevel::Daerah, 'name' => 'Daerah A']);
        $pos = Position::query()->create(['group_id' => $group->id, 'level' => GroupLevel::Daerah, 'name' => 'Wakil', 'sort_order' => 2]);
        $scanner = User::factory()->create(['group_id' => $group->id, 'role' => UserRole::Scanner, 'is_active' => true]);

        $target = Participant::query()->create(['group_id' => $group->id, 'position_id' => $pos->id, 'name' => 'Ahmad', 'is_active' => true]);
        $nonTarget = Participant::query()->create(['group_id' => $group->id, 'position_id' => $pos->id, 'name' => 'Zaki', 'is_active' => true]);

        $mt = MeetingType::query()->create(['group_id' => $group->id, 'name' => 'Musy Daerah']);
        $meeting = Meeting::query()->create([
            'group_id' => $group->id,
            'meeting_type_id' => $mt->id,
            'title' => 'Musyawarah Uji',
            'starts_at' => now(),
            'status' => MeetingStatus::Published,
            'created_by' => $scanner->id,
        ]);

        MeetingParticipant::query()->create([
            'meeting_id' => $meeting->id,
            'participant_id' => $target->id,
            'group_id' => $group->id,
            'level' => GroupLevel::Daerah->value,
            'member_code' => $target->member_code,
            'name' => $target->name,
            'position_name' => $pos->name,
            'group_name' => $group->name,
        ]);

        $this->actingAs($scanner)
            ->postJson(route('api.meetings.attendances', $meeting), [
                'client_uuid' => (string) Str::uuid(),
                'status' => AttendanceStatus::Present->value,
                'source' => AttendanceSource::Qr->value,
                'member_code' => $nonTarget->member_code,
            ])
            ->assertStatus(422)
            ->assertJsonPath('reason', 'not_in_meeting')
            ->assertJsonPath('non_target_participant.name', 'Zaki')
            ->assertJsonPath('non_target_participant.group_id', $group->id);

        $this->assertDatabaseCount('attendances', 0);
    }
}
