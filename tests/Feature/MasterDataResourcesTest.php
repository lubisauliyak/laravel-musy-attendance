<?php

namespace Tests\Feature;

use App\Filament\Resources\Groups\GroupResource;
use App\Models\Group;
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

    public function test_group_resource_only_queries_daerah_level(): void
    {
        $daerah = Group::factory()->daerah()->create();
        $desa = Group::factory()->desa($daerah)->create();
        $kelompok = Group::factory()->kelompok($desa)->create();

        $ids = GroupResource::getEloquentQuery()->pluck('id')->all();

        $this->assertContains($daerah->getKey(), $ids);
        $this->assertNotContains($desa->getKey(), $ids);
        $this->assertNotContains($kelompok->getKey(), $ids);
    }
}
