<?php

namespace ravensrc\Events\User;

use ravensrc\Models\User;
use ravensrc\Events\Event;
use Illuminate\Queue\SerializesModels;

class Creating extends Event
{
    use SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public User $user)
    {
    }
}
