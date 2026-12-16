<?php

namespace ravensrc\Exceptions\Service;

use Illuminate\Http\Response;
use ravensrc\Exceptions\DisplayException;

class HasActiveServersException extends DisplayException
{
    public function getStatusCode(): int
    {
        return Response::HTTP_BAD_REQUEST;
    }
}
