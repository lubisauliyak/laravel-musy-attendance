<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Participant;
use App\Models\Position;
use App\Services\QrCardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

class QrCardTest extends TestCase
{
    use RefreshDatabase;

    public function test_generate_png_returns_valid_png_binary(): void
    {
        $participant = Participant::factory()->create();
        $service = new QrCardService;

        $png = $service->generatePng($participant);

        $this->assertSame('PNG', substr($png, 1, 3));
        $this->assertGreaterThan(100, strlen($png));
    }

    public function test_build_filename_sanitizes_and_formats_correctly(): void
    {
        $group = Group::factory()->daerah()->create(['name' => 'SIDOARJO / TENGAH']);
        $position = Position::factory()->create(['name' => 'Ketua:Daerah']);
        $participant = Participant::factory()->create([
            'group_id' => $group->getKey(),
            'position_id' => $position->getKey(),
            'name' => 'Ahmad * Budi?',
        ]);

        $filename = (new QrCardService)->buildFilename($participant);

        $this->assertSame('SIDOARJO_TENGAH_KetuaDaerah_Ahmad_Budi.png', $filename);
    }

    public function test_resolve_batch_filenames_handles_collisions(): void
    {
        $group = Group::factory()->daerah()->create(['name' => 'DAERAH']);
        $position = Position::factory()->create(['name' => 'Pengurus']);

        $p1 = Participant::factory()->create(['group_id' => $group->getKey(), 'position_id' => $position->getKey(), 'name' => 'Sama']);
        $p2 = Participant::factory()->create(['group_id' => $group->getKey(), 'position_id' => $position->getKey(), 'name' => 'Sama']);
        $p3 = Participant::factory()->create(['group_id' => $group->getKey(), 'position_id' => $position->getKey(), 'name' => 'Sama']);

        $result = (new QrCardService)->resolveBatchFilenames(collect([$p1, $p2, $p3]));

        $this->assertSame('DAERAH_Pengurus_Sama.png', $result['files'][0]['filename']);
        $this->assertSame('DAERAH_Pengurus_Sama_2.png', $result['files'][1]['filename']);
        $this->assertSame('DAERAH_Pengurus_Sama_3.png', $result['files'][2]['filename']);
        $this->assertCount(2, $result['conflicts']);
    }

    public function test_chunk_participants_and_create_zip_batch(): void
    {
        $group = Group::factory()->daerah()->create(['name' => 'DAERAH']);
        $position = Position::factory()->create(['name' => 'Anggota']);

        $participants = Participant::factory()->count(3)->create([
            'group_id' => $group->getKey(),
            'position_id' => $position->getKey(),
        ]);

        $service = new QrCardService;
        $chunks = $service->chunkParticipants(collect(range(1, 250)), 100);
        $this->assertCount(3, $chunks);
        $this->assertCount(100, $chunks[0]);
        $this->assertCount(50, $chunks[2]);

        $batch = $service->createZipBatch($participants);

        try {
            $this->assertFileExists($batch['path']);
            $zip = new ZipArchive;
            $this->assertTrue($zip->open($batch['path']) === true);
            $this->assertSame(3, $zip->numFiles);
            $zip->close();
        } finally {
            @unlink($batch['path']);
        }
    }
}
