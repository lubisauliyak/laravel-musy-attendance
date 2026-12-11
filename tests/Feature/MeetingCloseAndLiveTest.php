<?php

namespace Tests\Feature;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Enums\AuditAction;
use App\Enums\MeetingStatus;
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

class MeetingCloseAndLiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_attendance_and_close_flow_calculates_absent_without_inserting_rows(): void
    {
        $group = Group::factory()->daerah()->create(['name' => 'DAERAH LIVE']);
        $position = Position::factory()->create(['name' => 'Pengurus']);
        $admin = User::factory()->admin()->create(['group_id' => $group->getKey()]);
        $scanner = User::factory()->scanner()->create(['group_id' => $group->getKey()]);
        $meetingType = MeetingType::factory()->create(['group_id' => $group->getKey()]);

        $p1 = Participant::factory()->create(['group_id' => $group->getKey(), 'position_id' => $position->getKey(), 'name' => 'Hadir Satu']);
        $p2 = Participant::factory()->create(['group_id' => $group->getKey(), 'position_id' => $position->getKey(), 'name' => 'Belum Hadir']);
        $meetingType->participants()->attach([$p1->getKey(), $p2->getKey()]);

        $meeting = Meeting::factory()->create([
            'group_id' => $group->getKey(),
            'meeting_type_id' => $meetingType->getKey(),
            'created_by' => $admin->getKey(),
        ]);

        app(MeetingService::class)->publish($meeting, $admin);
        $meeting->refresh();

        app(AttendanceService::class)->record($meeting, $scanner, [
            'client_uuid' => (string) Str::uuid(),
            'status' => AttendanceStatus::Present,
            'source' => AttendanceSource::Qr,
            'member_code' => $p1->member_code,
        ]);

        $this->actingAs($scanner)
            ->get("/meetings/{$meeting->uid}/live")
            ->assertOk()
            ->assertSee('Belum tercatat')
            ->assertDontSee('Tidak hadir');

        $summary = app(MeetingService::class)->close($meeting, $admin);
        $meeting->refresh();

        $this->assertSame(MeetingStatus::Closed, $meeting->status);
        $this->assertSame(['present' => 1, 'excused' => 0, 'absent' => 1], $summary);
        $this->assertSame(1, Attendance::query()->count());
        $this->assertSame(1, AuditLog::query()->where('action', AuditAction::MeetingClosed)->count());

        $this->actingAs($admin)
            ->get("/meetings/{$meeting->uid}/live")
            ->assertOk()
            ->assertSee('Tidak hadir');
    }

    public function test_admin_can_correct_after_closed_with_reason_and_scanner_cannot(): void
    {
        $group = Group::factory()->daerah()->create();
        $position = Position::factory()->create();
        $admin = User::factory()->admin()->create(['group_id' => $group->getKey()]);
        $scanner = User::factory()->scanner()->create(['group_id' => $group->getKey()]);
        $meetingType = MeetingType::factory()->create(['group_id' => $group->getKey()]);

        $p = Participant::factory()->create(['group_id' => $group->getKey(), 'position_id' => $position->getKey()]);
        $meetingType->participants()->attach([$p->getKey()]);

        $meeting = Meeting::factory()->create([
            'group_id' => $group->getKey(),
            'meeting_type_id' => $meetingType->getKey(),
            'created_by' => $admin->getKey(),
        ]);

        app(MeetingService::class)->publish($meeting, $admin);
        $meeting->refresh();
        app(MeetingService::class)->close($meeting, $admin);
        $meeting->refresh();

        $snapshot = MeetingParticipant::query()->where('meeting_id', $meeting->getKey())->firstOrFail();
        $service = app(AttendanceService::class);

        $corrected = $service->correctAfterClosed(
            meeting: $meeting,
            snapshot: $snapshot,
            actor: $admin,
            newStatus: AttendanceStatus::Excused,
            reason: 'Surat izin baru diterima setelah penutupan',
        );

        $this->assertSame(AttendanceStatus::Excused, $corrected->status);
        $this->assertDatabaseHas('audit_logs', [
            'meeting_id' => $meeting->getKey(),
            'action' => AuditAction::AttendanceCorrected->value,
            'reason' => 'Surat izin baru diterima setelah penutupan',
        ]);

        try {
            $service->correctAfterClosed($meeting, $snapshot, $admin, AttendanceStatus::Present, '   ');
            $this->fail('Expected InvalidArgumentException');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        $this->expectException(AuthorizationException::class);
        $service->correctAfterClosed($meeting, $snapshot, $scanner, AttendanceStatus::Present, 'Alasan');
    }
}
