<?php

namespace ravensrc\Http\Controllers\Api\Application\Users;

use ravensrc\Models\User;
use ravensrc\Transformers\Api\Application\UserTransformer;
use ravensrc\Http\Controllers\Api\Application\ApplicationApiController;
use ravensrc\Http\Requests\Api\Application\Users\GetExternalUserRequest;

class ExternalUserController extends ApplicationApiController
{
    /**
     * Retrieve a specific user from the database using their external ID.
     */
    public function index(GetExternalUserRequest $request, string $external_id): array
    {
        $user = User::query()->where('external_id', $external_id)->firstOrFail();

        return $this->fractal->item($user)
            ->transformWith($this->getTransformer(UserTransformer::class))
            ->toArray();
    }
}
