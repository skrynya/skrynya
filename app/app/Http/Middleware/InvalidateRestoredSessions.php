<?php

namespace App\Http\Middleware;

use App\Services\Backups\BackupRestoreEpoch;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class InvalidateRestoredSessions
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession() || $request->user() === null || BackupRestoreEpoch::matches($request->session())) {
            return $next($request);
        }

        // A stale device must not revoke a remember token issued after the restore.
        Auth::guard('web')->logoutCurrentDevice();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
