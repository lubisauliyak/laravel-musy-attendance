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
use App\Services\ScannerSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScannerSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_time_claim_sync_only_on_closed_and_graceful_revoke(): void
    {
        $daerah = Group::create(['name' => 'Daerah Auth', 'level' => GroupLevel::Daerah, 'is_active' => true]);
        $admin = User::create([
            'group_id' => $daerah->id,
            'name' => 'Admin',
            'email' => 'admin-qr@example.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);
        $scanner = User::create([
            'group_id' => $daerah->id,
            'name' => 'Scanner',
            'email' => 'scanner-qr@example.test',
            'password' => bcrypt('password'),
            'role' => UserRole::Scanner,
            'is_active' => true,
        ]);
        $type = MeetingType::create(['group_id' => $daerah->id, 'name' => 'Musda', 'level' => GroupLevel::Daerah, 'is_active' => true]);
        $meeting = Meeting::create([
            'group_id' => $daerah->id,
            'meeting_type_id' => $type->id,
            'created_by' => $admin->id,
            'title' => 'Rapat QR Auth',
            'starts_at' => now(),
            'status' => MeetingStatus::Published,
        ]);

        $service = app(ScannerSessionService::class);
        $created = $service->create($meeting, $scanner);

        // Klaim pertama berhasil & redirect ke scan.show
        $this->get($created['claim_url'])
            ->assertRedirect(route('scan.show', ['meeting' => $meeting]));

        $this->assertAuthenticatedAs($scanner);
        $this->assertSame(1, AuditLog::where('action', AuditAction::ScannerSessionClaimed)->count());

        // Klaim kedua dengan token sama ditolak (403)
        $this->get($created['claim_url'])->assertForbidden();

        // Status sesi aktif
        $this->getJson(route('scan.session.status'))
            ->assertOk()
            ->assertJson(['mode' => 'active']);

        // Pertemuan ditutup -> mode turun ke sync_only
        $service->markClosedSyncOnly($meeting);
        $this->getJson(route('scan.session.status'))
            ->assertOk()
            ->assertJson(['mode' => 'sync_only']);

        // Admin revoke -> status berubah menjadi revoked
        $service->revoke($created['session'], $admin);
        $this->assertSame(1, AuditLog::where('action', AuditAction::ScannerSessionRevoked)->count());

        $this->getJson(route('scan.session.status'))
            ->assertOk()
            ->assertJson(['mode' => 'revoked']);

        // Finalize revoke mencatat log sinkron akhir dan logout
        $this->postJson(route('scan.session.finalize-revoke'))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertGuest();
        $this->assertSame(1, AuditLog::where('action', AuditAction::ScannerSessionSynced)->count());
    }
}
