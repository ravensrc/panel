<?php

namespace ravensrc\Tests\Integration\Http;

use Illuminate\Http\Request;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ErrorPageTest extends HttpTestCase
{
    public function testStandaloneHttpResponses(): void
    {
        foreach ([400, 401, 403, 404, 405, 408, 409, 413, 419, 422, 429, 451, 500, 502, 503, 504, 507] as $code) {
            $error = new HttpException($code, 'private-exception-data');
            $request = Request::create('/admin', 'GET', [], [], [], ['HTTP_ACCEPT' => 'text/html']);
            $response = app(ExceptionHandler::class)->render($request, $error);
            $this->assertSame($code, $response->getStatusCode());
            $this->assertStringContainsString("<strong>$code</strong>", $response->getContent());
            $this->assertStringContainsString('RavenSRC', $response->getContent());
            $this->assertStringNotContainsString('private-exception-data', $response->getContent());
        }
    }
}
