<?php

namespace ravensrc\Http\Requests\Api\Application\Servers\Databases;

use ravensrc\Services\Acl\Api\AdminAcl;

class ServerDatabaseWriteRequest extends GetServerDatabasesRequest
{
    protected int $permission = AdminAcl::WRITE;
}
