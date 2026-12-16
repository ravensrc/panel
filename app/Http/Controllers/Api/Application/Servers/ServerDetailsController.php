<?php

namespace ravensrc\Http\Controllers\Api\Application\Servers;

use ravensrc\Models\Server;
use ravensrc\Services\Servers\BuildModificationService;
use ravensrc\Services\Servers\DetailsModificationService;
use ravensrc\Transformers\Api\Application\ServerTransformer;
use ravensrc\Http\Controllers\Api\Application\ApplicationApiController;
use ravensrc\Http\Requests\Api\Application\Servers\UpdateServerDetailsRequest;
use ravensrc\Http\Requests\Api\Application\Servers\UpdateServerBuildConfigurationRequest;

class ServerDetailsController extends ApplicationApiController
{
    /**
     * ServerDetailsController constructor.
     */
    public function __construct(
        private BuildModificationService $buildModificationService,
        private DetailsModificationService $detailsModificationService,
    ) {
        parent::__construct();
    }

    /**
     * Update the details for a specific server.
     *
     * @throws \ravensrc\Exceptions\DisplayException
     * @throws \ravensrc\Exceptions\Model\DataValidationException
     * @throws \ravensrc\Exceptions\Repository\RecordNotFoundException
     */
    public function details(UpdateServerDetailsRequest $request, Server $server): array
    {
        $updated = $this->detailsModificationService->returnUpdatedModel()->handle(
            $server,
            $request->validated()
        );

        return $this->fractal->item($updated)
            ->transformWith($this->getTransformer(ServerTransformer::class))
            ->toArray();
    }

    /**
     * Update the build details for a specific server.
     *
     * @throws \ravensrc\Exceptions\DisplayException
     * @throws \ravensrc\Exceptions\Model\DataValidationException
     * @throws \ravensrc\Exceptions\Repository\RecordNotFoundException
     */
    public function build(UpdateServerBuildConfigurationRequest $request, Server $server): array
    {
        $server = $this->buildModificationService->handle($server, $request->validated());

        return $this->fractal->item($server)
            ->transformWith($this->getTransformer(ServerTransformer::class))
            ->toArray();
    }
}
