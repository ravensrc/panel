<?php

namespace ravensrc\Http\Requests\Api\Application\Users;

use ravensrc\Services\Acl\Api\AdminAcl;
use ravensrc\Http\Requests\Api\Application\ApplicationApiRequest;

class GetExternalUserRequest extends ApplicationApiRequest
{
    protected ?string $resource = AdminAcl::RESOURCE_USERS;

    protected int $permission = AdminAcl::READ;
}
