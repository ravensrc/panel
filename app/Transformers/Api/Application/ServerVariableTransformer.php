<?php

namespace ravensrc\Transformers\Api\Application;

use ravensrc\Models\EggVariable;
use League\Fractal\Resource\Item;
use ravensrc\Models\ServerVariable;
use ravensrc\Services\Acl\Api\AdminAcl;
use League\Fractal\Resource\NullResource;

class ServerVariableTransformer extends BaseTransformer
{
    /**
     * List of resources that can be included.
     */
    protected array $availableIncludes = ['parent'];

    /**
     * Return the resource name for the JSONAPI output.
     */
    public function getResourceName(): string
    {
        return ServerVariable::RESOURCE_NAME;
    }

    /**
     * Return a generic transformed server variable array.
     */
    public function transform(EggVariable $variable): array
    {
        return $variable->toArray();
    }

    /**
     * Return the parent service variable data.
     *
     * @throws \ravensrc\Exceptions\Transformer\InvalidTransformerLevelException
     */
    public function includeParent(EggVariable $variable): Item|NullResource
    {
        if (!$this->authorize(AdminAcl::RESOURCE_EGGS)) {
            return $this->null();
        }

        // The server relation already returns the egg definition with an extra server-specific value.
        $definition = clone $variable;
        $definition->makeHidden('server_value');

        return $this->item($definition, $this->makeTransformer(EggVariableTransformer::class), 'variable');
    }
}
