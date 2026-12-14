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
use App\Services\AttendanceReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AttendanceReportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_annual_report_and_participant_summary_use_snapshot_and_closed_meetings_only(): void
    {
        $daerah = Group::create([
            'name' => 'Daerah Uji',
            'level' => GroupLevel::Daerah,
            'is_active' => true,
        ]);

        $position = Position::create([
            'group_id' => $daerah->id,
            'name' => 'Pengurus',
            'level' => GroupLevel::Daerah,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $admin = User::create([
            'group_id' => $daerah->id,
            'name' => 'Admin Uji',
            'email' => 'admin-uji@example.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $type = MeetingType::create([
            'group_id' => $daerah->id,
            'name' => 'Musyawarah Daerah',
            'level' => GroupLevel::Daerah,
            'is_active' => true,
        ]);

        $participant = Participant::create([
            'group_id' => $daerah->id,
            'position_id' => $position->id,
            'member_code' => 'P0000001',
            'name' => 'Nama Awal',
            'is_active' => true,
        ]);

        $closedMeeting = Meeting::create([
            'group_id' => $daerah->id,
            'meeting_type_id' => $type->id,
            'created_by' => $admin->id,
            'title' => 'Musyawarah 1',
            'starts_at' => now()->startOfYear()->addMonth(),
            'status' => MeetingStatus::Closed,
        ]);

        $snapshot = MeetingParticipant::create([
            'meeting_id' => $closedMeeting->id,
            'participant_id' => $participant->id,
            'group_id' => $daerah->id,
            'group_name' => $daerah->name,
            'position_id' => $position->id,
            'level' => GroupLevel::Daerah,
            'member_code' => 'P0000001',
            'name' => 'Nama Awal',
            'position_name' => 'Pengurus',
        ]);

        Attendance::create([
            'meeting_id' => $closedMeeting->id,
            'meeting_participant_id' => $snapshot->id,
            'client_uuid' => (string) Str::uuid(),
            'status' => AttendanceStatus::Present,
            'source' => AttendanceSource::Manual,
            'recorded_by' => $admin->id,
            'scanned_at' => now(),
        ]);

        // Pertemuan Published tidak boleh ikut terhitung.
        $publishedMeeting = Meeting::create([
            'group_id' => $daerah->id,
            'meeting_type_id' => $type->id,
            'created_by' => $admin->id,
            'title' => 'Musyawarah 2',
            'starts_at' => now()->startOfYear()->addMonths(2),
            'status' => MeetingStatus::Published,
        ]);

        MeetingParticipant::create([
            'meeting_id' => $publishedMeeting->id,
            'participant_id' => $participant->id,
            'group_id' => $daerah->id,
            'group_name' => $daerah->name,
            'position_id' => $position->id,
            'level' => GroupLevel::Daerah,
            'member_code' => 'P0000001',
            'name' => 'Nama Awal',
            'position_name' => 'Pengurus',
        ]);

        // Ubah nama di master; snapshot harus tetap 'Nama Awal'.
        $participant->update(['name' => 'Nama Baru']);

        $this->actingAs($admin);
        $service = app(AttendanceReportService::class);

        $annual = $service->getAnnualReport((int) now()->year);
        $this->assertSame(1, $annual['summary']['total_meetings']);
        $this->assertSame(1, $annual['summary']['hadir']);
        $this->assertSame(100.0, $annual['summary']['percentage']);
        $this->assertSame('Nama Awal', $annual['participants'][0]['name']);

        $summary = $service->getParticipantSummary($participant);
        $this->assertSame(1, $summary['total_meetings']);
        $this->assertSame(1, $summary['daerah_hadir']);
        $this->assertSame(1, $summary['daerah_total']);
        $this->assertSame(100.0, $summary['percentage']);
    }
}
