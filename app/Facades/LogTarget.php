<?php

namespace ravensrc\Facades;

use Illuminate\Support\Facades\Facade;
use ravensrc\Services\Activity\ActivityLogTargetableService;

/**
 * @mixin \ravensrc\Services\Activity\ActivityLogTargetableService
 */
class LogTarget extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ActivityLogTargetableService::class;
    }
}
