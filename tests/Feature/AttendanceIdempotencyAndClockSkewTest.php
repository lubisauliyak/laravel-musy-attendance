<?php

namespace Tests\Feature;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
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
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AttendanceIdempotencyAndClockSkewTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_client_uuid_in_attendance_actions_is_idempotent_and_does_not_overwrite_newer_status(): void
    {
        $daerah = Group::create(['name' => 'Daerah', 'level' => GroupLevel::Daerah, 'is_active' => true]);
        $position = Position::create(['group_id' => $daerah->id, 'name' => 'Ketua', 'level' => GroupLevel::Daerah, 'sort_order' => 1, 'is_active' => true]);
        $scanner = User::create([
            'group_id' => $daerah->id,
            'name' => 'Scanner',
            'email' => 'scanner-idem@example.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Scanner,
            'is_active' => true,
        ]);
        $type = MeetingType::create(['group_id' => $daerah->id, 'name' => 'Musda', 'level' => GroupLevel::Daerah, 'is_active' => true]);
        $participant = Participant::create(['group_id' => $daerah->id, 'position_id' => $position->id, 'member_code' => 'I0000001', 'name' => 'Budi', 'is_active' => true]);

        $meeting = Meeting::create([
            'group_id' => $daerah->id,
            'meeting_type_id' => $type->id,
            'created_by' => $scanner->id,
            'title' => 'Rapat Idempoten',
            'starts_at' => now(),
            'status' => MeetingStatus::Published,
        ]);

        MeetingParticipant::create([
            'meeting_id' => $meeting->id,
            'participant_id' => $participant->id,
            'group_id' => $daerah->id,
            'group_name' => $daerah->name,
            'level' => GroupLevel::Daerah,
            'member_code' => 'I0000001',
            'name' => 'Budi',
            'position_name' => 'Ketua',
        ]);

        $service = app(AttendanceService::class);
        $uuid1 = (string) Str::uuid();
        $uuid2 = (string) Str::uuid();

        // Aksi 1: Hadir
        $res1 = $service->record($meeting, $scanner, [
            'client_uuid' => $uuid1,
            'status' => AttendanceStatus::Present,
            'source' => AttendanceSource::Qr,
            'member_code' => 'I0000001',
        ]);
        $this->assertSame('created', $res1['outcome']);

        // Aksi 2: Izin (mengganti client_uuid di tabel attendances)
        $res2 = $service->record($meeting, $scanner, [
            'client_uuid' => $uuid2,
            'status' => AttendanceStatus::Excused,
            'source' => AttendanceSource::Manual,
            'meeting_participant_id' => $res1['participant']->id,
        ]);
        $this->assertSame('changed', $res2['outcome']);

        // Kirim ulang Aksi 1 ($uuid1) -> harus diabaikan & status tetap Excused
        $replay = $service->record($meeting, $scanner, [
            'client_uuid' => $uuid1,
            'status' => AttendanceStatus::Present,
            'source' => AttendanceSource::Qr,
            'member_code' => 'I0000001',
        ]);
        $this->assertSame('unchanged', $replay['outcome']);
        $this->assertSame(AttendanceStatus::Excused, $replay['attendance']->status);
        $this->assertSame(2, AttendanceAction::count());
    }

    public function test_clock_skew_corrects_scanned_at_and_flags_audit_log_when_over_threshold(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-20 10:00:00'));

        $daerah = Group::create(['name' => 'Daerah Skew', 'level' => GroupLevel::Daerah, 'is_active' => true]);
        $position = Position::create(['group_id' => $daerah->id, 'name' => 'Ketua', 'level' => GroupLevel::Daerah, 'sort_order' => 1, 'is_active' => true]);
        $scanner = User::create([
            'group_id' => $daerah->id,
            'name' => 'Scanner Skew',
            'email' => 'scanner-skew@example.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Scanner,
            'is_active' => true,
        ]);
        $type = MeetingType::create(['group_id' => $daerah->id, 'name' => 'Musda', 'level' => GroupLevel::Daerah, 'is_active' => true]);
        $participant = Participant::create(['group_id' => $daerah->id, 'position_id' => $position->id, 'member_code' => 'S0000001', 'name' => 'Siti', 'is_active' => true]);

        $meeting = Meeting::create([
            'group_id' => $daerah->id,
            'meeting_type_id' => $type->id,
            'created_by' => $scanner->id,
            'title' => 'Rapat Skew',
            'starts_at' => now(),
            'status' => MeetingStatus::Published,
        ]);

        MeetingParticipant::create([
            'meeting_id' => $meeting->id,
            'participant_id' => $participant->id,
            'group_id' => $daerah->id,
            'group_name' => $daerah->name,
            'level' => GroupLevel::Daerah,
            'member_code' => 'S0000001',
            'name' => 'Siti',
            'position_name' => 'Ketua',
        ]);

        // Perangkat terlambat 10 menit (600 detik)
        $res = app(AttendanceService::class)->record($meeting, $scanner, [
            'client_uuid' => (string) Str::uuid(),
            'status' => AttendanceStatus::Present,
            'source' => AttendanceSource::Qr,
            'member_code' => 'S0000001',
            'device_now' => '2026-12-20 09:50:00',
            'scanned_at' => '2026-12-20 09:49:00',
        ]);

        // scanned_at terkoreksi +10 menit menjadi 09:59:00
        $this->assertSame('2026-12-20 09:59:00', $res['attendance']->scanned_at->format('Y-m-d H:i:s'));

        $log = AuditLog::query()->latest('id')->first();
        $this->assertTrue($log->meta['clock_skew_flagged']);
        $this->assertSame(600, $log->meta['clock_skew_seconds']);

        CarbonImmutable::setTestNow();
    }
}
