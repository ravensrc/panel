<?php

namespace ravensrc\Repositories\Eloquent;

use ravensrc\Models\User;
use ravensrc\Contracts\Repository\UserRepositoryInterface;

class UserRepository extends EloquentRepository implements UserRepositoryInterface
{
    /**
     * Return the model backing this repository.
     */
    public function model(): string
    {
        return User::class;
    }
}
