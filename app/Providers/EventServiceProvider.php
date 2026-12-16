<?php

namespace ravensrc\Providers;

use ravensrc\Models\User;
use ravensrc\Models\Server;
use ravensrc\Models\Subuser;
use ravensrc\Models\EggVariable;
use ravensrc\Observers\UserObserver;
use ravensrc\Observers\ServerObserver;
use ravensrc\Observers\SubuserObserver;
use ravensrc\Listeners\TwoFactorListener;
use ravensrc\Listeners\RevocationListener;
use ravensrc\Observers\EggVariableObserver;
use ravensrc\Listeners\AuthenticationListener;
use ravensrc\Events\Server\Installed as ServerInstalledEvent;
use ravensrc\Notifications\ServerInstalled as ServerInstalledNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     */
    protected $listen = [
        ServerInstalledEvent::class => [ServerInstalledNotification::class],
    ];

    protected $subscribe = [
        AuthenticationListener::class,
        RevocationListener::class,
        TwoFactorListener::class,
    ];

    protected static $shouldDiscoverEvents = false;

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        parent::boot();

        User::observe(UserObserver::class);
        Server::observe(ServerObserver::class);
        Subuser::observe(SubuserObserver::class);
        EggVariable::observe(EggVariableObserver::class);
    }
}
