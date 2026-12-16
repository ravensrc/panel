<?php

namespace ravensrc\Http\Requests\Api\Application\Nodes;

use ravensrc\Services\Acl\Api\AdminAcl;
use ravensrc\Http\Requests\Api\Application\ApplicationApiRequest;

class DeleteNodeRequest extends ApplicationApiRequest
{
    protected ?string $resource = AdminAcl::RESOURCE_NODES;

    protected int $permission = AdminAcl::WRITE;
}
