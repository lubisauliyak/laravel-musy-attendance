<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\GroupLevel;
use App\Enums\MeetingStatus;
use App\Models\Meeting;
use App\Models\MeetingParticipant;
use App\Models\Participant;
use Illuminate\Support\Facades\DB;

class AttendanceReportService
{
    /**
     * Hitung persentase kehadiran berdasarkan aturan terkunci:
     * Hadir / Total Pertemuan Closed yang diikuti (di snapshot) * 100.
     */
    public static function calculatePercentage(int $hadir, int $total): float
    {
        if ($total <= 0) {
            return 0.0;
        }

        return round(($hadir / $total) * 100, 1);
    }

    /**
     * Rekap tahunan & tren antar pertemuan berbasis snapshot meeting_participants.
     *
     * @return array{
     *     summary: array{total_meetings: int, total_snapshots: int, hadir: int, izin: int, tidak_hadir: int, percentage: float},
     *     participants: list<array{participant_id: int, member_code: string, name: string, position_name: string, group_name: string, sort_order: int, total: int, hadir: int, izin: int, tidak_hadir: int, percentage: float}>,
     *     trends: list<array{meeting_id: int, uid: string, title: string, starts_at: string, total: int, hadir: int, izin: int, tidak_hadir: int, percentage: float}>
     * }
     */
    public function getAnnualReport(
        int $year,
        ?int $groupId = null,
        ?int $meetingTypeId = null,
        ?string $level = null,
    ): array {
        $meetings = Meeting::query()
            ->where('status', MeetingStatus::Closed)
            ->whereYear('starts_at', $year)
            ->when($groupId !== null, fn ($q) => $q->where('group_id', $groupId))
            ->when($meetingTypeId !== null, fn ($q) => $q->where('meeting_type_id', $meetingTypeId))
            ->orderBy('starts_at')
            ->get(['id', 'uid', 'title', 'starts_at', 'group_id']);

        if ($meetings->isEmpty()) {
            return [
                'summary' => [
                    'total_meetings' => 0,
                    'total_snapshots' => 0,
                    'hadir' => 0,
                    'izin' => 0,
                    'tidak_hadir' => 0,
                    'percentage' => 0.0,
                ],
                'participants' => [],
                'trends' => [],
            ];
        }

        $meetingIds = $meetings->pluck('id')->all();
        $present = AttendanceStatus::Present->value;
        $excused = AttendanceStatus::Excused->value;

        $meetingStats = DB::table('meeting_participants as mp')
            ->leftJoin('attendances as a', 'a.meeting_participant_id', '=', 'mp.id')
            ->whereIn('mp.meeting_id', $meetingIds)
            ->when($level !== null && $level !== '', fn ($q) => $q->where('mp.level', $level))
            ->groupBy('mp.meeting_id')
            ->select([
                'mp.meeting_id',
                DB::raw('COUNT(mp.id) as total_count'),
                DB::raw("SUM(CASE WHEN a.status = '{$present}' THEN 1 ELSE 0 END) as hadir_count"),
                DB::raw("SUM(CASE WHEN a.status = '{$excused}' THEN 1 ELSE 0 END) as izin_count"),
            ])
            ->get()
            ->keyBy('meeting_id');

        $trends = [];
        $validMeetingCount = 0;
        $totalSnapshots = 0;
        $totalHadir = 0;
        $totalIzin = 0;

        foreach ($meetings as $meeting) {
            $stat = $meetingStats->get($meeting->id);

            // Pertemuan Closed dengan 0 snapshot dilewati sesuai aturan terkunci.
            if ($stat === null || (int) $stat->total_count === 0) {
                continue;
            }

            $validMeetingCount++;
            $mTotal = (int) $stat->total_count;
            $mHadir = (int) $stat->hadir_count;
            $mIzin = (int) $stat->izin_count;
            $mTidakHadir = $mTotal - $mHadir - $mIzin;

            $totalSnapshots += $mTotal;
            $totalHadir += $mHadir;
            $totalIzin += $mIzin;

            $trends[] = [
                'meeting_id' => (int) $meeting->id,
                'uid' => (string) $meeting->uid,
                'title' => (string) $meeting->title,
                'starts_at' => $meeting->starts_at?->format('d M Y') ?? '-',
                'total' => $mTotal,
                'hadir' => $mHadir,
                'izin' => $mIzin,
                'tidak_hadir' => $mTidakHadir,
                'percentage' => self::calculatePercentage($mHadir, $mTotal),
            ];
        }

        $totalTidakHadir = $totalSnapshots - $totalHadir - $totalIzin;

        $participants = DB::table('meeting_participants as mp')
            ->leftJoin('attendances as a', 'a.meeting_participant_id', '=', 'mp.id')
            ->leftJoin('participants as p', 'p.id', '=', 'mp.participant_id')
            ->leftJoin('positions as pos', 'pos.id', '=', 'p.position_id')
            ->leftJoin('groups as g', 'g.id', '=', 'mp.group_id')
            ->whereIn('mp.meeting_id', $meetingIds)
            ->when($level !== null && $level !== '', fn ($q) => $q->where('mp.level', $level))
            ->groupBy('mp.participant_id', 'mp.member_code', 'mp.name', 'mp.position_name', 'g.name', 'pos.sort_order')
            ->orderByRaw('COALESCE(pos.sort_order, 9999) asc')
            ->orderBy('mp.name')
            ->select([
                'mp.participant_id',
                'mp.member_code',
                'mp.name',
                'mp.position_name',
                'g.name as group_name',
                DB::raw('COALESCE(pos.sort_order, 9999) as sort_order'),
                DB::raw('COUNT(mp.id) as total_count'),
                DB::raw("SUM(CASE WHEN a.status = '{$present}' THEN 1 ELSE 0 END) as hadir_count"),
                DB::raw("SUM(CASE WHEN a.status = '{$excused}' THEN 1 ELSE 0 END) as izin_count"),
            ])
            ->get()
            ->map(function (object $row): array {
                $total = (int) $row->total_count;
                $hadir = (int) $row->hadir_count;
                $izin = (int) $row->izin_count;

                return [
                    'participant_id' => (int) $row->participant_id,
                    'member_code' => (string) ($row->member_code ?? ''),
                    'name' => (string) ($row->name ?? ''),
                    'position_name' => (string) ($row->position_name ?? '-'),
                    'group_name' => (string) ($row->group_name ?? '-'),
                    'sort_order' => (int) ($row->sort_order ?? 9999),
                    'total' => $total,
                    'hadir' => $hadir,
                    'izin' => $izin,
                    'tidak_hadir' => $total - $hadir - $izin,
                    'percentage' => self::calculatePercentage($hadir, $total),
                ];
            })
            ->all();

        return [
            'summary' => [
                'total_meetings' => $validMeetingCount,
                'total_snapshots' => $totalSnapshots,
                'hadir' => $totalHadir,
                'izin' => $totalIzin,
                'tidak_hadir' => $totalTidakHadir,
                'percentage' => self::calculatePercentage($totalHadir, $totalSnapshots),
            ],
            'participants' => $participants,
            'trends' => $trends,
        ];
    }

