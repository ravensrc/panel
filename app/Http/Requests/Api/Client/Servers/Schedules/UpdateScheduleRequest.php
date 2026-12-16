<?php

namespace ravensrc\Http\Requests\Api\Client\Servers\Schedules;

use ravensrc\Models\Permission;

class UpdateScheduleRequest extends StoreScheduleRequest
{
    public function permission(): string
    {
        return Permission::ACTION_SCHEDULE_UPDATE;
    }
}
