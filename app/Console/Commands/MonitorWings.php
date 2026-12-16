<?php

namespace ravensrc\Console\Commands;

use ravensrc\Services\Monitor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

final class MonitorWings extends Command
{
    protected $signature = 'raven:monitor-wings {--direct : Check nodes in this process}';
    protected $description = 'Refresh Wings health using the panel connection settings';

    public function handle(Monitor $monitor): int
    {
        $direct = $this->option('direct') || time() - (int) Cache::get('raven:worker', 0) > 180;
        $monitor->dispatchNodes($direct);
        if (!$direct) {
            $this->info('Queued node checks.');

            return self::SUCCESS;
        }
        $snapshot = $monitor->snapshot();
        foreach ($snapshot['nodes'] as $node) {
            $sample = $snapshot['samples'][$node->id];
            $this->line($node->name . '  ' . $sample['state'] . '  ' . ($sample['version'] ?? '') . '  ' . ($sample['warning'] ?? ''));
        }

        return self::SUCCESS;
    }
}
