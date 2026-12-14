<?php

namespace Tests\Feature;

use App\Enums\GroupLevel;
use App\Enums\MeetingStatus;
use App\Enums\UserRole;
use App\Models\Group;
use App\Models\Meeting;
use App\Models\MeetingParticipant;
use App\Models\MeetingType;
use App\Models\Participant;
use App\Models\Position;
use App\Models\User;
use App\Services\ReportExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_meeting_attendance_and_annual_report_return_xlsx_response(): void
    {
        $daerah = Group::create([
            'name' => 'Daerah Ekspor',
            'level' => GroupLevel::Daerah,
            'is_active' => true,
        ]);

        $position = Position::create([
            'group_id' => $daerah->id,
            'name' => 'Ketua',
            'level' => GroupLevel::Daerah,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $admin = User::create([
            'group_id' => $daerah->id,
            'name' => 'Admin Ekspor',
            'email' => 'admin-ekspor@example.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $type = MeetingType::create([
            'group_id' => $daerah->id,
            'name' => 'Rapat',
            'level' => GroupLevel::Daerah,
            'is_active' => true,
        ]);

        $participant = Participant::create([
            'group_id' => $daerah->id,
            'position_id' => $position->id,
            'member_code' => 'E0000001',
            'name' => 'Peserta Ekspor',
            'is_active' => true,
        ]);

        $meeting = Meeting::create([
            'group_id' => $daerah->id,
            'meeting_type_id' => $type->id,
            'created_by' => $admin->id,
            'title' => 'Rapat Tahunan',
            'starts_at' => now(),
            'status' => MeetingStatus::Closed,
        ]);

        MeetingParticipant::create([
            'meeting_id' => $meeting->id,
            'participant_id' => $participant->id,
            'group_id' => $daerah->id,
            'group_name' => $daerah->name,
            'position_id' => $position->id,
            'level' => GroupLevel::Daerah,
            'member_code' => 'E0000001',
            'name' => 'Peserta Ekspor',
            'position_name' => 'Ketua',
        ]);

        $this->actingAs($admin);
        $service = app(ReportExportService::class);

        $meetingResponse = $service->exportMeetingAttendanceExcel($meeting);
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $meetingResponse->headers->get('Content-Type')
        );

        $annualResponse = $service->exportAnnualReportExcel((int) now()->year);
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $annualResponse->headers->get('Content-Type')
        );
    }
}
