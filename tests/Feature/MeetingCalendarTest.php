<?php

namespace Tests\Feature;

use App\Enums\GroupLevel;
use App\Enums\MeetingStatus;
use App\Enums\UserRole;
use App\Models\Group;
use App\Models\Meeting;
use App\Models\MeetingType;
use App\Models\User;
use App\Services\MeetingAttachmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MeetingCalendarTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_child_sees_own_draft_and_parent_published_only(): void
    {
        $daerah = Group::create(['name' => 'Daerah', 'level' => GroupLevel::Daerah, 'is_active' => true]);
        $desa = Group::create(['name' => 'Desa', 'parent_id' => $daerah->id, 'level' => GroupLevel::Desa, 'is_active' => true]);

        $adminDesa = User::create([
            'group_id' => $desa->id,
            'name' => 'Admin Desa',
            'email' => 'desa@example.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $typeDaerah = MeetingType::create(['group_id' => $daerah->id, 'name' => 'Musda', 'level' => GroupLevel::Daerah, 'is_active' => true]);
        $typeDesa = MeetingType::create(['group_id' => $desa->id, 'name' => 'Musdes', 'level' => GroupLevel::Desa, 'is_active' => true]);

        Meeting::create([
            'group_id' => $daerah->id,
            'meeting_type_id' => $typeDaerah->id,
            'created_by' => $adminDesa->id,
            'title' => 'Draft Daerah Rahasia',
            'starts_at' => now('Asia/Jakarta'),
            'status' => MeetingStatus::Draft,
        ]);

        Meeting::create([
            'group_id' => $daerah->id,
            'meeting_type_id' => $typeDaerah->id,
            'created_by' => $adminDesa->id,
            'title' => 'Published Daerah',
            'starts_at' => now('Asia/Jakarta'),
            'status' => MeetingStatus::Published,
        ]);

        Meeting::create([
            'group_id' => $desa->id,
            'meeting_type_id' => $typeDesa->id,
            'created_by' => $adminDesa->id,
            'title' => 'Draft Desa Sendiri',
            'starts_at' => now('Asia/Jakarta'),
            'status' => MeetingStatus::Draft,
        ]);

        $this->actingAs($adminDesa)
            ->get(route('calendar.show', ['group' => $desa]))
            ->assertOk()
            ->assertSee('Draft Desa Sendiri')
            ->assertSee('Published Daerah')
            ->assertDontSee('Draft Daerah Rahasia');
    }

    public function test_public_preview_toggle_redacts_minutes_until_unlocked_by_token_or_password(): void
    {
        Storage::fake('private');

        $daerah = Group::create([
            'name' => 'Daerah Publik',
            'level' => GroupLevel::Daerah,
            'is_active' => true,
            'is_calendar_public' => false,
            'calendar_preview_password' => Hash::make('rahasia123'),
        ]);

        $admin = User::create([
            'group_id' => $daerah->id,
            'name' => 'Admin',
            'email' => 'admin-cal@example.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $type = MeetingType::create(['group_id' => $daerah->id, 'name' => 'Musda', 'level' => GroupLevel::Daerah, 'is_active' => true]);

        $meeting = Meeting::create([
            'group_id' => $daerah->id,
            'meeting_type_id' => $type->id,
            'created_by' => $admin->id,
            'title' => 'Musyawarah Terbuka',
            'starts_at' => now('Asia/Jakarta'),
            'status' => MeetingStatus::Published,
            'minutes' => 'ISI NOTULENSI SANGAT RAHASIA',
        ]);

        $attachment = app(MeetingAttachmentService::class)->upload(
            $meeting,
            UploadedFile::fake()->create('lampiran.pdf', 50, 'application/pdf'),
            $admin
        );

        // Saat is_calendar_public = false, guest ditolak 403
        $this->get(route('calendar.show', ['group' => $daerah]))->assertForbidden();

        // Aktifkan preview publik
        $daerah->update(['is_calendar_public' => true]);

        // Token salah -> tetap 200 Basic Preview, notulensi tidak dikirim ke DOM
        $this->get(route('calendar.show', ['group' => $daerah, 'k' => 'salah']))
            ->assertOk()
            ->assertSee('Musyawarah Terbuka')
            ->assertDontSee('ISI NOTULENSI SANGAT RAHASIA');

        // Unduh lampiran saat terkunci -> 403
        $this->get(route('calendar.attachments.download', ['group' => $daerah, 'attachment' => $attachment]))
            ->assertForbidden();

        // Buka dengan token ?k= yang valid -> notulensi & lampiran terbuka
        $this->get(route('calendar.show', ['group' => $daerah, 'k' => $daerah->calendarPreviewToken()]))
            ->assertOk()
            ->assertSee('ISI NOTULENSI SANGAT RAHASIA');

        $this->get(route('calendar.attachments.download', ['group' => $daerah, 'attachment' => $attachment]))
            ->assertOk();
    }
}
