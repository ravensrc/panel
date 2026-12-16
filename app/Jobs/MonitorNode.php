<?php

namespace ravensrc\Jobs;

use ravensrc\Models\Node;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use ravensrc\Repositories\Wings\DaemonConfigurationRepository;

final class MonitorNode implements ShouldQueue, ShouldBeUnique
{
    use Queueable;
    public int $uniqueFor = 180;
    public int $tries = 1;
    public int $timeout = 75;

    public function __construct(public int $id)
    {
    }

    public function uniqueId(): string
    {
        return (string) $this->id;
    }

    private function failure(\Throwable $e): string
    {
        if ($e instanceof \GuzzleHttp\Exception\RequestException && $e->hasResponse()) {
            return match ($e->getResponse()->getStatusCode()) {
                401 => 'authentication failed',403 => 'access denied',404,405,501 => 'unsupported endpoint',408,504 => 'timeout',
                301,302,307,308 => 'unexpected redirect',default => 'HTTP ' . $e->getResponse()->getStatusCode(),
            };
        }
        if ($e instanceof \GuzzleHttp\Exception\TransferException) {
            $errno = method_exists($e, 'getHandlerContext') ? ($e->getHandlerContext()['errno'] ?? 0) : 0;

            return match ($errno) {
                6 => 'DNS failure',7 => 'unreachable',28 => 'timeout',35,51,58,60,77,83,90,91 => 'TLS failure',
                default => 'connection error',
            };
        }

        return $e instanceof \JsonException || $e instanceof \UnexpectedValueException ? 'invalid response' : 'probe failed';
    }

    public function handle(DaemonConfigurationRepository $repository): void
    {
        $node = Node::find($this->id);
        if (!$node) {
            return;
        }
        $key = 'monitor:node:' . $node->id;
        $start = hrtime(true);
        $sample = ['at' => time(), 'online' => false, 'last' => Cache::get($key)['last'] ?? null];
        $options = ['allow_redirects' => false, 'verify' => true, 'http_errors' => true,
            'timeout' => max(5, min(15, (int) config('ravensrc.guzzle.timeout', 15))),
            'connect_timeout' => max(2, min(5, (int) config('ravensrc.guzzle.connect_timeout', 5)))];
        try {
            $client = $repository->setNode($node)->getHttpClient();
            foreach (['/api/system?v=2', '/api/system'] as $endpoint) {
                try {
                    $info = json_decode((string) $client->get($endpoint, $options)->getBody(), true, 32, JSON_THROW_ON_ERROR);
                    if (!is_string($info['version'] ?? null) || trim($info['version']) === '') {
                        throw new \UnexpectedValueException();
                    }
                    $system = $info['system'] ?? $info;
                    $sample['version'] = $info['version'];
                    $sample['os'] = $system['os'] ?? $system['os_type'] ?? null;
                    $sample['arch'] = $system['architecture'] ?? null;
                    $sample['threads'] = $system['cpu_threads'] ?? $info['cpu_count'] ?? null;
                    $sample['ram'] = $system['memory_bytes'] ?? null;
                    $sample['online'] = true;
                    $sample['latency'] = round((hrtime(true) - $start) / 1e6);
                    break;
                } catch (\Throwable $e) {
                    $reason = $this->failure($e);
                    if (in_array($reason, ['access denied', 'timeout', 'HTTP 502', 'HTTP 503', 'HTTP 429'], true)) {
                        $sample['warning'] = 'System diagnostics: ' . $reason;
                        break;
                    }
                    if (!in_array($reason, ['unsupported endpoint', 'invalid response', 'HTTP 400', 'HTTP 422', 'HTTP 500'], true)) {
                        throw $e;
                    }
                    if ($endpoint === '/api/system') {
                        $sample['warning'] = 'System diagnostics: ' . $reason;
                    }
                }
            }
            // Wings also returns configuration. Retain only aggregated telemetry for this node's servers.
            $owned = $node->servers()->pluck('uuid')->flip();
            $fleetStart = hrtime(true);
            $rows = json_decode((string) $client->get('/api/servers', $options)->getBody(), true, 64, JSON_THROW_ON_ERROR);
            if (!is_array($rows) || !array_is_list($rows)) {
                throw new \UnexpectedValueException();
            }
            $sample['online'] = true;
            $sample['latency'] ??= round((hrtime(true) - $fleetStart) / 1e6);
            $states = [];
            $usage = [];
            foreach ($rows as $row) {
                $uuid = $row['configuration']['uuid'] ?? null;
                if (!$uuid || !isset($owned[$uuid]) || !is_string($row['state'] ?? null)) {
                    continue;
                }
                $states[$uuid] = $row['state'];
                $usage[$uuid] = $row['utilization'] ?? [];
            }
            $sample['states'] = $states;
            if (count($states) !== $owned->count()) {
                $sample['warning'] ??= 'Server telemetry is incomplete.';
            } elseif ($states) {
                foreach (['memory_bytes', 'disk_bytes', 'cpu_absolute'] as $metric) {
                    $values = array_filter(array_column($usage, $metric), 'is_numeric');
                    if (count($values) === count($states)) {
                        $sample[$metric] = array_sum($values);
                    }
                }
            }
        } catch (\Throwable $e) {
            $reason = $this->failure($e);
            if (!$sample['online']) {
                $sample['failure'] = $reason;
            }
            $sample['warning'] = ($sample['online'] ? 'Server telemetry: ' : 'Wings request: ') . $reason;
            if (!$sample['online'] && isset($client) && !in_array($reason, ['TLS failure', 'DNS failure', 'connection error', 'unreachable', 'authentication failed', 'probe failed'], true)) {
                // Some proxies expose the client resource endpoint but omit system and fleet endpoints.
                $uuid = $node->servers()->orderByRaw('status IS NULL DESC')->value('uuid');
                if ($uuid) {
                    try {
                        $probe = hrtime(true);
                        $response = $client->get('/api/servers/' . $uuid, $options);
                        $server = json_decode((string) $response->getBody(), true, 64, JSON_THROW_ON_ERROR);
                        if (is_string($server['state'] ?? null) && ($server['configuration']['uuid'] ?? null) === $uuid) {
                            unset($sample['failure']);
                            $sample['online'] = true;
                            $sample['latency'] = round((hrtime(true) - $probe) / 1e6);
                            $sample['warning'] = 'Server API connected. Node diagnostics: ' . $reason;
                            $sample['states'] = [$uuid => $server['state']];
                        }
                    } catch (\Throwable $error) {
                        $sample['warning'] .= '. Server probe: ' . $this->failure($error);
                    }
                }
            }
        }
        $sample['at'] = time();
        if ($sample['online']) {
            $sample['last'] = time();
        }
        Cache::put($key, $sample, 604800);
    }
}
