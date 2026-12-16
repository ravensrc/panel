<?php

namespace ravensrc\Http\Controllers\Api\Client\Servers;

use ravensrc\Models\Server;
use ravensrc\Facades\Activity;
use ravensrc\Services\Servers\StartupCommandService;
use ravensrc\Repositories\Eloquent\ServerVariableRepository;
use ravensrc\Transformers\Api\Client\EggVariableTransformer;
use ravensrc\Http\Controllers\Api\Client\ClientApiController;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use ravensrc\Http\Requests\Api\Client\Servers\Startup\GetStartupRequest;
use ravensrc\Http\Requests\Api\Client\Servers\Startup\UpdateStartupVariableRequest;

class StartupController extends ClientApiController
{
    /**
     * StartupController constructor.
     */
    public function __construct(
        private StartupCommandService $startupCommandService,
        private ServerVariableRepository $repository,
    ) {
        parent::__construct();
    }

    /**
     * Update the container command without expanding or recording variable values.
     */
    public function command(\ravensrc\Http\Requests\Api\Client\Servers\Startup\UpdateCommandRequest $request, Server $server): array
    {
        $value = $request->boolean('reset') ? $server->egg->startup : $request->input('command');
        if (!is_string($value) || trim($value) === '') {
            throw new BadRequestHttpException('This egg has no default command.');
        }
        if (!$request->boolean('reset') && $server->egg->variables()->where('user_viewable', false)->exists()) {
            throw new BadRequestHttpException('An administrator must edit commands for eggs with hidden variables.');
        }
        $server->forceFill(['startup' => $value])->saveOrFail();
        Activity::event('server:startup.command')->property('reset', $request->boolean('reset'))->log();

        return ['command' => $value];
    }

    public function index(GetStartupRequest $request, Server $server): array
    {
        $startup = $this->startupCommandService->handle($server);

        return $this->fractal->collection(
            $server->variables()->where('user_viewable', true)->get()
        )
            ->transformWith($this->getTransformer(EggVariableTransformer::class))
            ->addMeta([
                'startup_command' => $startup,
                'docker_images' => $server->egg->docker_images,
                'raw_startup_command' => $server->startup,
            ])
            ->toArray();
    }

    /**
     * Updates a single variable for a server.
     *
     * @throws \Illuminate\Validation\ValidationException
     * @throws \ravensrc\Exceptions\Model\DataValidationException
     * @throws \ravensrc\Exceptions\Repository\RecordNotFoundException
     */
    public function update(UpdateStartupVariableRequest $request, Server $server): array
    {
        $variable = $server->variables()->where('env_variable', $request->input('key'))->first();

        if (is_null($variable) || !$variable->user_viewable) {
            throw new BadRequestHttpException('The environment variable you are trying to edit does not exist.');
        } elseif (!$variable->user_editable) {
            throw new BadRequestHttpException('The environment variable you are trying to edit is read-only.');
        }

        $original = $variable->server_value;

        // Revalidate the variable value using the egg variable specific validation rules for it.
        $this->validate($request, ['value' => $variable->rules]);

        $this->repository->updateOrCreate([
            'server_id' => $server->id,
            'variable_id' => $variable->id,
        ], [
            'variable_value' => $request->input('value') ?? '',
        ]);

        $variable = $variable->refresh();
        $variable->server_value = $request->input('value');

        $startup = $this->startupCommandService->handle($server);

        if ($original !== $request->input('value')) {
            Activity::event('server:startup.edit')
                ->subject($variable)
                ->property([
                    'variable' => $variable->env_variable,
                ])
                ->log();
        }

        return $this->fractal->item($variable)
            ->transformWith($this->getTransformer(EggVariableTransformer::class))
            ->addMeta([
                'startup_command' => $startup,
                'raw_startup_command' => $server->startup,
            ])
            ->toArray();
    }
}
