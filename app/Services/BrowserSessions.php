<?php

namespace ravensrc\Services;

use ravensrc\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cookie;

final class BrowserSessions
{
    public const KEY = 'raven_browser';
    private const DAYS = 400;

    public static function stamp(User $user): string
    {
        return hash_hmac('sha256', $user->getAuthPassword(), config('app.key'));
    }

    public static function open(Request $request, User $user, ?bool $remember, ?string $method): void
    {
        $secret = Str::random(64);
        $binding = hash('sha256', $secret);
        DB::table('browser_sessions')->insert([
            'id' => (string) Str::uuid(), 'user_id' => $user->id, 'binding' => $binding,
            'password_stamp' => self::stamp($user),
            'agent' => mb_substr($request->userAgent() ?? '', 0, 512), 'ip' => $request->ip(),
            'method' => $method, 'remember' => $remember, 'signed_in' => $method ? now() : null,
            'last_active' => now(), 'expires_at' => $remember ? now()->addDays(self::DAYS) : now()->addMinutes(config('session.lifetime')),
        ]);
        $request->session()->put(self::KEY, $binding);
        if ($remember) {
            Cookie::queue(Cookie::make(self::KEY, $secret, self::DAYS * 1440, config('session.path'), config('session.domain'), config('session.secure') ?? $request->isSecure(), true, false, 'lax'));
        } else {
            Cookie::expire(self::KEY);
        }
    }

    public static function close(Request $request): void
    {
        if ($request->hasSession() && ($key = $request->session()->pull(self::KEY))) {
            DB::table('browser_sessions')->where('binding', $key)->delete();
        }
        Cookie::expire(self::KEY);
    }
}
