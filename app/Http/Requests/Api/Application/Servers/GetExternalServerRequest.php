<?php

namespace ravensrc\Http\Requests\Api\Application\Servers;

use ravensrc\Services\Acl\Api\AdminAcl;
use ravensrc\Http\Requests\Api\Application\ApplicationApiRequest;

class GetExternalServerRequest extends ApplicationApiRequest
{
    protected ?string $resource = AdminAcl::RESOURCE_SERVERS;

    protected int $permission = AdminAcl::READ;
}
