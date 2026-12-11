<?php

use App\Http\Controllers\AuthController;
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
    Route::get('/scan', function () {
        return view('scan.index');
    })->name('scan.index');

    Route::get('/api/ping', function (): JsonResponse {
        return response()->json(['ok' => true]);
    })->middleware('throttle:api')->name('api.ping');
});
