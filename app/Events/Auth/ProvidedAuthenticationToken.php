<?php

namespace ravensrc\Events\Auth;

use ravensrc\Models\User;
use ravensrc\Events\Event;

class ProvidedAuthenticationToken extends Event
{
    public function __construct(public User $user, public bool $recovery = false)
    {
    }
}
