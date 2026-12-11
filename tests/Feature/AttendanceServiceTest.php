<?php

namespace Tests\Feature;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Enums\AuditAction;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Group;
use App\Models\Meeting;
use App\Models\MeetingParticipant;
use App\Models\MeetingType;
use App\Models\Participant;
use App\Models\Position;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\MeetingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class AttendanceServiceTest extends TestCase
{
    use RefreshDatabase;

    private function createPublishedMeetingWithParticipant(): array
    {
        $group = Group::factory()->daerah()->create();
        $position = Position::factory()->create();
        $admin = User::factory()->admin()->create(['group_id' => $group->getKey()]);
        $scanner = User::factory()->scanner()->create(['group_id' => $group->getKey()]);
        $meetingType = MeetingType::factory()->create(['group_id' => $group->getKey()]);

        $participant = Participant::factory()->create([
            'group_id' => $group->getKey(),
            'position_id' => $position->getKey(),
            'name' => 'Ahmad Fulani',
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

        return [$group, $admin, $scanner, $meeting, $participant, $snapshot];
    }

    public function test_qr_scan_creates_attendance_and_is_idempotent_by_client_uuid(): void
    {
        [, , $scanner, $meeting, $participant] = $this->createPublishedMeetingWithParticipant();
        $service = app(AttendanceService::class);
        $uuid = (string) Str::uuid();

        $first = $service->record($meeting, $scanner, [
            'client_uuid' => $uuid,
            'status' => AttendanceStatus::Present,
            'source' => AttendanceSource::Qr,
            'member_code' => $participant->member_code,
        ]);

        $this->assertSame('created', $first['outcome']);
        $this->assertSame('Sugeng rawuh, Ahmad Fulani', $first['message']);
        $this->assertSame(1, Attendance::query()->count());
        $this->assertSame(1, AuditLog::query()->where('action', AuditAction::AttendanceCreated)->count());

        // Resend with same client_uuid must be idempotent
        $retry = $service->record($meeting, $scanner, [
            'client_uuid' => $uuid,
            'status' => AttendanceStatus::Present,
            'source' => AttendanceSource::Qr,
            'member_code' => $participant->member_code,
        ]);

        $this->assertSame('unchanged', $retry['outcome']);
        $this->assertSame(1, Attendance::query()->count());
        $this->assertSame(0, AuditLog::query()->where('action', AuditAction::AttendanceUnchanged)->count());
    }

    public function test_manual_attendance_updates_status_and_records_represented_by(): void
    {
        [, , $scanner, $meeting, , $snapshot] = $this->createPublishedMeetingWithParticipant();
        $service = app(AttendanceService::class);

        $created = $service->record($meeting, $scanner, [
            'client_uuid' => (string) Str::uuid(),
            'status' => AttendanceStatus::Excused,
            'source' => AttendanceSource::Manual,
            'meeting_participant_id' => $snapshot->getKey(),
        ]);
        $this->assertSame('created', $created['outcome']);

        $changed = $service->record($meeting, $scanner, [
            'client_uuid' => (string) Str::uuid(),
            'status' => AttendanceStatus::Present,
            'source' => AttendanceSource::Manual,
            'meeting_participant_id' => $snapshot->getKey(),
            'represented_by' => 'diwakili Bpk. X',
        ]);

        $this->assertSame('changed', $changed['outcome']);
        $this->assertSame('diwakili Bpk. X', $changed['attendance']->represented_by);
        $this->assertSame(1, AuditLog::query()->where('action', AuditAction::AttendanceChanged)->count());
    }

    public function test_rejected_qr_unknown_and_not_in_meeting_are_logged(): void
    {
        [$group, , $scanner, $meeting] = $this->createPublishedMeetingWithParticipant();
        $outsider = Participant::factory()->create(['group_id' => $group->getKey()]);
        $service = app(AttendanceService::class);

        $unknown = $service->record($meeting, $scanner, [
            'client_uuid' => (string) Str::uuid(),
            'status' => AttendanceStatus::Present,
            'source' => AttendanceSource::Qr,
            'member_code' => 'ZZZZ9999',
        ]);
        $this->assertSame('rejected', $unknown['outcome']);
        $this->assertSame('unknown_code', $unknown['reason']);

        $notInMeeting = $service->record($meeting, $scanner, [
            'client_uuid' => (string) Str::uuid(),
            'status' => AttendanceStatus::Present,
            'source' => AttendanceSource::Qr,
            'member_code' => $outsider->member_code,
        ]);
        $this->assertSame('rejected', $notInMeeting['outcome']);
        $this->assertSame('not_in_meeting', $notInMeeting['reason']);

        $this->assertSame(0, Attendance::query()->count());
        $this->assertSame(2, AuditLog::query()->where('action', AuditAction::AttendanceRejected)->count());
    }

    public function test_closed_meeting_and_outside_group_scope_are_rejected(): void
    {
        [, , $scanner, $meeting, $participant] = $this->createPublishedMeetingWithParticipant();
        $otherGroup = Group::factory()->daerah()->create();
        $otherScanner = User::factory()->scanner()->create(['group_id' => $otherGroup->getKey()]);
        $service = app(AttendanceService::class);

        try {
            $service->record($meeting, $otherScanner, [
                'client_uuid' => (string) Str::uuid(),
                'status' => AttendanceStatus::Present,
                'source' => AttendanceSource::Qr,
                'member_code' => $participant->member_code,
            ]);
            $this->fail('Expected AuthorizationException');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        $meeting->update(['status' => 'closed']);
        $this->expectException(InvalidArgumentException::class);
        $service->record($meeting, $scanner, [
            'client_uuid' => (string) Str::uuid(),
            'status' => AttendanceStatus::Present,
            'source' => AttendanceSource::Qr,
            'member_code' => $participant->member_code,
        ]);
    }
}
