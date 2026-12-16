<?php

namespace ravensrc\Exceptions\Service\Database;

use ravensrc\Exceptions\ravensrcException;

class DatabaseClientFeatureNotEnabledException extends ravensrcException
{
    public function __construct()
    {
        parent::__construct('Client database creation is not enabled in this Panel.');
    }
}
