<?php

use App\Http\Controllers\Api\MeetingAttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LiveAttendanceController;
use App\Http\Controllers\ScanController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', EnsureUserIsActive::class])->group(function (): void {
    Route::get('/scan', [ScanController::class, 'index'])->name('scan.index');
    Route::get('/scan/{meeting:uid}', [ScanController::class, 'show'])->name('scan.show');
    Route::get('/meetings/{meeting:uid}/live', LiveAttendanceController::class)->name('meetings.live');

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
