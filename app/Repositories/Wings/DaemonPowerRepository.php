<?php

namespace ravensrc\Repositories\Wings;

use ravensrc\Models\Server;
use Webmozart\Assert\Assert;
use Psr\Http\Message\ResponseInterface;
use GuzzleHttp\Exception\TransferException;
use ravensrc\Exceptions\Http\Connection\DaemonConnectionException;

/**
 * @method \ravensrc\Repositories\Wings\DaemonPowerRepository setNode(\ravensrc\Models\Node $node)
 * @method \ravensrc\Repositories\Wings\DaemonPowerRepository setServer(\ravensrc\Models\Server $server)
 */
class DaemonPowerRepository extends DaemonRepository
{
    /**
     * Sends a power action to the server instance.
     *
     * @throws DaemonConnectionException
     */
    public function send(string $action): ResponseInterface
    {
        Assert::isInstanceOf($this->server, Server::class);

        try {
            return $this->getHttpClient()->post(
                sprintf('/api/servers/%s/power', $this->server->uuid),
                ['json' => ['action' => $action]]
            );
        } catch (TransferException $exception) {
            throw new DaemonConnectionException($exception);
        }
    }
}
