<?php

namespace Tests\Feature;

use App\Enums\GroupLevel;
use App\Enums\MeetingStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Groups\GroupResource;
use App\Filament\Resources\Meetings\MeetingResource;
use App\Filament\Resources\MeetingTypes\MeetingTypeResource;
use App\Filament\Resources\Participants\ParticipantResource;
use App\Filament\Resources\Positions\PositionResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Group;
use App\Models\Meeting;
use App\Models\MeetingType;
use App\Models\Participant;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataResourcesTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_master_data_resources(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $this->get('/admin/groups')->assertOk();
        $this->get('/admin/positions')->assertOk();
        $this->get('/admin/participants')->assertOk();
        $this->get('/admin/users')->assertOk();
    }

    public function test_scanner_cannot_access_master_data_resources(): void
    {
        $scanner = User::factory()->scanner()->create();

        $this->actingAs($scanner);

        $this->get('/admin/groups')->assertForbidden();
        $this->get('/admin/positions')->assertForbidden();
        $this->get('/admin/participants')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
    }

    public function test_group_resource_shows_own_group_and_children_only(): void
    {
        $daerah = Group::factory()->daerah()->create();
        $desa = Group::factory()->desa($daerah)->create();
        $kelompok = Group::factory()->kelompok($desa)->create();
        $otherDaerah = Group::factory()->daerah()->create();

        $admin = User::factory()->admin()->create(['group_id' => $daerah->getKey()]);
        $this->actingAs($admin);

        $ids = GroupResource::getEloquentQuery()->pluck('id')->all();

        $this->assertContains($daerah->getKey(), $ids);
        $this->assertContains($desa->getKey(), $ids);
        $this->assertContains($kelompok->getKey(), $ids);
        $this->assertNotContains($otherDaerah->getKey(), $ids);
    }

    public function test_position_is_isolated_by_group_scope_between_daerah(): void
    {
        $daerahA = Group::factory()->daerah()->create();
        $daerahB = Group::factory()->daerah()->create();

        $positionA = Position::factory()->create(['group_id' => $daerahA->getKey()]);
        $positionB = Position::factory()->create(['group_id' => $daerahB->getKey()]);

        $adminA = User::factory()->admin()->create(['group_id' => $daerahA->getKey()]);
        $this->actingAs($adminA);

        $ids = Position::query()->pluck('id')->all();

        $this->assertContains($positionA->getKey(), $ids);
        $this->assertNotContains($positionB->getKey(), $ids);
    }

    public function test_user_resource_opsi_a_visibility(): void
    {
        $daerah = Group::factory()->daerah()->create();
        $desa = Group::factory()->desa($daerah)->create();
        $otherDaerah = Group::factory()->daerah()->create();

        $admin = User::factory()->admin()->create(['group_id' => $daerah->getKey()]);
        $peerAdmin = User::factory()->admin()->create(['group_id' => $daerah->getKey()]);
        $scanner = User::factory()->scanner()->create(['group_id' => $daerah->getKey()]);
        $childAdmin = User::factory()->admin()->create(['group_id' => $desa->getKey()]);
        $otherAdmin = User::factory()->admin()->create(['group_id' => $otherDaerah->getKey()]);

        $this->actingAs($admin);

        $ids = UserResource::getEloquentQuery()->pluck('id')->all();

        $this->assertContains($admin->getKey(), $ids);
        $this->assertContains($scanner->getKey(), $ids);
        $this->assertContains($childAdmin->getKey(), $ids);
        $this->assertNotContains($peerAdmin->getKey(), $ids);
        $this->assertNotContains($otherAdmin->getKey(), $ids);
    }

    public function test_resource_view_pages_use_consistent_tabs_sections_and_native_components(): void
    {
        $daerah = Group::factory()->daerah()->create();
        $admin = User::factory()->admin()->create(['group_id' => $daerah->getKey()]);
        $position = Position::factory()->create(['group_id' => $daerah->getKey()]);
        $participant = Participant::factory()->create([
            'group_id' => $daerah->getKey(),
            'position_id' => $position->getKey(),
        ]);
        $meetingType = MeetingType::factory()->create(['group_id' => $daerah->getKey()]);
        $meeting = Meeting::factory()->create([
            'group_id' => $daerah->getKey(),
            'meeting_type_id' => $meetingType->getKey(),
            'created_by' => $admin->getKey(),
        ]);

        $this->actingAs($admin);

        $this->get(GroupResource::getUrl('view', ['record' => $daerah]))
            ->assertOk()
            ->assertSee('Informasi Umum')
            ->assertSee('Informasi Utama')
            ->assertSee('Status & Lingkup')
            ->assertSee('Peserta')
            ->assertSee('Pengaturan');

        $this->get(GroupResource::getUrl('view', ['record' => $daerah, 'tab' => 'pengaturan']))
            ->assertOk()
            ->assertSee('Pengaturan Kalender & Preview Publik')
            ->assertSee('Link Dasar (Jadwal Saja)')
            ->assertSee(route('calendar.show', ['group' => $daerah]), false);

        $this->get(PositionResource::getUrl('view', ['record' => $position]))
            ->assertOk()
            ->assertSee('Informasi Umum')
            ->assertSee('Informasi Utama')
            ->assertSee('Status & Lingkup')
            ->assertSee('Peserta');

        $this->get(ParticipantResource::getUrl('view', ['record' => $participant]))
            ->assertOk()
            ->assertSee('Informasi Umum')
            ->assertSee('Informasi Utama')
            ->assertSee('Status & Lingkup')
            ->assertSee('Kehadiran Musyawarah');

        $this->get(MeetingTypeResource::getUrl('view', ['record' => $meetingType]))
            ->assertOk()
            ->assertSee('Informasi Umum')
            ->assertSee('Peserta')
            ->assertSee('Musyawarah')
            ->assertDontSee('Peserta Musyawarah');

        $this->get(MeetingTypeResource::getUrl('view', ['record' => $meetingType, 'tab' => 'musyawarah']))
            ->assertOk()
            ->assertSee('Rekap Kehadiran')
            ->assertSee('Buka Matriks Kehadiran')
            ->assertSee('Daftar Musyawarah');

        $this->get('/admin/attendance-matrix')
            ->assertNotFound();

        $this->get(MeetingResource::getUrl('view', ['record' => $meeting]))
            ->assertOk()
            ->assertSee('Informasi Umum')
            ->assertSee('Kehadiran Peserta')
            ->assertSee('Log');
    }

    public function test_meeting_flow_is_centralized_under_meeting_type(): void
    {
        $group = Group::query()->create([
            'name' => 'DAERAH TEST CENTRAL',
            'level' => GroupLevel::Daerah,
            'is_active' => true,
        ]);

        $admin = User::factory()->create([
            'group_id' => $group->getKey(),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $meetingType = MeetingType::query()->create([
            'group_id' => $group->getKey(),
            'name' => 'Musy Daerah Terpusat',
            'default_title' => 'Rapat Daerah Terpusat',
            'is_active' => true,
        ]);

        $meeting = Meeting::query()->create([
            'group_id' => $group->getKey(),
            'meeting_type_id' => $meetingType->getKey(),
            'title' => 'Rapat Daerah #1',
            'starts_at' => now()->addDay(),
            'status' => MeetingStatus::Draft,
            'created_by' => $admin->getKey(),
        ]);

        $this->actingAs($admin);

        $this->assertFalse(MeetingResource::shouldRegisterNavigation());

        $this->get(MeetingResource::getUrl('view', ['record' => $meeting]))
            ->assertOk()
            ->assertSee($meetingType->name);

        $this->get(MeetingResource::getUrl('edit', ['record' => $meeting]))
            ->assertOk()
            ->assertSee($meetingType->name);

        $this->get(MeetingTypeResource::getUrl('view', ['record' => $meetingType, 'tab' => 'musyawarah']))
            ->assertOk()
            ->assertSee('Buat Musyawarah')
            ->assertSee('Daftar Musyawarah');

        $this->get(MeetingResource::getUrl('create', ['meeting_type' => $meetingType->uid]))
            ->assertOk()
            ->assertSee('Rapat Daerah Terpusat');
    }
}
