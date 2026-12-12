<?php

namespace Database\Seeders;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Enums\GroupLevel;
use App\Enums\MeetingStatus;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Group;
use App\Models\Meeting;
use App\Models\MeetingAgenda;
use App\Models\MeetingParticipant;
use App\Models\MeetingType;
use App\Models\Participant;
use App\Models\Scopes\GroupScope;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

// CARA MENJALANKAN DEMO SEEDER:
// php artisan db:seed --class=DemoSeeder

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(InitialDataSeeder::class);

        $group = Group::query()
            ->where('level', GroupLevel::Daerah)
            ->orderBy('id')
            ->first();

        if ($group === null) {
            return;
        }

        $admin = User::query()
            ->where('group_id', $group->getKey())
            ->where('role', 'admin')
            ->first();

        $scanner = User::query()
            ->where('group_id', $group->getKey())
            ->where('role', 'scanner')
            ->first() ?? $admin;

        $meetingType = MeetingType::withoutGlobalScope(GroupScope::class)
            ->where('group_id', $group->getKey())
            ->first();

        if ($meetingType === null) {
            return;
        }

        $participants = Participant::withoutGlobalScope(GroupScope::class)
            ->where('group_id', $group->getKey())
            ->where('is_active', true)
            ->with('position')
            ->get();

        // 1. Pertemuan Draft
        $draftMeeting = Meeting::withoutGlobalScope(GroupScope::class)->firstOrCreate(
            [
                'group_id' => $group->getKey(),
                'title' => 'Musyawarah Daerah (Draft)',
            ],
            [
                'meeting_type_id' => $meetingType->getKey(),
                'location' => 'Aula Utama Daerah',
                'starts_at' => now()->addDays(7)->setTime(9, 0),
                'ends_at' => now()->addDays(7)->setTime(12, 0),
                'status' => MeetingStatus::Draft,
                'created_by' => $admin?->getKey(),
            ]
        );

        $this->seedAgendas($draftMeeting);

        // 2. Pertemuan Published (sedang berjalan)
        $publishedMeeting = Meeting::withoutGlobalScope(GroupScope::class)->firstOrCreate(
            [
                'group_id' => $group->getKey(),
                'title' => 'Musyawarah Daerah (Berlangsung)',
            ],
            [
                'meeting_type_id' => $meetingType->getKey(),
                'location' => 'Aula Utama Daerah',
                'starts_at' => now()->subHour(),
                'ends_at' => now()->addHours(2),
                'status' => MeetingStatus::Published,
                'published_at' => now()->subHour(),
                'created_by' => $admin?->getKey(),
            ]
        );

        $this->seedAgendas($publishedMeeting);
        $publishedSnapshots = $this->seedSnapshots($publishedMeeting, $participants, $group);

        if ($publishedSnapshots->isNotEmpty() && $scanner !== null) {
            $first = $publishedSnapshots->first();
            Attendance::query()->firstOrCreate(
                [
                    'meeting_id' => $publishedMeeting->getKey(),
                    'meeting_participant_id' => $first->getKey(),
                ],
                [
                    'status' => AttendanceStatus::Present,
                    'source' => AttendanceSource::Qr,
                    'recorded_by' => $scanner->getKey(),
                    'recorded_at' => now()->subMinutes(30),
                    'client_uuid' => (string) Str::uuid(),
                ]
            );
        }

        // 3. Pertemuan Closed (selesai + notulensi + audit log)
        $closedMeeting = Meeting::withoutGlobalScope(GroupScope::class)->firstOrCreate(
            [
                'group_id' => $group->getKey(),
                'title' => 'Musyawarah Daerah (Selesai)',
            ],
            [
                'meeting_type_id' => $meetingType->getKey(),
                'location' => 'Aula Utama Daerah',
                'starts_at' => now()->subDays(14)->setTime(9, 0),
                'ends_at' => now()->subDays(14)->setTime(12, 0),
                'status' => MeetingStatus::Closed,
                'published_at' => now()->subDays(14)->setTime(8, 30),
                'closed_at' => now()->subDays(14)->setTime(12, 15),
                'minutes_text' => "1. Pembukaan dan pembacaan doa.\n2. Evaluasi program kerja bulan berjalan.\n3. Penetapan jadwal musyawarah berikutnya.",
                'created_by' => $admin?->getKey(),
            ]
        );

        $this->seedAgendas($closedMeeting);
        $closedSnapshots = $this->seedSnapshots($closedMeeting, $participants, $group);

        if ($closedSnapshots->count() >= 2 && $scanner !== null) {
            $hadir = $closedSnapshots->get(0);
            $izin = $closedSnapshots->get(1);

            Attendance::query()->firstOrCreate(
                [
                    'meeting_id' => $closedMeeting->getKey(),
                    'meeting_participant_id' => $hadir->getKey(),
                ],
                [
                    'status' => AttendanceStatus::Present,
                    'source' => AttendanceSource::Qr,
                    'recorded_by' => $scanner->getKey(),
                    'recorded_at' => now()->subDays(14)->setTime(9, 5),
                    'client_uuid' => (string) Str::uuid(),
                ]
            );

            Attendance::query()->firstOrCreate(
                [
                    'meeting_id' => $closedMeeting->getKey(),
                    'meeting_participant_id' => $izin->getKey(),
                ],
                [
                    'status' => AttendanceStatus::Excused,
                    'source' => AttendanceSource::Manual,
                    'represented_by' => 'Diwakili perwakilan desa',
                    'recorded_by' => $scanner->getKey(),
                    'recorded_at' => now()->subDays(14)->setTime(9, 10),
                    'client_uuid' => (string) Str::uuid(),
                ]
            );

            AuditLog::query()->firstOrCreate(
                [
                    'meeting_id' => $closedMeeting->getKey(),
                    'action' => 'meeting.closed',
                ],
                [
                    'user_id' => $admin?->getKey(),
                    'meta' => ['note' => 'Demo penutupan pertemuan'],
                    'created_at' => now()->subDays(14)->setTime(12, 15),
                ]
            );
        }
    }

    private function seedAgendas(Meeting $meeting): void
    {
        if ($meeting->agendas()->exists()) {
            return;
        }

        MeetingAgenda::query()->create([
            'meeting_id' => $meeting->getKey(),
            'sort_order' => 1,
            'title' => 'Pembukaan & Evaluasi',
            'description' => 'Review capaian dan kendala lapangan.',
        ]);

        MeetingAgenda::query()->create([
            'meeting_id' => $meeting->getKey(),
            'sort_order' => 2,
            'title' => 'Rencana Tindak Lanjut',
            'description' => 'Pembagian tugas dan jadwal bulan depan.',
        ]);
    }

    /**
     * @param  Collection<int, Participant>  $participants
     * @return Collection<int, MeetingParticipant>
     */
    private function seedSnapshots(Meeting $meeting, $participants, Group $group)
    {
        foreach ($participants as $participant) {
            MeetingParticipant::query()->firstOrCreate(
                [
                    'meeting_id' => $meeting->getKey(),
                    'participant_id' => $participant->getKey(),
                ],
                [
                    'group_id' => $participant->group_id,
                    'name' => $participant->name,
                    'position_name' => $participant->position?->name ?? 'Anggota',
                    'group_name' => $group->name,
                    'level' => $group->level,
                    'member_code' => $participant->member_code,
                ]
            );
        }

        return $meeting->meetingParticipants()->get();
    }
}
