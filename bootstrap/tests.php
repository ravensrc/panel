<?php

use NunoMaduro\Collision\Provider;
use Illuminate\Contracts\Console\Kernel;
use Symfony\Component\Console\Output\ConsoleOutput;

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/app.php';

/** @var ravensrc\Console\Kernel $kernel */
$kernel = $app->make(Kernel::class);

/*
 * Bootstrap the kernel and prepare application for testing.
 */
$kernel->bootstrap();

// Register the collision service provider so that errors during the test
// setup process are output nicely.
(new Provider())->register();

$output = new ConsoleOutput();

$prefix = 'database.connections.' . config('database.default');
if (!$app->environment('testing') || !preg_match('/(?:^|[_-])test(?:ing)?(?:$|[_-])/i', (string) config("$prefix.database"))) {
    $output->writeln(PHP_EOL . '<error>Cannot run test process against non-testing database.</error>');
    $output->writeln(PHP_EOL . '<error>Environment is currently pointed at: "' . config("$prefix.database") . '".</error>');
    exit(1);
}

/*
 * Perform database migrations and reseeding before continuing with
 * running the tests.
 */
if (!env('SKIP_MIGRATIONS')) {
    $output->writeln(PHP_EOL . '<info>Refreshing database for Integration tests...</info>');
    if ($kernel->call('migrate:fresh') !== 0) {
        throw new RuntimeException('Test migrations failed. ' . $kernel->output());
    }

    $output->writeln('<info>Seeding database for Integration tests...</info>' . PHP_EOL);
    if ($kernel->call('db:seed') !== 0) {
        throw new RuntimeException('Test seeding failed. ' . $kernel->output());
    }
} else {
    $output->writeln(PHP_EOL . '<comment>Skipping database migrations...</comment>' . PHP_EOL);
}

// The bootstrap application owns these handlers. Release them before PHPUnit snapshots each test.
Illuminate\Foundation\Bootstrap\HandleExceptions::flushState();
