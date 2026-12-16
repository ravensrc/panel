<?php

namespace ravensrc\Http\Controllers\Api\Application\Servers;

use ravensrc\Models\User;
use ravensrc\Models\Server;
use ravensrc\Services\Servers\StartupModificationService;
use ravensrc\Transformers\Api\Application\ServerTransformer;
use ravensrc\Http\Controllers\Api\Application\ApplicationApiController;
use ravensrc\Http\Requests\Api\Application\Servers\UpdateServerStartupRequest;

class StartupController extends ApplicationApiController
{
    /**
     * StartupController constructor.
     */
    public function __construct(private StartupModificationService $modificationService)
    {
        parent::__construct();
    }

    /**
     * Update the startup and environment settings for a specific server.
     *
     * @throws \Illuminate\Validation\ValidationException
     * @throws \ravensrc\Exceptions\Http\Connection\DaemonConnectionException
     * @throws \ravensrc\Exceptions\Model\DataValidationException
     * @throws \ravensrc\Exceptions\Repository\RecordNotFoundException
     */
    public function index(UpdateServerStartupRequest $request, Server $server): array
    {
        $server = $this->modificationService
            ->setUserLevel(User::USER_LEVEL_ADMIN)
            ->handle($server, $request->validated());

        return $this->fractal->item($server)
            ->transformWith($this->getTransformer(ServerTransformer::class))
            ->toArray();
    }
}
