<?php

namespace App\Http\Controllers\Api;

use App\Enums\AttendanceSource;
use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Models\Meeting;
use App\Models\MeetingParticipant;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class MeetingAttendanceController extends Controller
{
    public function participants(Request $request, Meeting $meeting): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! in_array((int) $meeting->group_id, $user->accessibleGroupIds(), true)) {
            return response()->json(['message' => 'Anda tidak berhak mengakses pertemuan ini.'], 403);
        }

        $query = MeetingParticipant::query()
            ->leftJoin('attendances', 'attendances.meeting_participant_id', '=', 'meeting_participants.id')
            ->where('meeting_participants.meeting_id', $meeting->getKey())
            ->select([
                'meeting_participants.id',
                'meeting_participants.member_code',
                'meeting_participants.name',
                'meeting_participants.group_id',
                'meeting_participants.group_name',
                'meeting_participants.position_name',
                'attendances.status',
                'attendances.represented_by',
            ]);

        if ($request->filled('group_id')) {
            $query->where('meeting_participants.group_id', (int) $request->input('group_id'));
        }

        if ($request->filled('position_name')) {
            $query->where('meeting_participants.position_name', (string) $request->input('position_name'));
        }

        if ($request->filled('q')) {
            $search = trim((string) $request->input('q'));
            $query->where(static function ($sub) use ($search): void {
                $sub->where('meeting_participants.name', 'like', "%{$search}%")
                    ->orWhere('meeting_participants.member_code', 'like', "%{$search}%");
            });
        }

        $participants = $query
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

        return response()->json([
            'participants' => $participants,
            'filters' => [
                'groups' => $groups,
                'positions' => $positions,
            ],
        ]);
    }

    public function store(Request $request, Meeting $meeting, AttendanceService $attendanceService): JsonResponse
    {
        $validated = $request->validate([
            'client_uuid' => ['required', 'uuid'],
            'status' => ['required', Rule::enum(AttendanceStatus::class)],
            'source' => ['required', Rule::enum(AttendanceSource::class)],
            'member_code' => ['required_if:source,qr', 'nullable', 'string', 'max:16'],
            'meeting_participant_id' => ['required_if:source,manual', 'nullable', 'integer'],
            'scanned_at' => ['nullable', 'date'],
            'device_now' => ['nullable', 'date'],
            'represented_by' => ['nullable', 'string', 'max:255'],
        ]);

        /** @var User $user */
        $user = $request->user();

        try {
            $result = $attendanceService->record($meeting, $user, $validated);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $statusCode = $result['outcome'] === 'rejected' ? 422 : 200;

        return response()->json([
            'outcome' => $result['outcome'],
            'message' => $result['message'],
            'reason' => $result['reason'] ?? null,
            'participant' => $result['participant'] !== null ? [
                'id' => $result['participant']->getKey(),
                'member_code' => $result['participant']->member_code,
                'name' => $result['participant']->name,
                'group_name' => $result['participant']->group_name,
                'position_name' => $result['participant']->position_name,
            ] : null,
            'attendance' => $result['attendance'] !== null ? [
                'status' => $result['attendance']->status->value,
                'represented_by' => $result['attendance']->represented_by,
            ] : null,
        ], $statusCode);
    }
}
