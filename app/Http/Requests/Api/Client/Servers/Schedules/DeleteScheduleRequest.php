<?php

namespace ravensrc\Http\Requests\Api\Client\Servers\Schedules;

use ravensrc\Models\Permission;

class DeleteScheduleRequest extends ViewScheduleRequest
{
    public function permission(): string
    {
        return Permission::ACTION_SCHEDULE_DELETE;
    }
}
