<?php

namespace ravensrc\Services;

use ravensrc\Models\Node;
use ravensrc\Jobs\MonitorNode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use ravensrc\Services\Helpers\SoftwareVersionService;

final class Monitor
{
    public function __construct(private SoftwareVersionService $versions)
    {
    }

    public function collect(): void
    {
        $checks = [];
        $check = function ($name, $probe, $hint) use (&$checks) {
            $start = hrtime(true);
            try {
                [$state, $detail] = $probe();
            } catch (\Throwable) {
                $state = 'critical';
                $detail = 'Probe failed';
            }
            $checks[] = compact('name', 'state', 'detail', 'hint') + [
                'ms' => round((hrtime(true) - $start) / 1e6, 1), 'at' => now()->toIso8601String(),
            ];
        };
        $check('Database', function () {
            DB::selectOne('SELECT 1');

            return ['healthy', 'Query completed'];
        }, 'Check the configured database host and service.');
        $check('Cache', function () {
            $key = 'health:' . bin2hex(random_bytes(12));
            Cache::put($key, 1, 15);

            return Cache::pull($key) == 1 ? ['healthy', config('cache.default')] : ['critical', 'Read after write failed'];
        }, 'Check cache credentials and write access.');
        foreach (['scheduler' => 'Laravel scheduler', 'worker' => 'Queue worker'] as $id => $label) {
            $check($label, function () use ($id) {
                $last = Cache::get('raven:' . $id);
                if (!$last) {
                    return ['unavailable', 'No heartbeat recorded'];
                }
                $age = max(0, time() - $last);

                return [$age < 180 ? 'healthy' : 'warning', "Heartbeat $age seconds ago"];
            }, 'Verify the scheduler, worker and shared cache. Restart long-running workers after deployments.');
        }
        $check('Failed jobs', function () {
            $count = DB::table(config('queue.failed.table', 'failed_jobs'))->count();

            return [$count ? 'warning' : 'healthy', "$count failed jobs"];
        }, 'Inspect failed jobs and correct their cause before retrying.');
        $check('Storage', function () {
            $free = disk_free_space(storage_path());
            $total = disk_total_space(storage_path());
            if (!$total || $free === false) {
                return ['unavailable', 'Filesystem data unavailable'];
            }

            return [$free / $total < .05 ? 'critical' : ($free / $total < .15 ? 'warning' : 'healthy'),
                round($free / 1073741824, 1) . ' GiB available of ' . round($total / 1073741824, 1) . ' GiB'];
        }, 'Review old backups and log retention.');
        $check('Application', fn () => [config('app.debug') ? 'warning' : 'healthy',
            app()->environment() . ' / PHP ' . PHP_VERSION . ' / debug ' . (config('app.debug') ? 'on' : 'off')], 'Disable debug mode on public installations.');
        $check('Image processing', fn () => extension_loaded('gd') ? ['healthy', 'GD available'] : ['critical', 'GD missing'], 'Enable PHP GD and reload PHP.');
        $check('Mail configuration', fn () => in_array(config('mail.default'), ['log', 'array', null], true)
            ? ['warning', 'Outbound delivery is not configured'] : ['healthy', config('mail.default') . ' configured, delivery untested'], 'Configure a mail transport and send a test message.');


        $check('Release feed', function () {
            $release = $this->versions->status('panel', config('app.version'));

            return [$release['stable'] ? ($release['state'] === 'Update available' ? 'warning' : 'healthy') : 'unavailable', $release['stable'] ? 'Stable ' . $release['stable'] : 'No verified stable release'];
        }, 'Verify outbound HTTPS and the release scheduler.');
        $check('Host load', fn () => function_exists('sys_getloadavg') && ($load = sys_getloadavg()) ? ['healthy', '1 / 5 / 15 min load ' . implode(' / ', array_map(fn ($n) => round($n, 2), $load))] : ['unavailable', 'OS load not exposed'], 'Host CPU percentage requires host telemetry.');
        $check('System memory', function () {
            $info = @file_get_contents('/proc/meminfo');
            if (!$info || !preg_match('/MemTotal:\s+(\d+)/', $info, $t) || !preg_match('/MemAvailable:\s+(\d+)/', $info, $a)) {
                return ['unavailable', 'Host counters unavailable'];
            }
            $pct = round(100 * (1 - $a[1] / $t[1]));

            return [$pct >= 90 ? 'warning' : 'healthy', $pct . '% of ' . round($t[1] / 1048576, 1) . ' GiB used (OS)'];
        }, 'Check host pressure and container limits separately.');
        $check('WebSocket', fn () => ['unavailable', 'Browser connection required'], 'Open a server console to verify the connection from the client network.');
        Cache::put('monitor:services', $checks, 86400);
    }

    public function dispatchNodes(bool $direct = false): void
    {
        Node::select('id')->chunkById(100, function ($nodes) use ($direct) {
            foreach ($nodes as $node) {
                $job = new MonitorNode($node->id);
                if ($direct) {
                    try {
                        app()->call([$job, 'handle']);
                    } catch (\Throwable $e) {
                        report($e);
                    }
                } else {
                    dispatch($job);
                }
            }
        });
    }

    public static function reading(?array $item): array
    {
        $item ??= [];
        $item['state'] = !$item ? 'pending' : (time() - $item['at'] > 300 ? 'stale' : ($item['online'] ? 'online' : ($item['failure'] ?? 'unchecked')));

        return $item;
    }

    public function sample(Node $node): array
    {
        $item = self::reading(Cache::get('monitor:node:' . $node->id));
        $item['release'] = $this->versions->status('wings', $item['version'] ?? '');

        return $item;
    }

    public function snapshot(): array
    {
        $checks = Cache::get('monitor:services', []);
        foreach ($checks as &$check) {
            if (time() - strtotime($check['at']) > 180) {
                $check['state'] = 'stale';
            }
        }
        unset($check);
        $nodes = Node::withCount('servers')->withSum('servers', 'memory')->withSum('servers', 'disk')->withSum('servers', 'cpu')->orderBy('name')->get();
        $cache = $nodes->isEmpty() ? [] : Cache::many($nodes->map(fn ($node) => 'monitor:node:' . $node->id)->all());
        $samples = [];
        foreach ($nodes as $node) {
            $item = self::reading($cache['monitor:node:' . $node->id] ?? null);
            $item['release'] = $this->versions->status('wings', $item['version'] ?? '');
            $samples[$node->id] = $item;
        }
        $issues = count(array_filter($checks, fn ($c) => in_array($c['state'], ['warning', 'critical', 'stale']) || $c['detail'] === 'No heartbeat recorded'));

        return compact('checks', 'nodes', 'samples', 'issues');
    }
}
