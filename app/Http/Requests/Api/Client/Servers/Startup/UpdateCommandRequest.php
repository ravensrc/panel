<?php

namespace ravensrc\Http\Requests\Api\Client\Servers\Startup;

use ravensrc\Models\Permission;
use ravensrc\Http\Requests\Api\Client\ClientApiRequest;

class UpdateCommandRequest extends ClientApiRequest
{
    public function permission(): string
    {
        return Permission::ACTION_STARTUP_COMMAND;
    }

    public function rules(): array
    {
        return [
            'reset' => 'required|boolean',
            'command' => ['required_unless:reset,true', 'nullable', 'string', 'max:4096', 'not_regex:/[\x00-\x1f\x7f]/'],
        ];
    }
}
