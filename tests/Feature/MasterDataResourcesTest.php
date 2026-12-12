<?php

namespace Tests\Feature;

use App\Filament\Resources\Groups\GroupResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Group;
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
}
