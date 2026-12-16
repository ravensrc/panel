<?php

namespace ravensrc\Http\Requests\Api\Client\Servers\Settings;

use ravensrc\Models\Server;
use Webmozart\Assert\Assert;
use Illuminate\Validation\Rule;
use ravensrc\Models\Permission;
use ravensrc\Contracts\Http\ClientPermissionsRequest;
use ravensrc\Http\Requests\Api\Client\ClientApiRequest;

class SetDockerImageRequest extends ClientApiRequest implements ClientPermissionsRequest
{
    public function permission(): string
    {
        return Permission::ACTION_STARTUP_DOCKER_IMAGE;
    }

    public function rules(): array
    {
        $server = $this->route()->parameter('server');

        Assert::isInstanceOf($server, Server::class);

        return [
            'docker_image' => ['required', 'string', 'max:191', 'regex:/^[\w#\.\/\- ]*\|?~?[\w\.\/\-:@ ]*$/', Rule::in(array_values($server->egg->docker_images))],
        ];
    }
}
