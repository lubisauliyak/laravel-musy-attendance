<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Participant;
use App\Models\Position;
use Database\Seeders\DemoSeeder;
use Database\Seeders\InitialDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Tests\TestCase;

class InitialDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_data_seeder_loads_example_json(): void
    {
        $seeder = new InitialDataSeeder;
        $seeder->run(database_path('seeders/.example/initial.json'));

        $this->assertSame(10, Group::query()->count());
        $this->assertSame(9, Position::query()->count());
        $this->assertSame(14, Participant::query()->count());

        $codes = Participant::query()->pluck('member_code')->all();
        $this->assertCount(14, array_unique($codes));
    }

    public function test_initial_data_seeder_handles_500_participants(): void
    {
        $participants = [];
        for ($i = 1; $i <= 500; $i++) {
            $participants[] = [
                'name' => "Peserta {$i}",
                'group' => 'DAERAH UJI',
                'group_level' => 'daerah',
                'position' => 'Anggota',
                'position_level' => 'daerah',
            ];
        }

        $tempPath = storage_path('framework/testing/initial_500.json');
        File::ensureDirectoryExists(dirname($tempPath));
        File::put($tempPath, json_encode([
            'groups' => [['name' => 'DAERAH UJI', 'level' => 'daerah']],
            'positions' => [['name' => 'Anggota', 'level' => 'daerah']],
            'participants' => $participants,
        ], JSON_THROW_ON_ERROR));

        try {
            (new InitialDataSeeder)->run($tempPath);
        } finally {
            File::delete($tempPath);
        }

        $this->assertSame(500, Participant::query()->count());
    }

    public function test_initial_data_seeder_rolls_back_on_duplicate_or_missing_reference(): void
    {
        $tempPath = storage_path('framework/testing/initial_invalid.json');
        File::ensureDirectoryExists(dirname($tempPath));
        File::put($tempPath, json_encode([
            'groups' => [['name' => 'DAERAH VALID', 'level' => 'daerah']],
            'positions' => [['name' => 'Pengurus', 'level' => 'daerah']],
            'participants' => [
                [
                    'name' => 'Peserta Gagal',
                    'group' => 'GRUP TIDAK ADA',
                    'group_level' => 'daerah',
                    'position' => 'Pengurus',
                    'position_level' => 'daerah',
                ],
            ],
        ], JSON_THROW_ON_ERROR));

        try {
            $this->expectException(RuntimeException::class);
            (new InitialDataSeeder)->run($tempPath);
        } finally {
            File::delete($tempPath);
            $this->assertSame(0, Group::query()->count());
            $this->assertSame(0, Participant::query()->count());
        }
    }

    public function test_demo_seeder_runs_successfully(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertDatabaseHas('meetings', ['title' => 'Musyawarah Daerah (Draft)']);
        $this->assertDatabaseHas('meetings', ['title' => 'Musyawarah Daerah (Berlangsung)']);
        $this->assertDatabaseHas('meetings', ['title' => 'Musyawarah Daerah (Selesai)']);
    }
}
