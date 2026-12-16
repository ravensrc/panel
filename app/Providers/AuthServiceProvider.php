<?php

namespace ravensrc\Providers;

use ravensrc\Models\ApiKey;
use ravensrc\Models\Server;
use Laravel\Sanctum\Sanctum;
use ravensrc\Policies\ServerPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     */
    protected $policies = [
        Server::class => ServerPolicy::class,
    ];

    public function boot(): void
    {
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Logout::class, function ($event) {
            if ($event->guard === 'web') {
                \ravensrc\Services\BrowserSessions::close(request());
            }
        });
        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\CurrentDeviceLogout::class, fn () => \ravensrc\Services\BrowserSessions::close(request()));
        Sanctum::usePersonalAccessTokenModel(ApiKey::class);
    }
}
