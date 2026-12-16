<?php

namespace App\Http\Controllers;

use App\Enums\GroupLevel;
use App\Filament\Resources\MeetingTypes\MeetingTypeResource;
use App\Models\Group;
use App\Models\MeetingType;
use App\Models\User;
use App\Services\AttendanceReportService;
use App\Services\ReportExportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceMatrixController extends Controller
{
    public function __invoke(
        Request $request,
        AttendanceReportService $reportService,
        ReportExportService $exportService,
    ): View|StreamedResponse {
        /** @var User $user */
        $user = $request->user();

        if (! $user->isAdmin() && ! $user->isSuperadmin()) {
            abort(403);
        }

        $daerahGroups = $user->isSuperadmin()
            ? Group::query()->where('level', GroupLevel::Daerah)->orderBy('name')->get(['id', 'name'])
            : collect();

        if ($user->isSuperadmin()) {
            $selectedGroupId = $request->filled('group_id')
                ? (int) $request->input('group_id')
                : $daerahGroups->first()?->id;
        } else {
            if ($request->filled('group_id') && ! in_array((int) $request->input('group_id'), $user->accessibleGroupIds(), true)) {
                abort(403);
            }
            $selectedGroupId = $request->filled('group_id')
                ? (int) $request->input('group_id')
                : (int) $user->group_id;
        }

        $meetingTypes = MeetingType::query()
            ->when($selectedGroupId !== null, fn ($q) => $q->where('group_id', $selectedGroupId))
            ->orderBy('name')
            ->get(['id', 'uid', 'name', 'group_id']);

        if ($request->filled('meeting_type_id')) {
            $requestedMtId = (int) $request->input('meeting_type_id');
            if (! $user->isSuperadmin()) {
                $mtGroupId = (int) MeetingType::query()->whereKey($requestedMtId)->value('group_id');
                if ($mtGroupId === 0 || ! in_array($mtGroupId, $user->accessibleGroupIds(), true)) {
                    abort(403);
                }
            }
            $selectedMeetingTypeId = $requestedMtId;
        } else {
            $selectedMeetingTypeId = $meetingTypes->first()?->id;
        }

        $currentYear = (int) now('Asia/Jakarta')->year;
        $year = (int) $request->input('year', $currentYear);
        $years = range($currentYear, $currentYear - 4);

        $snapshotGroupId = $request->filled('snapshot_group_id') ? (int) $request->input('snapshot_group_id') : null;
        $positionName = $request->filled('position_name') ? (string) $request->input('position_name') : null;
        $search = $request->filled('q') ? (string) $request->input('q') : null;

        $selectedGroup = $selectedGroupId !== null ? Group::query()->find($selectedGroupId, ['id', 'name']) : null;
        $selectedMeetingType = $selectedMeetingTypeId !== null ? $meetingTypes->firstWhere('id', $selectedMeetingTypeId) : null;

        if ($request->input('export') === 'xlsx' && $selectedMeetingTypeId !== null) {
            return $exportService->exportAnnualMatrix(
                year: $year,
                meetingTypeId: $selectedMeetingTypeId,
                groupId: $selectedGroupId,
                snapshotGroupId: $snapshotGroupId,
                positionName: $positionName,
                search: $search,
                groupName: $selectedGroup?->name,
                meetingTypeName: $selectedMeetingType?->name,
            );
        }

        $matrix = $selectedMeetingTypeId !== null
            ? $reportService->getAnnualMatrix(
                year: $year,
                meetingTypeId: $selectedMeetingTypeId,
                groupId: $selectedGroupId,
                snapshotGroupId: $snapshotGroupId,
                positionName: $positionName,
                search: $search,
            )
            : ['meetings' => [], 'rows' => [], 'filters' => ['groups' => [], 'positions' => []]];

        $selectedGroup = $selectedGroupId !== null ? Group::query()->find($selectedGroupId, ['id', 'name']) : null;
        $selectedMeetingType = $selectedMeetingTypeId !== null ? $meetingTypes->firstWhere('id', $selectedMeetingTypeId) : null;

        $isLocked = $request->boolean('locked') && $selectedMeetingType !== null;
        $backUrl = $isLocked
            ? MeetingTypeResource::getUrl('view', [
                'record' => $selectedMeetingType,
                'relation' => 'meetings',
            ])
            : url('/admin');
        $backLabel = $isLocked ? 'Kembali ke Jenis Musyawarah' : 'Kembali ke Admin';

        return view('reports.attendance-matrix', [
            'matrix' => $matrix,
            'year' => $year,
            'years' => $years,
            'daerahGroups' => $daerahGroups,
            'selectedGroupId' => $selectedGroupId,
            'selectedGroup' => $selectedGroup,
            'meetingTypes' => $meetingTypes,
            'selectedMeetingTypeId' => $selectedMeetingTypeId,
            'selectedMeetingType' => $selectedMeetingType,
            'snapshotGroupId' => $snapshotGroupId,
            'positionName' => $positionName,
            'search' => $search,
            'isSuperadmin' => $user->isSuperadmin(),
            'isLocked' => $isLocked,
            'backUrl' => $backUrl,
            'backLabel' => $backLabel,
        ]);
    }
}
