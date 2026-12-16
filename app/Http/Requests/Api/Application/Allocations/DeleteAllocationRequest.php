<?php

namespace ravensrc\Http\Requests\Api\Application\Allocations;

use ravensrc\Services\Acl\Api\AdminAcl;
use ravensrc\Http\Requests\Api\Application\ApplicationApiRequest;

class DeleteAllocationRequest extends ApplicationApiRequest
{
    protected ?string $resource = AdminAcl::RESOURCE_ALLOCATIONS;

    protected int $permission = AdminAcl::WRITE;
}
