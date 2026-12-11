<?php

namespace App\Http\Controllers;

use App\Enums\MeetingStatus;
use App\Models\Meeting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ScanController extends Controller
{
    public function index(Request $request): View
    {
        $meetings = Meeting::query()
            ->with('group:id,name')
            ->withCount('meetingParticipants')
            ->where('status', MeetingStatus::Published)
            ->orderBy('starts_at')
            ->get();

        return view('scan.index', [
            'meetings' => $meetings,
        ]);
    }

    public function show(Request $request, Meeting $meeting): View
    {
        $meeting->load('group:id,name');

        return view('scan.show', [
            'meeting' => $meeting,
            'isPublished' => $meeting->status === MeetingStatus::Published,
        ]);
    }
}
