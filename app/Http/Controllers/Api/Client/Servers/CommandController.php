<?php

namespace ravensrc\Http\Controllers\Api\Client\Servers;

use ravensrc\Models\Server;
use Illuminate\Http\Response;
use ravensrc\Facades\Activity;
use GuzzleHttp\Exception\BadResponseException;
use ravensrc\Repositories\Wings\DaemonCommandRepository;
use Symfony\Component\HttpKernel\Exception\HttpException;
use ravensrc\Http\Controllers\Api\Client\ClientApiController;
use ravensrc\Http\Requests\Api\Client\Servers\SendCommandRequest;
use ravensrc\Exceptions\Http\Connection\DaemonConnectionException;

class CommandController extends ClientApiController
{
    /**
     * CommandController constructor.
     */
    public function __construct(private DaemonCommandRepository $repository)
    {
        parent::__construct();
    }

    /**
     * Send a command to a running server.
     *
     * @throws DaemonConnectionException
     */
    public function index(SendCommandRequest $request, Server $server): Response
    {
        try {
            $this->repository->setServer($server)->send($request->input('command'));
        } catch (DaemonConnectionException $exception) {
            $previous = $exception->getPrevious();

            if ($previous instanceof BadResponseException) {
                if ($previous->getResponse()->getStatusCode() === Response::HTTP_BAD_GATEWAY) {
                    throw new HttpException(Response::HTTP_BAD_GATEWAY, 'Server must be online in order to send commands.', $exception);
                }
            }

            throw $exception;
        }

        Activity::event('server:console.command')->log();

        return $this->returnNoContent();
    }
}
