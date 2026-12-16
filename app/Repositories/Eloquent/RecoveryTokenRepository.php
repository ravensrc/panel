<?php

namespace ravensrc\Repositories\Eloquent;

use ravensrc\Models\RecoveryToken;

class RecoveryTokenRepository extends EloquentRepository
{
    public function model(): string
    {
        return RecoveryToken::class;
    }
}
