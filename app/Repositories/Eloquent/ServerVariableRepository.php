<?php

namespace ravensrc\Repositories\Eloquent;

use ravensrc\Models\ServerVariable;
use ravensrc\Contracts\Repository\ServerVariableRepositoryInterface;

class ServerVariableRepository extends EloquentRepository implements ServerVariableRepositoryInterface
{
    /**
     * Return the model backing this repository.
     */
    public function model(): string
    {
        return ServerVariable::class;
    }
}
