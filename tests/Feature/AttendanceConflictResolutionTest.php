<?php

namespace Tests\Feature;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Enums\AuditAction;
use App\Enums\GroupLevel;
use App\Enums\MeetingStatus;
use App\Enums\UserRole;
use App\Models\AttendanceAction;
use App\Models\AuditLog;
use App\Models\Group;
use App\Models\Meeting;
use App\Models\MeetingParticipant;
use App\Models\MeetingType;
use App\Models\Participant;
use App\Models\Position;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AttendanceConflictResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_newer_scanned_at_wins_and_older_incoming_status_is_ignored_with_conflict_log(): void
    {
        $daerah = Group::create(['name' => 'Daerah Konflik', 'level' => GroupLevel::Daerah, 'is_active' => true]);
        $position = Position::create(['group_id' => $daerah->id, 'name' => 'Ketua', 'level' => GroupLevel::Daerah, 'sort_order' => 1, 'is_active' => true]);

        $scanner1 = User::create([
            'group_id' => $daerah->id,
            'name' => 'Scanner 1',
            'email' => 's1@example.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Scanner,
            'is_active' => true,
        ]);
        $scanner2 = User::create([
            'group_id' => $daerah->id,
            'name' => 'Scanner 2',
            'email' => 's2@example.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Scanner,
            'is_active' => true,
        ]);

        $type = MeetingType::create(['group_id' => $daerah->id, 'name' => 'Musda', 'level' => GroupLevel::Daerah, 'is_active' => true]);
        $participant = Participant::create(['group_id' => $daerah->id, 'position_id' => $position->id, 'member_code' => 'K0000001', 'name' => 'Ahmad', 'is_active' => true]);

        $meeting = Meeting::create([
            'group_id' => $daerah->id,
            'meeting_type_id' => $type->id,
            'created_by' => $scanner1->id,
            'title' => 'Rapat Konflik',
            'starts_at' => now(),
            'status' => MeetingStatus::Published,
        ]);

        $mp = MeetingParticipant::create([
            'meeting_id' => $meeting->id,
            'participant_id' => $participant->id,
            'group_id' => $daerah->id,
            'group_name' => $daerah->name,
            'level' => GroupLevel::Daerah,
            'member_code' => 'K0000001',
            'name' => 'Ahmad',
            'position_name' => 'Ketua',
        ]);

        $service = app(AttendanceService::class);

        // Scanner 1 mencatat Hadir pada 10:00
        $service->record($meeting, $scanner1, [
            'client_uuid' => (string) Str::uuid(),
            'status' => AttendanceStatus::Present,
            'source' => AttendanceSource::Qr,
            'member_code' => 'K0000001',
            'scanned_at' => '2026-12-20 10:00:00',
        ]);

        // Scanner 2 mengirim antrean lama (Izin pada 09:50) -> harus diabaikan, Hadir tetap menang
        $olderUuid = (string) Str::uuid();
        $olderRes = $service->record($meeting, $scanner2, [
            'client_uuid' => $olderUuid,
            'status' => AttendanceStatus::Excused,
            'source' => AttendanceSource::Manual,
            'meeting_participant_id' => $mp->id,
            'scanned_at' => '2026-12-20 09:50:00',
        ]);

        $this->assertSame('unchanged', $olderRes['outcome']);
        $this->assertSame(AttendanceStatus::Present, $olderRes['attendance']->status);
        $this->assertTrue(AttendanceAction::where('client_uuid', $olderUuid)->exists());

        $conflictLog1 = AuditLog::where('action', AuditAction::AttendanceConflict)->latest('id')->first();
        $this->assertNotNull($conflictLog1);
        $this->assertSame('existing', $conflictLog1->meta['winner']);

        // Scanner 2 mencatat Izin pada 10:05 (lebih baru) -> harus menang
        $newerRes = $service->record($meeting, $scanner2, [
            'client_uuid' => (string) Str::uuid(),
            'status' => AttendanceStatus::Excused,
            'source' => AttendanceSource::Manual,
            'meeting_participant_id' => $mp->id,
            'scanned_at' => '2026-12-20 10:05:00',
        ]);

        $this->assertSame('changed', $newerRes['outcome']);
        $this->assertSame(AttendanceStatus::Excused, $newerRes['attendance']->status);

        $conflictLog2 = AuditLog::where('action', AuditAction::AttendanceConflict)->latest('id')->first();
        $this->assertSame('incoming', $conflictLog2->meta['winner']);
    }
}
