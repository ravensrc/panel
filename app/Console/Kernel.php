<?php

namespace ravensrc\Console;

use Ramsey\Uuid\Uuid;
use ravensrc\Models\ActivityLog;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Console\PruneCommand;
use ravensrc\Repositories\Eloquent\SettingsRepository;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use ravensrc\Services\Telemetry\TelemetryCollectionService;
use ravensrc\Console\Commands\Schedule\ProcessRunnableCommand;
use ravensrc\Console\Commands\Maintenance\PruneOrphanedBackupsCommand;
use ravensrc\Console\Commands\Maintenance\CleanServiceBackupFilesCommand;

class Kernel extends ConsoleKernel
{
    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');
    }

    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->call(fn () => app(\ravensrc\Services\Monitor::class)->collect())->name('monitor.panel')->everyMinute()->withoutOverlapping(3);
        $schedule->command('raven:monitor-wings')->everyTwoMinutes()->withoutOverlapping(30)->runInBackground();
        $schedule->call(fn () => app(\ravensrc\Services\Helpers\SoftwareVersionService::class)->refresh())->name('monitor.releases')->hourly()->withoutOverlapping(5);
        $schedule->call(function () {
            \Illuminate\Support\Facades\Cache::put('raven:scheduler', time(), 86400);
            \Illuminate\Support\Facades\DB::table('browser_sessions')->where('expires_at', '<=', now())->delete();
            \Illuminate\Support\Facades\DB::table('passkey_challenges')->where('expires_at', '<', now())->delete();
        })->everyMinute();
        $schedule->call(fn () => \Illuminate\Support\Facades\DB::table('inbox')
            ->where('created_at', '<', now()->subDays(90))->delete())->daily();

        $schedule->command('cache:prune-stale-tags')->hourly();

        // Execute scheduled commands for servers every minute, as if there was a normal cron running.
        $schedule->command(ProcessRunnableCommand::class)->everyMinute()->withoutOverlapping();
        $schedule->command(CleanServiceBackupFilesCommand::class)->daily();

        if (config('backups.prune_age')) {
            // Every 30 minutes, run the backup pruning command so that any abandoned backups can be deleted.
            $schedule->command(PruneOrphanedBackupsCommand::class)->everyThirtyMinutes();
        }

        if (config('activity.prune_days')) {
            $schedule->command(PruneCommand::class, ['--model' => [ActivityLog::class]])->daily();
        }

        if (config('ravensrc.telemetry.enabled')) {
            $this->registerTelemetry($schedule);
        }
    }

    /**
     * Schedule telemetry at a stable time for this installation.
     *
     * @throws \ravensrc\Exceptions\Model\DataValidationException
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    private function registerTelemetry(Schedule $schedule): void
    {
        $settingsRepository = app()->make(SettingsRepository::class);

        $uuid = $settingsRepository->get('app:telemetry:uuid');
        if (is_null($uuid)) {
            $uuid = Uuid::uuid4()->toString();
            $settingsRepository->set('app:telemetry:uuid', $uuid);
        }

        // Calculate a fixed time to run the data push at, this will be the same time every day.
        $time = hexdec(str_replace('-', '', substr($uuid, 27))) % 1440;
        $hour = floor($time / 60);
        $minute = $time % 60;

        // Run the telemetry collector.
        $schedule->call(app()->make(TelemetryCollectionService::class))->description('Collect Telemetry')->dailyAt("$hour:$minute");
    }
}
