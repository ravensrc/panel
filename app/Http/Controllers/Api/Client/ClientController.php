<?php

namespace ravensrc\Http\Controllers\Api\Client;

use ravensrc\Models\Server;
use ravensrc\Models\Permission;
use ravensrc\Models\EggVariable;
use ravensrc\Models\ServerVariable;
use Spatie\QueryBuilder\QueryBuilder;
use Spatie\QueryBuilder\AllowedFilter;
use ravensrc\Models\Filters\MultiFieldServerFilter;
use ravensrc\Transformers\Api\Client\ServerTransformer;
use ravensrc\Http\Requests\Api\Client\GetServersRequest;

class ClientController extends ClientApiController
{
    /**
     * ClientController constructor.
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Return all the servers available to the client making the API
     * request, including servers the user has access to as a subuser.
     */
    public function index(GetServersRequest $request): array
    {
        $user = $request->user();
        $transformer = $this->getTransformer(ServerTransformer::class);

        // Start the query builder and ensure we eager load any requested relationships from the request.
        $builder = QueryBuilder::for(
            Server::query()->with($this->getIncludesForTransformer($transformer, [
                'node', 'egg.configFrom', 'egg.variables', 'allocation', 'allocations', 'transfer', 'subusers',
            ]))
        )->allowedFilters([
            'uuid',
            'name',
            'description',
            'external_id',
            AllowedFilter::custom('*', new MultiFieldServerFilter()),
        ]);

        $type = $request->input('type');
        // Either return all the servers the user has access to because they are an admin `?type=admin` or
        // just return all the servers the user has access to because they are the owner or a subuser of the
        // server. If ?type=admin-all is passed all servers on the system will be returned to the user, rather
        // than only servers they can see because they are an admin.
        if (in_array($type, ['admin', 'admin-all'])) {
            // If they aren't an admin but want all the admin servers don't fail the request, just
            // make it a query that will never return any results back.
            if (!$user->root_admin) {
                $builder->whereRaw('1 = 2');
            } else {
                $builder = $type === 'admin-all'
                    ? $builder
                    : $builder->whereNotIn('servers.id', $user->accessibleServers()->select('servers.id'));
            }
        } elseif ($type === 'owner') {
            $builder = $builder->where('servers.owner_id', $user->id);
        } else {
            $builder = $builder->whereIn('servers.id', $user->accessibleServers()->select('servers.id'));
        }

        $servers = $builder->paginate(max(1, min($request->integer('per_page', 50), 100)))->appends($request->query());

        // An egg can be shared by servers with different values. Keep each override scoped to its server.
        $values = ServerVariable::query()->whereIn('server_id', $servers->getCollection()->modelKeys())
            ->get(['server_id', 'variable_id', 'variable_value'])->groupBy('server_id');

        foreach ($servers as $server) {
            $server->allocation->setRelation('server', $server);
            foreach ($server->allocations as $allocation) {
                $allocation->setRelation('server', $server);
            }

            $overrides = $values->get($server->id, collect())->pluck('variable_value', 'variable_id');
            $server->setRelation('variables', $server->egg->variables->map(function (EggVariable $variable) use ($overrides) {
                $copy = clone $variable;
                $copy->server_value = $overrides->get($variable->id);

                return $copy;
            }));
        }

        return $this->fractal->transformWith($transformer)->collection($servers)->toArray();
    }

    /**
     * Returns all the subuser permissions available on the system.
     */
    public function permissions(): array
    {
        return [
            'object' => 'system_permissions',
            'attributes' => [
                'permissions' => Permission::permissions(),
            ],
        ];
    }
}
