<?php

namespace ravensrc\Http\Middleware;

use Illuminate\Http\Request;

class SetSecurityHeaders
{
    private static array $headers = [
        'X-Frame-Options' => 'DENY',
        'Content-Security-Policy' => "base-uri 'self'; object-src 'none'; frame-ancestors 'none'",
        'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        'X-Content-Type-Options' => 'nosniff',
        'X-XSS-Protection' => '1; mode=block',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
    ];

    /**
     * Enforces some basic security headers on all responses returned by the software.
     * If a header has already been set in another location within the code it will be
     * skipped over here.
     *
     * @param (\Closure(mixed): \Illuminate\Http\Response) $next
     */
    public function handle(Request $request, \Closure $next): mixed
    {
        $response = $next($request);

        foreach (self::$headers as $key => $value) {
            if (! $response->headers->has($key)) {
                $response->headers->set($key, $value);
            }
        }

        return $response;
    }
}
