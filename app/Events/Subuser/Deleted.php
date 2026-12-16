<?php

namespace ravensrc\Events\Subuser;

use ravensrc\Events\Event;
use ravensrc\Models\Subuser;
use Illuminate\Queue\SerializesModels;

class Deleted extends Event
{
    use SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public Subuser $subuser)
    {
    }
}
