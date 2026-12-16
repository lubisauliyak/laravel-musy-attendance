<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Enums\MeetingStatus;
use App\Models\Meeting;
use App\Models\MeetingParticipant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LiveAttendanceController extends Controller
{
    public function __invoke(Request $request, Meeting $meeting): View
    {
        Gate::authorize('view', $meeting);

        $meeting->load('group:id,name');

        $summaryRow = DB::table('meeting_participants as mp')
            ->leftJoin('attendances as a', 'a.meeting_participant_id', '=', 'mp.id')
            ->where('mp.meeting_id', $meeting->getKey())
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(CASE WHEN a.status = ? THEN 1 ELSE 0 END), 0) as present_count', [AttendanceStatus::Present->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN a.status = ? THEN 1 ELSE 0 END), 0) as excused_count', [AttendanceStatus::Excused->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN a.id IS NULL THEN 1 ELSE 0 END), 0) as unrecorded_count')
            ->first();

        $query = MeetingParticipant::query()
            ->leftJoin('attendances', 'attendances.meeting_participant_id', '=', 'meeting_participants.id')
            ->leftJoin('meeting_participants as delegate_mp', 'delegate_mp.id', '=', 'attendances.represented_participant_id')
            ->where('meeting_participants.meeting_id', $meeting->getKey())
            ->select([
                'meeting_participants.id',
                'meeting_participants.name',
                'meeting_participants.position_name',
                'meeting_participants.group_name',
                'attendances.status',
                'attendances.represented_by',
                'delegate_mp.name as delegate_name',
                'delegate_mp.position_name as delegate_position_name',
            ]);

        if ($request->filled('group_id')) {
            $query->where('meeting_participants.group_id', (int) $request->input('group_id'));
        }

        if ($request->filled('position_name')) {
            $query->where('meeting_participants.position_name', (string) $request->input('position_name'));
        }

        if ($request->filled('q')) {
            $search = trim((string) $request->input('q'));
            $query->where('meeting_participants.name', 'like', "%{$search}%");
        }

        $participants = $query
            ->orderBy('meeting_participants.group_name')
            ->orderBy('meeting_participants.name')
            ->get();

        $groups = DB::table('meeting_participants')
            ->where('meeting_id', $meeting->getKey())
            ->select(['group_id as id', 'group_name as name'])
            ->distinct()
            ->orderBy('group_name')
            ->get();

        $positions = DB::table('meeting_participants')
            ->where('meeting_id', $meeting->getKey())
            ->select('position_name')
            ->distinct()
            ->orderBy('position_name')
            ->pluck('position_name');

        return view('meetings.live', [
            'meeting' => $meeting,
            'isClosed' => $meeting->status === MeetingStatus::Closed,
            'summary' => [
                'total' => (int) ($summaryRow->total ?? 0),
                'present' => (int) ($summaryRow->present_count ?? 0),
                'excused' => (int) ($summaryRow->excused_count ?? 0),
                'unrecorded' => (int) ($summaryRow->unrecorded_count ?? 0),
            ],
            'participants' => $participants,
            'groups' => $groups,
            'positions' => $positions,
        ]);
    }
}