    /**
     * Ringkasan kehadiran per peserta dari snapshot meeting_participants + attendances.
     *
     * @return array{
     *     total_meetings: int,
     *     hadir: int,
     *     izin: int,
     *     tidak_hadir: int,
     *     percentage: float,
     *     daerah_hadir: int,
     *     daerah_total: int,
     *     desa_hadir: int,
     *     desa_total: int,
     *     history: list<array{meeting_uid: string, meeting_title: string, meeting_type: string, level: string, starts_at: string, status: string, represented_by: ?string}>
     * }
     */
    public function getParticipantSummary(Participant $participant): array
    {
        $rows = MeetingParticipant::query()
            ->with(['meeting.meetingType', 'attendance'])
            ->where('participant_id', $participant->getKey())
            ->whereHas('meeting', fn ($q) => $q->where('status', MeetingStatus::Closed))
            ->get()
            ->sortByDesc(fn (MeetingParticipant $mp) => $mp->meeting?->starts_at?->timestamp ?? 0);

        $total = $rows->count();
        $hadir = 0;
        $izin = 0;
        $daerahTotal = 0;
        $daerahHadir = 0;
        $desaTotal = 0;
        $desaHadir = 0;
        $history = [];

        foreach ($rows as $row) {
            $status = $row->attendance?->status;
            $isHadir = $status === AttendanceStatus::Present;
            $isIzin = $status === AttendanceStatus::Excused;

            if ($isHadir) {
                $hadir++;
            } elseif ($isIzin) {
                $izin++;
            }

            $levelValue = $row->level instanceof GroupLevel ? $row->level->value : (string) $row->level;

            if ($levelValue === GroupLevel::Daerah->value) {
                $daerahTotal++;
                if ($isHadir) {
                    $daerahHadir++;
                }
            } elseif ($levelValue === GroupLevel::Desa->value) {
                $desaTotal++;
                if ($isHadir) {
                    $desaHadir++;
                }
            }

            $history[] = [
                'meeting_uid' => (string) ($row->meeting?->uid ?? ''),
                'meeting_title' => (string) ($row->meeting?->title ?? '-'),
                'meeting_type' => (string) ($row->meeting?->meetingType?->name ?? '-'),
                'level' => $levelValue !== '' ? ucfirst($levelValue) : '-',
                'starts_at' => $row->meeting?->starts_at?->format('d M Y H:i') ?? '-',
                'status' => $status?->label() ?? 'Tidak Hadir',
                'represented_by' => $row->attendance?->represented_by,
            ];
        }

        return [
            'total_meetings' => $total,
            'hadir' => $hadir,
            'izin' => $izin,
            'tidak_hadir' => $total - $hadir - $izin,
            'percentage' => self::calculatePercentage($hadir, $total),
            'daerah_hadir' => $daerahHadir,
            'daerah_total' => $daerahTotal,
            'desa_hadir' => $desaHadir,
            'desa_total' => $desaTotal,
            'history' => $history,
        ];
    }
}
