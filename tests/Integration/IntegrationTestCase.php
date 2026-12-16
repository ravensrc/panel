<?php

namespace ravensrc\Tests\Integration;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use ravensrc\Tests\TestCase;
use ravensrc\Events\ActivityLogged;
use Illuminate\Support\Facades\Event;
use ravensrc\Tests\Assertions\AssertsActivityLogged;
use ravensrc\Tests\Traits\Integration\CreatesTestModels;
use ravensrc\Transformers\Api\Application\BaseTransformer;

abstract class IntegrationTestCase extends TestCase
{
    use CreatesTestModels;
    use AssertsActivityLogged;

    protected $defaultHeaders = [
        'Accept' => 'application/json',
    ];

    public function setUp(): void
    {
        parent::setUp();

        Event::fake(ActivityLogged::class);
    }

    /**
     * Return an ISO-8601 formatted timestamp to use in the API response.
     */
    protected function formatTimestamp(string $timestamp): string
    {
        return CarbonImmutable::createFromFormat(CarbonInterface::DEFAULT_TO_STRING_FORMAT, $timestamp)
            ->setTimezone(BaseTransformer::RESPONSE_TIMEZONE)
            ->toAtomString();
    }
}
