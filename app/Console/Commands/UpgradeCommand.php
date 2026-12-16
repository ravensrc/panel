<?php

namespace ravensrc\Console\Commands;

use ravensrc\Console\Kernel;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Symfony\Component\Console\Helper\ProgressBar;

class UpgradeCommand extends Command
{
    protected const DEFAULT_URL = 'https://github.com/RavenSRC/Panel/releases/%s/panel.tar.gz';

    protected $signature = 'p:upgrade
        {--user= : The user that PHP runs under. Writable directories will be owned by this user.}
        {--group= : The group that PHP runs under. Writable directories will be owned by this group.}
        {--url= : The specific archive to download.}
        {--release= : A specific RavenSRC Panel version to download from GitHub. Leave blank to use latest.}
        {--skip-download : If set no archive will be downloaded.}';

    protected $description = 'Downloads a new archive for RavenSRC Panel from GitHub and then executes the normal upgrade commands.';

    /**
     * Executes an upgrade command which will run through all of our standard
     * commands for RavenSRC Panel and enable users to basically just download
     * the archive and execute this and be done.
     *
     * This places the application in maintenance mode as well while the commands
     * are being executed.
     *
     * @throws \Exception
     */
    public function handle()
    {
        $skipDownload = $this->option('skip-download');
        if (!$skipDownload) {
            $this->output->warning('This command does not verify the integrity of downloaded assets. Please ensure that you trust the download source before continuing. If you do not wish to download an archive, please indicate that using the --skip-download flag, or answering "no" to the question below.');
            try {
                $url = $this->getUrl();
            } catch (\InvalidArgumentException $exception) {
                $this->error($exception->getMessage());

                return self::INVALID;
            }
            $this->line('Download host: ' . parse_url($url, PHP_URL_HOST));
        }

        if (version_compare(PHP_VERSION, '8.2.0', '<')) {
            $this->error('Cannot execute self-upgrade process. The minimum required PHP version required is 8.2.0, you have [' . PHP_VERSION . '].');
        }

        $user = $this->option('user') ?? 'www-data';
        $group = $this->option('group') ?? 'www-data';
        if ($this->input->isInteractive()) {
            if (!$skipDownload) {
                $skipDownload = !$this->confirm('Would you like to download and unpack the archive files for the latest version?', true);
            }

            if (is_null($this->option('user'))) {
                $userDetails = posix_getpwuid(fileowner('public'));
                $user = $userDetails['name'] ?? 'www-data';

                if (!$this->confirm("Your webserver user has been detected as <fg=blue>[{$user}]:</> is this correct?", true)) {
                    $user = $this->anticipate(
                        'Please enter the name of the user running your webserver process. This varies from system to system, but is generally "www-data", "nginx", or "apache".',
                        [
                            'www-data',
                            'nginx',
                            'apache',
                        ]
                    );
                }
            }

            if (is_null($this->option('group'))) {
                $groupDetails = posix_getgrgid(filegroup('public'));
                $group = $groupDetails['name'] ?? 'www-data';

                if (!$this->confirm("Your webserver group has been detected as <fg=blue>[{$group}]:</> is this correct?", true)) {
                    $group = $this->anticipate(
                        'Please enter the name of the group running your webserver process. Normally this is the same as your user.',
                        [
                            'www-data',
                            'nginx',
                            'apache',
                        ]
                    );
                }
            }

            if (!$this->confirm('Are you sure you want to run the upgrade process for your Panel?')) {
                $this->warn('Upgrade process terminated by user.');

                return;
            }
        }

        foreach ([$user, $group] as $owner) {
            if (!preg_match('/^[a-zA-Z0-9_][a-zA-Z0-9_.-]*$/D', $owner)) {
                $this->error('Provide a valid PHP user and group.');

                return self::INVALID;
            }
        }

        ini_set('output_buffering', '0');
        $bar = $this->output->createProgressBar($skipDownload ? 9 : 10);
        $bar->start();

        if (!$skipDownload) {
            $this->withProgress($bar, function () use ($url) {
                $archive = tempnam(sys_get_temp_dir(), 'panel-');
                if ($archive === false) {
                    throw new \RuntimeException('Could not create a temporary archive.');
                }

                try {
                    $download = new Process(['curl', '--fail', '--silent', '--show-error', '--location', '--proto', '=https', '--output', $archive, '--', $url]);
                    $download->setTimeout(600)->mustRun();
                    (new Process(['tar', '-tzf', $archive]))->mustRun();
                    $this->runStep('down');
                    (new Process(['tar', '--no-same-owner', '-xzf', $archive], base_path()))->setTimeout(600)->mustRun();
                } finally {
                    unlink($archive);
                }
            });
        }

        $this->withProgress($bar, function () use ($skipDownload) {
            if ($skipDownload) {
                $this->runStep('down');
            }
        });

        $this->withProgress($bar, function () {
            $this->line('$upgrader> chmod -R u+rwX,g+rwX,o-rwx storage bootstrap/cache');
            $process = new Process(['chmod', '-R', 'u+rwX,g+rwX,o-rwx', 'storage', 'bootstrap/cache'], base_path());
            $process->mustRun(function ($type, $buffer) {
                $this->{$type === Process::ERR ? 'error' : 'line'}($buffer);
            });
        });

        $this->withProgress($bar, function () {
            $command = ['composer', 'install', '--no-ansi', '--no-interaction'];
            if (config('app.env') === 'production' && !config('app.debug')) {
                $command[] = '--optimize-autoloader';
                $command[] = '--no-dev';
            }

            $this->line('$upgrader> ' . implode(' ', $command));
            $process = new Process($command, base_path());
            $process->setTimeout(10 * 60);
            $process->mustRun(function ($type, $buffer) {
                $this->line($buffer);
            });
        });

        /** @var \Illuminate\Foundation\Application $app */
        $app = require __DIR__ . '/../../../bootstrap/app.php';
        /** @var Kernel $kernel */
        $kernel = $app->make(Kernel::class);
        $kernel->bootstrap();
        $this->setLaravel($app);

        $this->withProgress($bar, function () {
            $this->line('$upgrader> php artisan view:clear');
            $this->runStep('view:clear');
        });

        $this->withProgress($bar, function () {
            $this->line('$upgrader> php artisan config:clear');
            $this->runStep('config:clear');
        });

        $this->withProgress($bar, function () {
            $this->line('$upgrader> php artisan migrate --force --seed');
            $this->runStep('migrate', ['--force' => true, '--seed' => true]);
        });

        $this->withProgress($bar, function () use ($user, $group) {
            $this->line('Updating ownership of writable directories.');
            $process = new Process(['chown', '-R', '--', "{$user}:{$group}", 'storage', 'bootstrap/cache'], base_path());
            $process->setTimeout(10 * 60);
            $process->mustRun(function ($type, $buffer) {
                $this->{$type === Process::ERR ? 'error' : 'line'}($buffer);
            });
        });

        $this->withProgress($bar, function () {
            $this->line('$upgrader> php artisan queue:restart');
            $this->runStep('queue:restart');
        });

        $this->withProgress($bar, function () {
            $this->line('$upgrader> php artisan up');
            $this->runStep('up');
        });

        $this->newLine(2);
        $this->info('Panel has been successfully upgraded. Please ensure you also update any Wings instances: https://docs.ravensrc.net');
    }

    private function runStep(string $command, array $options = []): void
    {
        if ($this->call($command, $options) !== self::SUCCESS) {
            throw new \RuntimeException("Upgrade stopped because {$command} failed.");
        }
    }

    protected function withProgress(ProgressBar $bar, \Closure $callback)
    {
        $bar->clear();
        $callback();
        $bar->advance();
        $bar->display();
    }

    protected function getUrl(): string
    {
        if ($this->option('url')) {
            $url = $this->option('url');
            if (!filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https' || parse_url($url, PHP_URL_USER) !== null) {
                throw new \InvalidArgumentException('Provide an HTTPS archive URL without embedded credentials.');
            }

            return $url;
        }

        $release = $this->option('release');
        if ($release && !preg_match('/^v?\d+\.\d+\.\d+(?:[-+][a-zA-Z0-9.-]+)?$/D', $release)) {
            throw new \InvalidArgumentException('Invalid release version.');
        }

        return sprintf(self::DEFAULT_URL, $release ? 'download/v' . ltrim($release, 'v') : 'latest/download');
    }
}
