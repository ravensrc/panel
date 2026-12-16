<?php

namespace ravensrc\Events\Server;

use ravensrc\Events\Event;
use ravensrc\Models\Server;
use Illuminate\Queue\SerializesModels;

class Creating extends Event
{
    use SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(public Server $server)
    {
    }
}
