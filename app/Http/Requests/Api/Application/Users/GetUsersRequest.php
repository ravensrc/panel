<?php

namespace ravensrc\Http\Requests\Api\Application\Users;

use ravensrc\Services\Acl\Api\AdminAcl as Acl;
use ravensrc\Http\Requests\Api\Application\ApplicationApiRequest;

class GetUsersRequest extends ApplicationApiRequest
{
    protected ?string $resource = Acl::RESOURCE_USERS;

    protected int $permission = Acl::READ;
}
