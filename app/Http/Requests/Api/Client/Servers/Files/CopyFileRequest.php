<?php

namespace ravensrc\Http\Requests\Api\Client\Servers\Files;

use ravensrc\Models\Permission;
use ravensrc\Contracts\Http\ClientPermissionsRequest;
use ravensrc\Http\Requests\Api\Client\ClientApiRequest;

class CopyFileRequest extends ClientApiRequest implements ClientPermissionsRequest
{
    public function permission(): string
    {
        return Permission::ACTION_FILE_CREATE;
    }

    public function rules(): array
    {
        return [
            'location' => 'required|string',
        ];
    }
}
