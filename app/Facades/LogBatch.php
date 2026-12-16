<?php

namespace ravensrc\Facades;

use Illuminate\Support\Facades\Facade;
use ravensrc\Services\Activity\ActivityLogBatchService;

class LogBatch extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ActivityLogBatchService::class;
    }
}
