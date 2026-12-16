<?php

namespace ravensrc\Http\Requests\Api\Client\Servers\Startup;

use ravensrc\Models\Permission;
use ravensrc\Http\Requests\Api\Client\ClientApiRequest;

class GetStartupRequest extends ClientApiRequest
{
    public function permission(): string
    {
        return Permission::ACTION_STARTUP_READ;
    }
}
