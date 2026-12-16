<?php

namespace ravensrc\Http\Requests\Api\Client\Servers\Databases;

use ravensrc\Models\Permission;
use ravensrc\Contracts\Http\ClientPermissionsRequest;
use ravensrc\Http\Requests\Api\Client\ClientApiRequest;

class DeleteDatabaseRequest extends ClientApiRequest implements ClientPermissionsRequest
{
    public function permission(): string
    {
        return Permission::ACTION_DATABASE_DELETE;
    }
}
