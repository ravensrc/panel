<?php

namespace ravensrc\Providers;

use ravensrc\Models;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\URL;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Cache;
use ravensrc\Extensions\Themes\Theme;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Database\Eloquent\Relations\Relation;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\Queue::looping(function () {
            static $last = 0;
            if (time() - $last > 30) {
                Cache::put('raven:worker', $last = time(), 86400);
            }
        });
        foreach ([Models\User::class, Models\Server::class, Models\Egg::class,
            Models\Node::class, Models\Location::class, Models\ApiKey::class,
            Models\Setting::class, Models\Backup::class, Models\DatabaseHost::class] as $resource) {
            $resource::observe(\ravensrc\Observers\WorkspaceObserver::class);
        }

        if (!config('ravensrc.assets.use_hash')) {
            \Illuminate\Support\Facades\Vite::useIntegrityKey(false);
        }

        View::composer('templates.wrapper', \ravensrc\Http\ViewComposers\AssetComposer::class);
        Schema::defaultStringLength(191);

        View::share('appVersion', config('app.version'));

        Paginator::useBootstrap();

        // If the APP_URL value is set with https:// make sure we force it here. Theoretically
        // this should just work with the proxy logic, but there are a lot of cases where it
        // doesn't, and it triggers a lot of support requests, so lets just head it off here.
        //
        if (Str::startsWith(config('app.url') ?? '', 'https://')) {
            URL::forceScheme('https');
        }

        Relation::enforceMorphMap([
            'node' => Models\Node::class,
            'location' => Models\Location::class,
            'database_host' => Models\DatabaseHost::class,
            'setting' => Models\Setting::class,
            'allocation' => Models\Allocation::class,
            'api_key' => Models\ApiKey::class,
            'backup' => Models\Backup::class,
            'database' => Models\Database::class,
            'egg' => Models\Egg::class,
            'egg_variable' => Models\EggVariable::class,
            'schedule' => Models\Schedule::class,
            'server' => Models\Server::class,
            'ssh_key' => Models\UserSSHKey::class,
            'task' => Models\Task::class,
            'user' => Models\User::class,
        ]);
    }

    /**
     * Register application service providers.
     */
    public function register(): void
    {
        \Laravel\Passkeys\Passkeys::ignoreRoutes();
        \Laravel\Passkeys\Passkeys::useUserModel(Models\User::class);

        // Only load the settings service provider if the environment
        // is configured to allow it.
        $installing = $this->app->runningInConsole() && (!config('app.key') || $this->app->environment('testing'));
        if (!$installing && !config('ravensrc.load_environment_only', false)) {
            $this->app->register(SettingsServiceProvider::class);
        }

        $this->app->singleton('extensions.themes', function () {
            return new Theme();
        });
    }
}
