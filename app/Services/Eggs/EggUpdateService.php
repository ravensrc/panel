<?php

namespace ravensrc\Services\Eggs;

use ravensrc\Models\Egg;
use ravensrc\Contracts\Repository\EggRepositoryInterface;
use ravensrc\Exceptions\Service\Egg\NoParentConfigurationFoundException;

class EggUpdateService
{
    /**
     * EggUpdateService constructor.
     */
    public function __construct(protected EggRepositoryInterface $repository)
    {
    }

    /**
     * Update a service option.
     *
     * @throws \ravensrc\Exceptions\Model\DataValidationException
     * @throws \ravensrc\Exceptions\Repository\RecordNotFoundException
     * @throws NoParentConfigurationFoundException
     */
    public function handle(Egg $egg, array $data): void
    {
        if (!is_null(array_get($data, 'config_from'))) {
            $parent = (int) $data['config_from'];
            $seen = [$egg->id];
            while ($parent) {
                if (in_array($parent, $seen, true)) {
                    throw new NoParentConfigurationFoundException('An egg cannot inherit from itself.');
                }
                $seen[] = $parent;
                $parent = Egg::whereKey($parent)->value('config_from');
            }
            $results = $this->repository->findCountWhere([

                ['id', '=', array_get($data, 'config_from')],
            ]);

            if ($results !== 1) {
                throw new NoParentConfigurationFoundException(trans('exceptions.nest.egg.must_be_child'));
            }
        }

        // TODO(dane): Once the admin UI is done being reworked and this is exposed
        //  in said UI, remove this so that you can actually update the denylist.
        unset($data['file_denylist']);

        $this->repository->withoutFreshModel()->update($egg->id, $data);
    }
}
