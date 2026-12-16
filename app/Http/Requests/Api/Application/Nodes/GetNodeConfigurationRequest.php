<?php

namespace ravensrc\Http\Requests\Api\Application\Nodes;

use ravensrc\Services\Acl\Api\AdminAcl;

class GetNodeConfigurationRequest extends GetNodesRequest
{
    protected int $permission = AdminAcl::WRITE;
}
