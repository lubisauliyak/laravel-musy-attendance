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

class AttendanceMatrixTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_and_scanner_gets_403(): void
    {
        $group = Group::query()->create(['level' => GroupLevel::Daerah, 'name' => 'Daerah A']);
        $scanner = User::factory()->create(['group_id' => $group->id, 'role' => UserRole::Scanner, 'is_active' => true]);

        $this->get(route('reports.attendance-matrix'))->assertRedirect(route('login'));

        $this->actingAs($scanner)
            ->get(route('reports.attendance-matrix'))
            ->assertForbidden();
    }

    public function test_admin_is_scoped_to_own_group_and_cannot_access_other_group_meeting_type(): void
    {
        $groupA = Group::query()->create(['level' => GroupLevel::Daerah, 'name' => 'Daerah A']);
        $groupB = Group::query()->create(['level' => GroupLevel::Daerah, 'name' => 'Daerah B']);

        $adminA = User::factory()->create(['group_id' => $groupA->id, 'role' => UserRole::Admin, 'is_active' => true]);
        $superadmin = User::factory()->create(['group_id' => $groupA->id, 'role' => UserRole::Superadmin, 'is_active' => true]);

        $mtB = MeetingType::query()->create(['group_id' => $groupB->id, 'name' => 'Musy B']);

        $this->actingAs($adminA)
            ->get(route('reports.attendance-matrix', ['meeting_type_id' => $mtB->id]))
            ->assertForbidden();

        $this->actingAs($superadmin)
            ->get(route('reports.attendance-matrix', ['group_id' => $groupB->id, 'meeting_type_id' => $mtB->id]))
            ->assertOk()
            ->assertSee('Daerah B');
    }

    public function test_matrix_renders_closed_meetings_multiple_in_same_month_and_not_invited_cells(): void
    {
        $group = Group::query()->create(['level' => GroupLevel::Daerah, 'name' => 'Daerah A']);
        $admin = User::factory()->create(['group_id' => $group->id, 'role' => UserRole::Admin, 'is_active' => true]);
        $pos1 = Position::query()->create(['group_id' => $group->id, 'level' => GroupLevel::Daerah, 'name' => 'Ketua', 'sort_order' => 1]);
        $pos2 = Position::query()->create(['group_id' => $group->id, 'level' => GroupLevel::Daerah, 'name' => 'Sekretaris', 'sort_order' => 2]);

        $p1 = Participant::query()->create(['group_id' => $group->id, 'position_id' => $pos1->id, 'name' => 'Ahmad', 'is_active' => true]);
        $p2 = Participant::query()->create(['group_id' => $group->id, 'position_id' => $pos2->id, 'name' => 'Budi', 'is_active' => true]);

        $mt = MeetingType::query()->create(['group_id' => $group->id, 'name' => 'Musy Daerah']);

        // 2 meetings in Feb 2026 (both Closed) + 1 Published (excluded)
        $m1 = Meeting::query()->create([
            'group_id' => $group->id,
            'meeting_type_id' => $mt->id,
            'title' => 'Rapat Feb 1',
            'starts_at' => '2026-02-10 19:00:00',
            'status' => MeetingStatus::Closed,
            'created_by' => $admin->id,
        ]);
        $m2 = Meeting::query()->create([
            'group_id' => $group->id,
            'meeting_type_id' => $mt->id,
            'title' => 'Rapat Feb 2',
            'starts_at' => '2026-02-24 19:00:00',
            'status' => MeetingStatus::Closed,
            'created_by' => $admin->id,
        ]);
        Meeting::query()->create([
            'group_id' => $group->id,
            'meeting_type_id' => $mt->id,
            'title' => 'Rapat Published',
            'starts_at' => '2026-03-05 19:00:00',
            'status' => MeetingStatus::Published,
            'created_by' => $admin->id,
        ]);

        // Meeting 1: p1 (Hadir represented by p2) and p2 (Izin)
        $mp1m1 = MeetingParticipant::query()->create([
            'meeting_id' => $m1->id,
            'participant_id' => $p1->id,
            'group_id' => $group->id,
            'level' => GroupLevel::Daerah->value,
            'member_code' => $p1->member_code,
            'name' => $p1->name,
            'position_name' => $pos1->name,
            'group_name' => $group->name,
        ]);
        $mp2m1 = MeetingParticipant::query()->create([
            'meeting_id' => $m1->id,
            'participant_id' => $p2->id,
            'group_id' => $group->id,
            'level' => GroupLevel::Daerah->value,
            'member_code' => $p2->member_code,
            'name' => $p2->name,
            'position_name' => $pos2->name,
            'group_name' => $group->name,
        ]);

        Attendance::query()->create([
            'meeting_id' => $m1->id,
            'meeting_participant_id' => $mp1m1->id,
            'status' => AttendanceStatus::Present,
            'source' => AttendanceSource::Manual,
            'client_uuid' => (string) Str::uuid(),
            'represented_participant_id' => $mp2m1->id,
            'recorded_by' => $admin->id,
        ]);
        Attendance::query()->create([
            'meeting_id' => $m1->id,
            'meeting_participant_id' => $mp2m1->id,
            'status' => AttendanceStatus::Excused,
            'source' => AttendanceSource::Manual,
            'client_uuid' => (string) Str::uuid(),
            'recorded_by' => $admin->id,
        ]);

        // Meeting 2: only p1 (Tidak Hadir), p2 not invited
        MeetingParticipant::query()->create([
            'meeting_id' => $m2->id,
            'participant_id' => $p1->id,
            'group_id' => $group->id,
            'level' => GroupLevel::Daerah->value,
            'member_code' => $p1->member_code,
            'name' => $p1->name,
            'position_name' => $pos1->name,
            'group_name' => $group->name,
        ]);

        $this->actingAs($admin)
            ->get(route('reports.attendance-matrix', ['meeting_type_id' => $mt->id, 'year' => 2026]))
            ->assertOk()
            ->assertSee('Feb (10)')
            ->assertSee('Feb (24)')
            ->assertDontSee('Mar (5)')
            ->assertSee('Ahmad')
            ->assertSee('Budi')
            ->assertSee('Utusan: Budi (Sekretaris)')
            ->assertSee('50.0%');

        $this->actingAs($admin)
            ->get(route('reports.attendance-matrix', ['meeting_type_id' => $mt->id, 'year' => 2026, 'export' => 'xlsx']))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($admin)
            ->get(route('reports.attendance-matrix', ['meeting_type_id' => $mt->id, 'year' => 2026, 'locked' => 1]))
            ->assertOk()
            ->assertSee('Kembali ke Jenis Musyawarah')
            ->assertSee('tab=musyawarah', false)
            ->assertDontSee('id="meeting_type_id"', false);
    }
}
