<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\GroupLevel;
use App\Enums\MeetingStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\Group;
use App\Models\Meeting;
use App\Models\MeetingType;
use App\Models\User;
use App\Services\MeetingAttachmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MeetingAttachmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_upload_protected_download_and_delete_attachment(): void
    {
        Storage::fake('private');

        $daerahA = Group::create([
            'name' => 'Daerah A',
            'level' => GroupLevel::Daerah,
            'is_active' => true,
        ]);
        $daerahB = Group::create([
            'name' => 'Daerah B',
            'level' => GroupLevel::Daerah,
            'is_active' => true,
        ]);

        $adminA = User::create([
            'group_id' => $daerahA->id,
            'name' => 'Admin A',
            'email' => 'admin-a@example.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
        $adminB = User::create([
            'group_id' => $daerahB->id,
            'name' => 'Admin B',
            'email' => 'admin-b@example.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $type = MeetingType::create([
            'group_id' => $daerahA->id,
            'name' => 'Musyawarah',
            'level' => GroupLevel::Daerah,
            'is_active' => true,
        ]);

        $meeting = Meeting::create([
            'group_id' => $daerahA->id,
            'meeting_type_id' => $type->id,
            'created_by' => $adminA->id,
            'title' => 'Rapat Lampiran',
            'starts_at' => now(),
            'status' => MeetingStatus::Published,
        ]);

        $service = app(MeetingAttachmentService::class);
        $file = UploadedFile::fake()->create('notulensi.pdf', 100, 'application/pdf');

        $attachment = $service->upload($meeting, $file, $adminA);

        Storage::disk('private')->assertExists($attachment->path);
        $this->assertDatabaseHas('audit_logs', [
            'meeting_id' => $meeting->id,
            'action' => AuditAction::AttachmentUploaded->value,
        ]);

        // Admin daerah lain ditolak (403)
        $this->actingAs($adminB)
            ->get(route('attachments.download', ['attachment' => $attachment]))
            ->assertForbidden();

        // Admin daerah pemilik berhasil unduh (200)
        $this->actingAs($adminA)
            ->get(route('attachments.download', ['attachment' => $attachment]))
            ->assertOk();

        // Hapus lampiran
        $service->delete($attachment, $adminA);
        Storage::disk('private')->assertMissing($attachment->path);
        $this->assertSame(1, AuditLog::where('action', AuditAction::AttachmentDeleted)->count());
    }

    public function test_rejects_oversized_or_disallowed_file(): void
    {
        Storage::fake('private');

        $daerah = Group::create([
            'name' => 'Daerah A',
            'level' => GroupLevel::Daerah,
            'is_active' => true,
        ]);
        $admin = User::create([
            'group_id' => $daerah->id,
            'name' => 'Admin A',
            'email' => 'admin-a2@example.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
        $type = MeetingType::create([
            'group_id' => $daerah->id,
            'name' => 'Musyawarah',
            'level' => GroupLevel::Daerah,
            'is_active' => true,
        ]);
        $meeting = Meeting::create([
            'group_id' => $daerah->id,
            'meeting_type_id' => $type->id,
            'created_by' => $admin->id,
            'title' => 'Rapat Validasi',
            'starts_at' => now(),
            'status' => MeetingStatus::Published,
        ]);

        $service = app(MeetingAttachmentService::class);

        $this->expectException(ValidationException::class);
        $disallowed = UploadedFile::fake()->create('script.exe', 10);
        $service->upload($meeting, $disallowed, $admin);
    }
}
