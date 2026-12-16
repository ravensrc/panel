<?php

namespace ravensrc\Services\Eggs\Scripts;

use ravensrc\Models\Egg;
use ravensrc\Contracts\Repository\EggRepositoryInterface;
use ravensrc\Exceptions\Service\Egg\InvalidCopyFromException;

class InstallScriptService
{
    /**
     * InstallScriptService constructor.
     */
    public function __construct(protected EggRepositoryInterface $repository)
    {
    }

    /**
     * Modify the install script for a given Egg.
     *
     * @throws \ravensrc\Exceptions\Model\DataValidationException
     * @throws \ravensrc\Exceptions\Repository\RecordNotFoundException
     * @throws InvalidCopyFromException
     */
    public function handle(Egg $egg, array $data): void
    {
        if (!is_null(array_get($data, 'copy_script_from'))) {
            if ((int) $data['copy_script_from'] === $egg->id || !$this->repository->isCopyableScript(array_get($data, 'copy_script_from'))) {
                throw new InvalidCopyFromException(trans('exceptions.nest.egg.invalid_copy_id'));
            }
        }

        $this->repository->withoutFreshModel()->update($egg->id, [
            'script_install' => array_get($data, 'script_install'),
            'script_is_privileged' => array_get($data, 'script_is_privileged', 1),
            'script_entry' => array_get($data, 'script_entry'),
            'script_container' => array_get($data, 'script_container'),
            'copy_script_from' => array_get($data, 'copy_script_from'),
        ]);
    }
}
