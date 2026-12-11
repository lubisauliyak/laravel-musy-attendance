<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Participant;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_group_scope_isolates_three_level_hierarchy(): void
    {
        $daerahA = Group::factory()->daerah()->create(['name' => 'DAERAH A']);
        $desaA1 = Group::factory()->desa($daerahA)->create(['name' => 'DESA A1']);
        $desaA2 = Group::factory()->desa($daerahA)->create(['name' => 'DESA A2']);
        $kelompokA1 = Group::factory()->kelompok($desaA1)->create(['name' => 'KELOMPOK A1']);
        $kelompokA2 = Group::factory()->kelompok($desaA2)->create(['name' => 'KELOMPOK A2']);

        $daerahB = Group::factory()->daerah()->create(['name' => 'DAERAH B']);

        $position = Position::factory()->create();

        $pDaerahA = Participant::factory()->create(['group_id' => $daerahA->getKey(), 'position_id' => $position->getKey()]);
        $pDesaA1 = Participant::factory()->create(['group_id' => $desaA1->getKey(), 'position_id' => $position->getKey()]);
        $pKelompokA1 = Participant::factory()->create(['group_id' => $kelompokA1->getKey(), 'position_id' => $position->getKey()]);
        $pDesaA2 = Participant::factory()->create(['group_id' => $desaA2->getKey(), 'position_id' => $position->getKey()]);
        $pKelompokA2 = Participant::factory()->create(['group_id' => $kelompokA2->getKey(), 'position_id' => $position->getKey()]);
        $pDaerahB = Participant::factory()->create(['group_id' => $daerahB->getKey(), 'position_id' => $position->getKey()]);

        $userDaerahA = User::factory()->admin()->create(['group_id' => $daerahA->getKey()]);
        $this->actingAs($userDaerahA);
        $visibleForDaerahA = Participant::query()->pluck('id')->all();
        $this->assertEqualsCanonicalizing(
            [$pDaerahA->getKey(), $pDesaA1->getKey(), $pKelompokA1->getKey(), $pDesaA2->getKey(), $pKelompokA2->getKey()],
            $visibleForDaerahA
        );
        $this->assertNotContains($pDaerahB->getKey(), $visibleForDaerahA);

        $userDesaA1 = User::factory()->admin()->create(['group_id' => $desaA1->getKey()]);
        $this->actingAs($userDesaA1);
        $this->assertEqualsCanonicalizing(
            [$pDesaA1->getKey(), $pKelompokA1->getKey()],
            Participant::query()->pluck('id')->all()
        );

        $userKelompokA1 = User::factory()->admin()->create(['group_id' => $kelompokA1->getKey()]);
        $this->actingAs($userKelompokA1);
        $this->assertSame(
            [$pKelompokA1->getKey()],
            Participant::query()->pluck('id')->all()
        );
    }
}
