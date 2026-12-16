<?php

namespace App\Http\Controllers;

use App\Enums\MeetingStatus;
use App\Models\Group;
use App\Models\Meeting;
use App\Models\MeetingAttachment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GroupCalendarController extends Controller
{
    public function show(Request $request, Group $group): Response
    {
        $user = Auth::user();
        $isAuthorized = $user instanceof User
            && $user->is_active
            && ($user->isSuperadmin() || in_array((int) $group->getKey(), $user->accessibleGroupIds(), true));

        if (! $isAuthorized && ! $group->is_calendar_public) {
            abort(403, 'Preview kalender publik dinonaktifkan untuk grup ini.');
        }

        $sessionKey = "calendar_unlocked_{$group->uid}";
        $tokenParam = $request->query('k');
        if (is_string($tokenParam) && $group->verifyCalendarPreviewToken($tokenParam)) {
            $request->session()->put($sessionKey, true);
        }

        $isUnlocked = $isAuthorized || (bool) $request->session()->get($sessionKey, false);

        $now = CarbonImmutable::now('Asia/Jakarta');
        $year = max(2020, min(2100, (int) $request->query('year', $now->year)));
        $month = max(1, min(12, (int) $request->query('month', $now->month)));

        $monthStart = CarbonImmutable::create($year, $month, 1, 0, 0, 0, 'Asia/Jakarta');
        $monthEnd = $monthStart->endOfMonth();

        $descendantIds = $group->descendantIdsIncludingSelf();

        $ownQuery = Meeting::withoutGlobalScopes()
            ->with(['group:id,uid,name', 'attachments:id,uid,meeting_id,original_name,size_bytes'])
            ->whereIn('group_id', $descendantIds)
            ->whereBetween('starts_at', [$monthStart->startOfDay(), $monthEnd->endOfDay()])
            ->orderBy('starts_at');

        if (! $isAuthorized) {
            $ownQuery->whereIn('status', [MeetingStatus::Published, MeetingStatus::Closed]);
        }

        $ownMeetings = $ownQuery->get();

        $parentMeetings = collect();
        if ($group->parent_id !== null) {
            $parentMeetings = Meeting::withoutGlobalScopes()
                ->with(['group:id,uid,name'])
                ->where('group_id', $group->parent_id)
                ->where('status', MeetingStatus::Published)
                ->whereBetween('starts_at', [$monthStart->startOfDay(), $monthEnd->endOfDay()])
                ->orderBy('starts_at')
                ->get();
        }

        $events = $ownMeetings
            ->map(fn (Meeting $m): array => $this->formatEvent($m, $group, $isAuthorized, $isUnlocked, false))
            ->merge(
                $parentMeetings->map(fn (Meeting $m): array => $this->formatEvent($m, $group, $isAuthorized, false, true))
            )
            ->sortBy('starts_at_iso')
            ->values()
            ->all();

        $prevMonth = $monthStart->subMonth();
        $nextMonth = $monthStart->addMonth();

        return response()
            ->view('calendar.show', [
                'group' => $group,
                'monthStart' => $monthStart,
                'prevMonth' => $prevMonth,
                'nextMonth' => $nextMonth,
                'events' => $events,
                'isAuthorized' => $isAuthorized,
                'isUnlocked' => $isUnlocked,
                'hasPassword' => filled($group->calendar_preview_password),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function unlock(Request $request, Group $group): RedirectResponse
    {
        if (! $group->is_calendar_public || ! $group->calendar_preview_password) {
            return back()->with('calendar_error', 'Preview berpassword tidak tersedia.');
        }

        $password = (string) $request->input('password', '');
        if ($password === '' || ! Hash::check($password, $group->calendar_preview_password)) {
            return back()->with('calendar_error', 'Password tidak sesuai. Anda tetap dapat melihat preview dasar.');
        }

        $request->session()->put("calendar_unlocked_{$group->uid}", true);

        return back()->with('calendar_success', 'Preview lengkap berhasil dibuka.');
    }

    public function downloadAttachment(Request $request, Group $group, MeetingAttachment $attachment): StreamedResponse
    {
        if (! $group->is_calendar_public) {
            abort(403);
        }

        $isUnlocked = (bool) $request->session()->get("calendar_unlocked_{$group->uid}", false);
        if (! $isUnlocked) {
            abort(403);
        }

        $attachment->loadMissing('meeting');
        $meeting = $attachment->meeting;

        if ($meeting === null || ! in_array($meeting->status, [MeetingStatus::Published, MeetingStatus::Closed], true)) {
            abort(403);
        }

        $descendantIds = $group->descendantIdsIncludingSelf();
        if (! in_array((int) $meeting->group_id, $descendantIds, true)) {
            abort(403);
        }

        if (! Storage::disk($attachment->disk)->exists($attachment->path)) {
            abort(404);
        }

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatEvent(
        Meeting $meeting,
        Group $viewerGroup,
        bool $isAuthorized,
        bool $isUnlocked,
        bool $isParentReference,
    ): array {
        $startsAt = $meeting->starts_at?->timezone('Asia/Jakarta');
        $endsAt = $meeting->ends_at?->timezone('Asia/Jakarta');

        $canOpenAdmin = $isAuthorized && ! $isParentReference;
        $showDetails = ! $isParentReference && $isUnlocked;

        return [
            'uid' => $meeting->uid,
            'title' => $meeting->title,
            'group_name' => $meeting->group?->name ?? '-',
            'group_level' => $meeting->group?->level?->value ?? 'daerah',
            'group_level_label' => $meeting->group?->level?->label() ?? 'Daerah',
            'is_parent' => $isParentReference,
            'status' => $meeting->status->value,
            'status_label' => $meeting->status->getLabel(),
            'status_color' => $meeting->status->getColor(),
            'date' => $startsAt?->format('Y-m-d') ?? '',
            'starts_at_iso' => $startsAt?->toIso8601String() ?? '',
            'time_label' => trim(($startsAt?->format('H:i') ?? '').($endsAt ? ' - '.$endsAt->format('H:i') : '')),
            'date_label' => $startsAt?->translatedFormat('d M Y') ?? '-',
            'location' => $meeting->location ?? '-',
            'admin_url' => $canOpenAdmin ? url("/admin/meetings/{$meeting->uid}") : null,
            'can_view_details' => $showDetails,
            'has_minutes' => filled($meeting->minutes),
            'minutes' => $showDetails ? $meeting->minutes : null,
            'attachments_count' => $isParentReference ? 0 : $meeting->attachments->count(),
            'attachments' => $showDetails
                ? $meeting->attachments->map(fn (MeetingAttachment $att): array => [
                    'name' => $att->original_name,
                    'size' => number_format($att->size_bytes / 1024, 1).' KB',
                    'url' => $isAuthorized
                        ? route('attachments.download', ['attachment' => $att])
                        : route('calendar.attachments.download', ['group' => $viewerGroup, 'attachment' => $att]),
                ])->values()->all()
                : [],
        ];
    }
}
