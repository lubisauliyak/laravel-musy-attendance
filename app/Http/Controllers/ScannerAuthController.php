<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Models\ScannerSession;
use App\Services\AuditLogger;
use App\Services\ScannerSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ScannerAuthController extends Controller
{
    public function claim(Request $request, string $token, ScannerSessionService $service): RedirectResponse
    {
        $session = $service->claim($token);

        if ($session === null || $session->user === null || $session->meeting === null) {
            abort(403, 'Tautan sesi scanner tidak valid, sudah diklaim, atau kedaluwarsa.');
        }

        Auth::login($session->user);
        $request->session()->regenerate();
        $request->session()->put('scanner_session_uid', $session->uid);

        return redirect()->route('scan.show', ['meeting' => $session->meeting]);
    }

    public function status(Request $request): JsonResponse
    {
        $uid = $request->session()->get('scanner_session_uid');
        if (! is_string($uid) || $uid === '') {
            return response()->json(['mode' => 'active']);
        }

        $session = ScannerSession::query()->where('uid', $uid)->first();
        if ($session === null) {
            return response()->json(['mode' => 'revoked']);
        }

        return response()->json(['mode' => $session->mode]);
    }

    public function finalizeRevoke(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        $uid = $request->session()->get('scanner_session_uid');
        if (is_string($uid) && $uid !== '') {
            $session = ScannerSession::query()->with('meeting')->where('uid', $uid)->first();
            if ($session !== null && $request->user() !== null) {
                $auditLogger->log(
                    action: AuditAction::ScannerSessionSynced,
                    user: $request->user(),
                    meeting: $session->meeting,
                    subject: $session,
                    meta: ['session_uid' => $session->uid],
                );
            }
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['ok' => true]);
    }
}
