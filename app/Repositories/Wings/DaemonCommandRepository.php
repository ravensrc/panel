<?php

namespace ravensrc\Repositories\Wings;

use ravensrc\Models\Server;
use Webmozart\Assert\Assert;
use Psr\Http\Message\ResponseInterface;
use GuzzleHttp\Exception\TransferException;
use ravensrc\Exceptions\Http\Connection\DaemonConnectionException;

/**
 * @method \ravensrc\Repositories\Wings\DaemonCommandRepository setNode(\ravensrc\Models\Node $node)
 * @method \ravensrc\Repositories\Wings\DaemonCommandRepository setServer(\ravensrc\Models\Server $server)
 */
class DaemonCommandRepository extends DaemonRepository
{
    /**
     * Sends a command or multiple commands to a running server instance.
     *
     * @throws DaemonConnectionException
     */
    public function send(array|string $command): ResponseInterface
    {
        Assert::isInstanceOf($this->server, Server::class);

        try {
            return $this->getHttpClient()->post(
                sprintf('/api/servers/%s/commands', $this->server->uuid),
                [
                    'json' => ['commands' => is_array($command) ? $command : [$command]],
                ]
            );
        } catch (TransferException $exception) {
            throw new DaemonConnectionException($exception);
        }
    }
}
