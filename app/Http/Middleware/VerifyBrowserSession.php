<?php

namespace ravensrc\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use ravensrc\Services\BrowserSessions as Devices;

final class VerifyBrowserSession
{
    public function handle(Request $request, \Closure $next)
    {
        if (!$request->hasSession()) {
            return $next($request);
        }
        $guard = Auth::guard('web');
        $user = $guard->user();
        $session = $request->session();
        if (!$user || !$session->has($guard->getName())) {
            return $next($request);
        }

        $binding = $session->get(Devices::KEY);
        if ($guard->viaRemember()) {
            $binding = hash('sha256', (string) $request->cookie(Devices::KEY, ''));
        } elseif (!$binding && !$user->tracked_only) {
            // Adopt existing server sessions once. Never adopt an unbound persistent cookie.
            Devices::open($request, $user, null, null);

            return $next($request);
        }
        $query = DB::table('browser_sessions')->where('user_id', $user->id)->where('binding', $binding)
            ->where('expires_at', '>', now())->where('password_stamp', Devices::stamp($user));
        if ($guard->viaRemember()) {
            $query->where('remember', true);
        }
        $device = $query->first();
        if (!$device) {
            $guard->logoutCurrentDevice();
            $session->invalidate();
            $session->regenerateToken();

            return $request->expectsJson() || $request->is('api/*') ? response()->json(['message' => 'Session ended. Sign in again.'], 401) : redirect('/auth/login');
        }
        $session->put(Devices::KEY, $binding);
        if ($guard->viaRemember() || strtotime($device->last_active) <= now()->subSeconds(45)->timestamp || $device->ip !== $request->ip()) {
            $changes = ['last_active' => now(), 'ip' => $request->ip()];
            if (!$device->remember) {
                $changes['expires_at'] = now()->addMinutes(config('session.lifetime'));
            }
            $query->update($changes);
        }

        return $next($request);
    }
}
