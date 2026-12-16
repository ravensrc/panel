<?php

namespace ravensrc\Tests\Unit\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PHPUnit\Framework\TestCase;
use ravensrc\Http\Middleware\SetSecurityHeaders;

class SetSecurityHeadersTest extends TestCase
{
    public function testDocumentRestrictionsPreserveExplicitPolicies(): void
    {
        $middleware = new SetSecurityHeaders();
        $response = $middleware->handle(Request::create('/'), fn () => new Response());
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('camera=()', $response->headers->get('Permissions-Policy'));
        $policy = "default-src 'none'";
        $response = $middleware->handle(Request::create('/'), fn () => new Response('', 200, ['Content-Security-Policy' => $policy]));
        $this->assertSame($policy, $response->headers->get('Content-Security-Policy'));
    }

    public function testReferrerDefaultsAndExplicitOverrides(): void
    {
        $middleware = new SetSecurityHeaders();
        $response = $middleware->handle(Request::create('/'), fn () => new Response());
        $this->assertSame('strict-origin-when-cross-origin', $response->headers->get('Referrer-Policy'));

        $response = $middleware->handle(Request::create('/'), fn () => new Response('', 200, ['Referrer-Policy' => 'no-referrer']));
        $this->assertSame('no-referrer', $response->headers->get('Referrer-Policy'));
    }
}
