<?php

namespace ravensrc\Providers;

use Illuminate\Support\ServiceProvider;
use ravensrc\Repositories\Eloquent\EggRepository;
use ravensrc\Repositories\Eloquent\NestRepository;
use ravensrc\Repositories\Eloquent\NodeRepository;
use ravensrc\Repositories\Eloquent\TaskRepository;
use ravensrc\Repositories\Eloquent\UserRepository;
use ravensrc\Repositories\Eloquent\ApiKeyRepository;
use ravensrc\Repositories\Eloquent\ServerRepository;
use ravensrc\Repositories\Eloquent\SessionRepository;
use ravensrc\Repositories\Eloquent\SubuserRepository;
use ravensrc\Repositories\Eloquent\DatabaseRepository;
use ravensrc\Repositories\Eloquent\LocationRepository;
use ravensrc\Repositories\Eloquent\ScheduleRepository;
use ravensrc\Repositories\Eloquent\SettingsRepository;
use ravensrc\Repositories\Eloquent\AllocationRepository;
use ravensrc\Contracts\Repository\EggRepositoryInterface;
use ravensrc\Repositories\Eloquent\EggVariableRepository;
use ravensrc\Contracts\Repository\NestRepositoryInterface;
use ravensrc\Contracts\Repository\NodeRepositoryInterface;
use ravensrc\Contracts\Repository\TaskRepositoryInterface;
use ravensrc\Contracts\Repository\UserRepositoryInterface;
use ravensrc\Repositories\Eloquent\DatabaseHostRepository;
use ravensrc\Contracts\Repository\ApiKeyRepositoryInterface;
use ravensrc\Contracts\Repository\ServerRepositoryInterface;
use ravensrc\Repositories\Eloquent\ServerVariableRepository;
use ravensrc\Contracts\Repository\SessionRepositoryInterface;
use ravensrc\Contracts\Repository\SubuserRepositoryInterface;
use ravensrc\Contracts\Repository\DatabaseRepositoryInterface;
use ravensrc\Contracts\Repository\LocationRepositoryInterface;
use ravensrc\Contracts\Repository\ScheduleRepositoryInterface;
use ravensrc\Contracts\Repository\SettingsRepositoryInterface;
use ravensrc\Contracts\Repository\AllocationRepositoryInterface;
use ravensrc\Contracts\Repository\EggVariableRepositoryInterface;
use ravensrc\Contracts\Repository\DatabaseHostRepositoryInterface;
use ravensrc\Contracts\Repository\ServerVariableRepositoryInterface;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register all the repository bindings.
     */
    public function register(): void
    {
        // Eloquent Repositories
        $this->app->bind(AllocationRepositoryInterface::class, AllocationRepository::class);
        $this->app->bind(ApiKeyRepositoryInterface::class, ApiKeyRepository::class);
        $this->app->bind(DatabaseRepositoryInterface::class, DatabaseRepository::class);
        $this->app->bind(DatabaseHostRepositoryInterface::class, DatabaseHostRepository::class);
        $this->app->bind(EggRepositoryInterface::class, EggRepository::class);
        $this->app->bind(EggVariableRepositoryInterface::class, EggVariableRepository::class);
        $this->app->bind(LocationRepositoryInterface::class, LocationRepository::class);
        $this->app->bind(NestRepositoryInterface::class, NestRepository::class);
        $this->app->bind(NodeRepositoryInterface::class, NodeRepository::class);
        $this->app->bind(ScheduleRepositoryInterface::class, ScheduleRepository::class);
        $this->app->bind(ServerRepositoryInterface::class, ServerRepository::class);
        $this->app->bind(ServerVariableRepositoryInterface::class, ServerVariableRepository::class);
        $this->app->bind(SessionRepositoryInterface::class, SessionRepository::class);
        $this->app->bind(SettingsRepositoryInterface::class, SettingsRepository::class);
        $this->app->bind(SubuserRepositoryInterface::class, SubuserRepository::class);
        $this->app->bind(TaskRepositoryInterface::class, TaskRepository::class);
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
    }
}
