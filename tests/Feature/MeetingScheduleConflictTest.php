<?php

namespace Tests\Feature;

use App\Enums\GroupLevel;
use App\Enums\MeetingStatus;
use App\Enums\UserRole;
use App\Models\Group;
use App\Models\Meeting;
use App\Models\MeetingType;
use App\Models\User;
use App\Services\MeetingService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MeetingScheduleConflictTest extends TestCase
{
    use RefreshDatabase;

    public function test_detects_overlapping_schedule_in_same_group_only(): void
    {
        $daerahA = Group::create(['name' => 'Daerah A', 'level' => GroupLevel::Daerah, 'is_active' => true]);
        $daerahB = Group::create(['name' => 'Daerah B', 'level' => GroupLevel::Daerah, 'is_active' => true]);

        $admin = User::create([
            'group_id' => $daerahA->id,
            'name' => 'Admin A',
            'email' => 'admin-conflict@example.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $typeA = MeetingType::create(['group_id' => $daerahA->id, 'name' => 'Musda A', 'level' => GroupLevel::Daerah, 'is_active' => true]);
        $typeB = MeetingType::create(['group_id' => $daerahB->id, 'name' => 'Musda B', 'level' => GroupLevel::Daerah, 'is_active' => true]);

        $start = CarbonImmutable::create(2026, 12, 20, 9, 0, 0);
        $end = CarbonImmutable::create(2026, 12, 20, 12, 0, 0);

        $existingA = Meeting::create([
            'group_id' => $daerahA->id,
            'meeting_type_id' => $typeA->id,
            'created_by' => $admin->id,
            'title' => 'Rapat Pagi A',
            'starts_at' => $start,
            'ends_at' => $end,
            'status' => MeetingStatus::Published,
        ]);

        // Pertemuan di grup B pada jam sama tidak boleh terdeteksi sebagai bentrok untuk grup A.
        Meeting::create([
            'group_id' => $daerahB->id,
            'meeting_type_id' => $typeB->id,
            'created_by' => $admin->id,
            'title' => 'Rapat Pagi B',
            'starts_at' => $start,
            'ends_at' => $end,
            'status' => MeetingStatus::Published,
        ]);

        $this->actingAs($admin);
        $service = app(MeetingService::class);

        // Irisan di grup A terdeteksi
        $conflicts = $service->findScheduleConflicts(
            $daerahA->id,
            $start->addHour(),
            $end->addHour(),
        );
        $this->assertCount(1, $conflicts);
        $this->assertSame($existingA->id, $conflicts->first()->id);

        // Mengecualikan diri sendiri saat edit
        $selfExcluded = $service->findScheduleConflicts(
            $daerahA->id,
            $start,
            $end,
            $existingA->id,
        );
        $this->assertCount(0, $selfExcluded);

        // Di luar rentang waktu tidak bentrok
        $noOverlap = $service->findScheduleConflicts(
            $daerahA->id,
            $end,
            $end->addHours(2),
        );
        $this->assertCount(0, $noOverlap);
    }
}
