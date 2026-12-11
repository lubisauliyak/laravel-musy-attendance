<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\MeetingStatus;
use App\Models\AuditLog;
use App\Models\Group;
use App\Models\Meeting;
use App\Models\MeetingAgenda;
use App\Models\MeetingType;
use App\Models\Participant;
use App\Models\Position;
use App\Models\User;
use App\Services\MeetingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class MeetingServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_publish_creates_immutable_snapshot_and_excludes_inactive(): void
    {
        $group = Group::factory()->daerah()->create(['name' => 'DAERAH LAMA']);
        $position = Position::factory()->create(['name' => 'Ketua Lama']);
        $admin = User::factory()->admin()->create(['group_id' => $group->getKey()]);
        $meetingType = MeetingType::factory()->create(['group_id' => $group->getKey()]);

        $active = Participant::factory()->create([
            'group_id' => $group->getKey(),
            'position_id' => $position->getKey(),
            'name' => 'Peserta Aktif',
        ]);
        $inactive = Participant::factory()->inactive()->create([
            'group_id' => $group->getKey(),
            'position_id' => $position->getKey(),
        ]);

        $meetingType->participants()->attach([$active->getKey(), $inactive->getKey()]);

        $meeting = Meeting::factory()->create([
            'group_id' => $group->getKey(),
            'meeting_type_id' => $meetingType->getKey(),
            'created_by' => $admin->getKey(),
        ]);

        $result = app(MeetingService::class)->publish($meeting, $admin);

        $this->assertSame(1, $result['snapshot_count']);
        $this->assertSame(1, $result['excluded_inactive_count']);

        $meeting->refresh();
        $this->assertSame(MeetingStatus::Published, $meeting->status);
        $this->assertNotNull($meeting->published_at);

        // Mutating master data after publish must not alter snapshot
        $group->update(['name' => 'DAERAH BARU']);
        $position->update(['name' => 'Ketua Baru']);
        $active->update(['name' => 'Nama Berubah']);

        $snapshot = $meeting->meetingParticipants()->firstOrFail();
        $this->assertSame('Peserta Aktif', $snapshot->name);
        $this->assertSame('DAERAH LAMA', $snapshot->group_name);
        $this->assertSame('Ketua Lama', $snapshot->position_name);

        $this->assertDatabaseHas('audit_logs', [
            'meeting_id' => $meeting->getKey(),
            'action' => AuditAction::MeetingPublished->value,
        ]);
    }

    public function test_publish_fails_when_no_active_participants(): void
    {
        $group = Group::factory()->daerah()->create();
        $admin = User::factory()->admin()->create(['group_id' => $group->getKey()]);
        $meetingType = MeetingType::factory()->create(['group_id' => $group->getKey()]);
        $meeting = Meeting::factory()->create([
            'group_id' => $group->getKey(),
            'meeting_type_id' => $meetingType->getKey(),
            'created_by' => $admin->getKey(),
        ]);

        $this->expectException(InvalidArgumentException::class);
        app(MeetingService::class)->publish($meeting, $admin);
    }

    public function test_clone_copies_metadata_and_agendas_without_snapshot(): void
    {
        $group = Group::factory()->daerah()->create();
        $admin = User::factory()->admin()->create(['group_id' => $group->getKey()]);
        $meetingType = MeetingType::factory()->create(['group_id' => $group->getKey()]);

        $source = Meeting::factory()->published()->create([
            'group_id' => $group->getKey(),
            'meeting_type_id' => $meetingType->getKey(),
            'title' => 'Musy Daerah',
            'location' => 'Aula Utama',
            'minutes' => 'Notulensi lama',
            'created_by' => $admin->getKey(),
        ]);

        MeetingAgenda::query()->create([
            'meeting_id' => $source->getKey(),
            'sort_order' => 1,
            'title' => 'Pembukaan',
            'description' => 'Sambutan',
        ]);

        $cloned = app(MeetingService::class)->clone($source, $admin);

        $this->assertNotSame($source->uid, $cloned->uid);
        $this->assertSame(MeetingStatus::Draft, $cloned->status);
        $this->assertSame('Musy Daerah', $cloned->title);
        $this->assertSame('Aula Utama', $cloned->location);
        $this->assertNull($cloned->minutes);
        $this->assertCount(1, $cloned->agendas);
        $this->assertCount(0, $cloned->meetingParticipants);
    }

    public function test_admin_can_add_missed_participant_to_published_meeting_and_scanner_cannot(): void
    {
        $group = Group::factory()->daerah()->create();
        $position = Position::factory()->create();
        $admin = User::factory()->admin()->create(['group_id' => $group->getKey()]);
        $scanner = User::factory()->scanner()->create(['group_id' => $group->getKey()]);

        $meeting = Meeting::factory()->published()->create([
            'group_id' => $group->getKey(),
            'created_by' => $admin->getKey(),
        ]);
        $missed = Participant::factory()->create([
            'group_id' => $group->getKey(),
            'position_id' => $position->getKey(),
            'name' => 'Peserta Terlewat',
        ]);

        $snapshot = app(MeetingService::class)->addParticipantToPublished($meeting, $missed, $admin);

        $this->assertSame('Peserta Terlewat', $snapshot->name);
        $this->assertSame(1, AuditLog::query()->where('action', AuditAction::MeetingParticipantAdded)->count());

        $this->expectException(AuthorizationException::class);
        app(MeetingService::class)->addParticipantToPublished($meeting, $missed, $scanner);
    }
}
