<?php

use App\Http\Controllers\Api\MeetingAttendanceController;
use App\Http\Controllers\AttendanceMatrixController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GroupCalendarController;
use App\Http\Controllers\LiveAttendanceController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\ScannerAuthController;
use App\Http\Middleware\EnsureUserIsActive;
use App\Models\MeetingAttachment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('landing');
})->name('landing');

Route::get('/login', function () {
    return redirect()->route('filament.admin.auth.login');
})->name('login');
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('throttle:60,1')->group(function (): void {
    Route::get('/calendar/{group:uid}', [GroupCalendarController::class, 'show'])->name('calendar.show');
    Route::get('/calendar/{group:uid}/attachments/{attachment:uid}', [GroupCalendarController::class, 'downloadAttachment'])
        ->withoutScopedBindings()
        ->name('calendar.attachments.download');
});

Route::post('/calendar/{group:uid}/unlock', [GroupCalendarController::class, 'unlock'])
    ->middleware('throttle:5,1')
    ->name('calendar.unlock');

Route::middleware('throttle:20,1')->group(function (): void {
    Route::get('/scan/claim/{token}', [ScannerAuthController::class, 'claim'])->name('scan.claim');
});

Route::middleware(['auth', EnsureUserIsActive::class])->group(function (): void {
    Route::get('/scan', [ScanController::class, 'index'])->name('scan.index');
    Route::get('/scan/{meeting:uid}', [ScanController::class, 'show'])->name('scan.show');
    Route::get('/api/scan-session/status', [ScannerAuthController::class, 'status'])->name('scan.session.status');
    Route::post('/api/scan-session/finalize-revoke', [ScannerAuthController::class, 'finalizeRevoke'])->name('scan.session.finalize-revoke');
    Route::get('/meetings/{meeting:uid}/live', LiveAttendanceController::class)->name('meetings.live');
    Route::get('/reports/attendance-matrix', AttendanceMatrixController::class)->name('reports.attendance-matrix');
    Route::get('/attachments/{attachment:uid}', function (MeetingAttachment $attachment) {
        /** @var User $user */
        $user = Auth::user();
        $attachment->loadMissing('meeting');

        $meetingGroupId = (int) ($attachment->meeting?->group_id ?? 0);
        if (! $user->isSuperadmin() && ! in_array($meetingGroupId, $user->accessibleGroupIds(), true)) {
            abort(403);
        }

        if (! Storage::disk($attachment->disk)->exists($attachment->path)) {
            abort(404);
        }

        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name);
    })->name('attachments.download');

    Route::middleware('throttle:api')->group(function (): void {
        Route::get('/api/ping', function (): JsonResponse {
            return response()->json(['ok' => true]);
        })->name('api.ping');

        Route::get('/api/meetings/{meeting:uid}/participants', [MeetingAttendanceController::class, 'participants'])
            ->name('api.meetings.participants');
        Route::post('/api/meetings/{meeting:uid}/attendances', [MeetingAttendanceController::class, 'store'])
            ->name('api.meetings.attendances');
    });
});
