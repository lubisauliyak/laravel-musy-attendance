<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Models\Meeting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    public function __construct(
        private readonly AttendanceReportService $attendanceReportService,
    ) {}

    public function exportMeetingAttendanceExcel(Meeting $meeting): StreamedResponse
    {
        $meeting->loadMissing(['group', 'meetingType']);

        $rows = DB::table('meeting_participants as mp')
            ->leftJoin('attendances as a', 'a.meeting_participant_id', '=', 'mp.id')
            ->leftJoin('participants as p', 'p.id', '=', 'mp.participant_id')
            ->leftJoin('positions as pos', 'pos.id', '=', 'p.position_id')
            ->leftJoin('groups as g', 'g.id', '=', 'mp.group_id')
            ->where('mp.meeting_id', $meeting->getKey())
            ->orderByRaw('COALESCE(pos.sort_order, 9999) asc')
            ->orderBy('mp.name')
            ->select([
                'mp.member_code',
                'mp.name',
                'mp.position_name',
                'g.name as group_name',
                'a.status as attendance_status',
                'a.represented_by',
                'a.scanned_at',
            ])
            ->get();

        $total = $rows->count();
        $hadir = $rows->where('attendance_status', AttendanceStatus::Present->value)->count();
        $izin = $rows->where('attendance_status', AttendanceStatus::Excused->value)->count();
        $tidakHadir = $total - $hadir - $izin;

        $filename = 'daftar-hadir-'.Str::slug($meeting->title ?: 'pertemuan').'.xlsx';

        return response()->streamDownload(function () use ($meeting, $rows, $total, $hadir, $izin, $tidakHadir): void {
            $writer = new Writer;
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues(['DAFTAR HADIR PERTEMUAN']));
            $writer->addRow(Row::fromValues(['Judul', $meeting->title]));
            $writer->addRow(Row::fromValues(['Grup', $meeting->group?->name ?? '-']));
            $writer->addRow(Row::fromValues(['Waktu', $meeting->starts_at?->format('d M Y H:i') ?? '-']));
            $writer->addRow(Row::fromValues(['Lokasi', $meeting->location ?? '-']));
            $writer->addRow(Row::fromValues(['Ringkasan', "Target: {$total} | Hadir: {$hadir} | Izin: {$izin} | Tidak Hadir: {$tidakHadir}"]));
            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValues(['No', 'Kode', 'Nama', 'Dapukan', 'Grup', 'Status', 'Utusan / Catatan', 'Waktu Catat']));

            $no = 1;
            foreach ($rows as $row) {
                $statusLabel = match ($row->attendance_status) {
                    AttendanceStatus::Present->value => 'Hadir',
                    AttendanceStatus::Excused->value => 'Izin',
                    default => 'Tidak Hadir',
                };

                $writer->addRow(Row::fromValues([
                    $no++,
                    (string) $row->member_code,
                    (string) $row->name,
                    (string) ($row->position_name ?? '-'),
                    (string) ($row->group_name ?? '-'),
                    $statusLabel,
                    (string) ($row->represented_by ?? '-'),
                    (string) ($row->scanned_at ?? '-'),
                ]));
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportAnnualReportExcel(
        int $year,
        ?int $groupId = null,
        ?int $meetingTypeId = null,
        ?string $level = null,
    ): StreamedResponse {
        $report = $this->attendanceReportService->getAnnualReport(
            year: $year,
            groupId: $groupId,
            meetingTypeId: $meetingTypeId,
            level: $level,
        );

        $filename = "rekap-kehadiran-{$year}.xlsx";

        return response()->streamDownload(function () use ($year, $report): void {
            $writer = new Writer;
            $writer->openToFile('php://output');

            $summary = $report['summary'];

            $writer->addRow(Row::fromValues(["REKAP KEHADIRAN TAHUNAN ({$year})"]));
            $writer->addRow(Row::fromValues([
                'Pertemuan Closed',
                $summary['total_meetings'],
                'Hadir',
                $summary['hadir'],
                'Izin',
                $summary['izin'],
                'Tidak Hadir',
                $summary['tidak_hadir'],
                '% Kehadiran',
                $summary['percentage'].'%',
            ]));
            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValues(['No', 'Kode', 'Nama', 'Dapukan', 'Grup', 'Total Pertemuan', 'Hadir', 'Izin', 'Tidak Hadir', '% Hadir']));

            $no = 1;
            foreach ($report['participants'] as $row) {
                $writer->addRow(Row::fromValues([
                    $no++,
                    $row['member_code'],
                    $row['name'],
                    $row['position_name'],
                    $row['group_name'],
                    $row['total'],
                    $row['hadir'],
                    $row['izin'],
                    $row['tidak_hadir'],
                    $row['percentage'].'%',
                ]));
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function exportAnnualMatrix(
        int $year,
        int $meetingTypeId,
        ?int $groupId = null,
        ?int $snapshotGroupId = null,
        ?string $positionName = null,
        ?string $search = null,
        ?string $groupName = null,
        ?string $meetingTypeName = null,
    ): StreamedResponse {
        $matrix = $this->attendanceReportService->getAnnualMatrix(
            year: $year,
            meetingTypeId: $meetingTypeId,
            groupId: $groupId,
            snapshotGroupId: $snapshotGroupId,
            positionName: $positionName,
            search: $search,
        );

        $slug = Str::slug($meetingTypeName ?? 'matriks-kehadiran');
        $filename = "matriks-kehadiran-{$slug}-{$year}.xlsx";

        return response()->streamDownload(function () use ($matrix, $year, $groupName, $meetingTypeName): void {
            $writer = new Writer;
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues(['Matriks Kehadiran Musyawarah']));
            $writer->addRow(Row::fromValues(['Daerah / Grup', $groupName ?? 'Semua Daerah']));
            $writer->addRow(Row::fromValues(['Jenis Musyawarah', $meetingTypeName ?? '-']));
            $writer->addRow(Row::fromValues(['Tahun', (string) $year]));
            $writer->addRow(Row::fromValues([]));

            $header = ['No', 'Nama Peserta', 'Grup', 'Dapukan'];
            foreach ($matrix['meetings'] as $m) {
                $header[] = $m['label'];
            }
            array_push($header, 'H', 'I', 'TH', '% Hadir');
            $writer->addRow(Row::fromValues($header));

            foreach ($matrix['rows'] as $index => $row) {
                $line = [
                    $index + 1,
                    $row['name'],
                    $row['group_name'],
                    $row['position_name'],
                ];

                foreach ($matrix['meetings'] as $m) {
                    $cell = $row['cells'][$m['id']];
                    $line[] = match ($cell['status']) {
                        'hadir' => $cell['is_represented'] ? "H ({$cell['delegate_label']})" : 'H',
                        'izin' => 'I',
                        'tidak_hadir' => 'TH',
                        default => '-',
                    };
                }

                array_push(
                    $line,
                    $row['hadir'],
                    $row['izin'],
                    $row['tidak_hadir'],
                    number_format($row['percentage'], 1).'%',
                );

                $writer->addRow(Row::fromValues($line));
            }

            $footer = ['', 'Total per Pertemuan', '', 'H/I/TH (%)'];
            foreach ($matrix['meetings'] as $m) {
                $footer[] = "{$m['hadir']}/{$m['izin']}/{$m['tidak_hadir']} (".number_format($m['percentage'], 0).'%)';
            }
            $grandHadir = array_sum(array_column($matrix['rows'], 'hadir'));
            $grandIzin = array_sum(array_column($matrix['rows'], 'izin'));
            $grandTidakHadir = array_sum(array_column($matrix['rows'], 'tidak_hadir'));
            $grandTotal = array_sum(array_column($matrix['rows'], 'total'));
            $grandPct = AttendanceReportService::calculatePercentage($grandHadir, $grandTotal);

            array_push($footer, $grandHadir, $grandIzin, $grandTidakHadir, number_format($grandPct, 1).'%');
            $writer->addRow(Row::fromValues($footer));

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
