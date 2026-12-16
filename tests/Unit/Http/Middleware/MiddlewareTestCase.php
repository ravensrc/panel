<?php

namespace ravensrc\Tests\Unit\Http\Middleware;

use ravensrc\Tests\TestCase;
use ravensrc\Tests\Traits\Http\RequestMockHelpers;
use ravensrc\Tests\Traits\Http\MocksMiddlewareClosure;
use ravensrc\Tests\Assertions\MiddlewareAttributeAssertionsTrait;

abstract class MiddlewareTestCase extends TestCase
{
    use MiddlewareAttributeAssertionsTrait;
    use MocksMiddlewareClosure;
    use RequestMockHelpers;

    /**
     * Setup tests with a mocked request object and normal attributes.
     */
    public function setUp(): void
    {
        parent::setUp();

        $this->buildRequestMock();
    }
}
