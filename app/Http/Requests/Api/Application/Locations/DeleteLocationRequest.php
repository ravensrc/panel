<?php

namespace ravensrc\Http\Requests\Api\Application\Locations;

use ravensrc\Services\Acl\Api\AdminAcl;
use ravensrc\Http\Requests\Api\Application\ApplicationApiRequest;

class DeleteLocationRequest extends ApplicationApiRequest
{
    protected ?string $resource = AdminAcl::RESOURCE_LOCATIONS;

    protected int $permission = AdminAcl::WRITE;
}
