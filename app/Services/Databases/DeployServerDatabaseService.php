<?php

namespace ravensrc\Services\Databases;

use ravensrc\Models\Server;
use Webmozart\Assert\Assert;
use ravensrc\Models\Database;
use ravensrc\Models\DatabaseHost;
use ravensrc\Exceptions\Service\Database\NoSuitableDatabaseHostException;

class DeployServerDatabaseService
{
    /**
     * DeployServerDatabaseService constructor.
     */
    public function __construct(private DatabaseManagementService $managementService)
    {
    }

    /**
     * @throws \Throwable
     * @throws \ravensrc\Exceptions\Service\Database\TooManyDatabasesException
     * @throws \ravensrc\Exceptions\Service\Database\DatabaseClientFeatureNotEnabledException
     */
    public function handle(Server $server, array $data): Database
    {
        Assert::notEmpty($data['database'] ?? null);
        Assert::notEmpty($data['remote'] ?? null);

        $hosts = DatabaseHost::query()->get()->toBase();
        if ($hosts->isEmpty()) {
            throw new NoSuitableDatabaseHostException();
        }
        $nodeHosts = $hosts->where('node_id', $server->node_id)->toBase();

        if ($nodeHosts->isEmpty() && !config('ravensrc.client_features.databases.allow_random')) {
            throw new NoSuitableDatabaseHostException();
        }


        return $this->managementService->create($server, [
            'database_host_id' => $nodeHosts->isEmpty()
                ? $hosts->random()->id
                : $nodeHosts->random()->id,
            'database' => DatabaseManagementService::generateUniqueDatabaseName($data['database'], $server->id),
            'remote' => $data['remote'],
        ]);
    }
}
