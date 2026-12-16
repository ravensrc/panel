<?php

namespace ravensrc\Http\Controllers\Api\Application\Nests;

use ravensrc\Models\Egg;
use ravensrc\Models\Nest;
use ravensrc\Transformers\Api\Application\EggTransformer;
use ravensrc\Http\Requests\Api\Application\Nests\Eggs\GetEggRequest;
use ravensrc\Http\Requests\Api\Application\Nests\Eggs\GetEggsRequest;
use ravensrc\Http\Controllers\Api\Application\ApplicationApiController;

class EggController extends ApplicationApiController
{
    /**
     * Return all eggs that exist for a given nest.
     */
    public function index(GetEggsRequest $request, ?Nest $nest = null): array
    {
        return $this->fractal->collection($nest ? $nest->eggs : Egg::orderBy('name')->get())
            ->transformWith($this->getTransformer(EggTransformer::class))
            ->toArray();
    }

    /**
     * Return a single egg that exists on the specified nest.
     */
    public function show(GetEggRequest $request, Egg $egg): array
    {
        return $this->fractal->item($egg)->transformWith($this->getTransformer(EggTransformer::class))->toArray();
    }

    public function view(GetEggRequest $request, Nest $nest, Egg $egg): array
    {
        return $this->fractal->item($egg)
            ->transformWith($this->getTransformer(EggTransformer::class))
            ->toArray();
    }
}
