<?php

namespace ravensrc\Tests\Integration\Http;

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use Illuminate\Http\Request;
use GuzzleHttp\Psr7\Response;
use ravensrc\Jobs\MonitorNode;
use ravensrc\Services\Monitor;
use Illuminate\Http\UploadedFile;
use GuzzleHttp\Handler\MockHandler;
use ravensrc\Services\Eggs\EggMedia;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use ravensrc\Services\Helpers\SoftwareVersionService;
use ravensrc\Repositories\Wings\DaemonConfigurationRepository;

class MonitoringTest extends HttpTestCase
{
    private function client(array $data): Client
    {
        $handler = new MockHandler(array_map(fn ($item) => new Response(200, [], json_encode($item)), $data));

        return new Client(['handler' => HandlerStack::create($handler)]);
    }

    public function testAdminCanPopulateMissingReadingsWithoutScheduler(): void
    {
        $this->withoutVite();
        $node = \ravensrc\Models\Node::factory()->create(['location_id' => \ravensrc\Models\Location::factory()->create()->id]);
        $url = '/admin/health/check/' . $node->id;
        $this->actingAs(\ravensrc\Models\User::factory()->create());
        $this->post($url)->assertForbidden();
        $this->post('/admin/health/check')->assertForbidden();
        $this->actingAs(\ravensrc\Models\User::factory()->admin()->create());
        $this->get('/admin/health?snapshot=1')->assertOk()->assertSee('Pending');
        $this->post('/admin/health/check')->assertOk()->assertSee('Database')->assertSee('Scheduler heartbeat missing');
        $repo = $this->mock(DaemonConfigurationRepository::class);
        $repo->shouldReceive('setNode')->once()->andReturnSelf();
        $repo->shouldReceive('getHttpClient')->once()->andReturn($this->client([
            ['version' => '1.4.3', 'system' => ['os_type' => 'Linux', 'cpu_threads' => 4]],
            [],
        ]));
        $this->post($url)->assertOk()->assertSee('Online')->assertSee('1.4.3')->assertSee('No servers assigned');
        $this->get('/admin/health?snapshot=1')->assertOk()->assertSee('1.4.3')->assertSee('Linux');
        $this->assertArrayNotHasKey('memory_bytes', Cache::get('monitor:node:' . $node->id));
    }

    public function testReleaseChannelsAndOutages(): void
    {
        $feed = new SoftwareVersionService(Cache::store(), $this->client([
            ['panel' => '1.2.0', 'wings' => '1.0.2'],
            [['tag_name' => 'v1.3.0-beta.2', 'draft' => false, 'prerelease' => true], ['tag_name' => 'v2.0.0', 'draft' => false, 'prerelease' => false]],
            [], [], [], [],
        ]));
        $feed->refresh();
        $this->assertSame('Up to date', $feed->status('panel', '1.2.0')['state']);
        $this->assertSame('Update available', $feed->status('panel', '1.3.0-beta.1')['state']);
        $this->assertSame('Development build', $feed->status('panel', 'canary')['state']);
        $this->assertSame('Update available', $feed->status('wings', '1.0.1')['state']);
        $feed->refresh();
        $this->assertSame('Unavailable', $feed->status('panel', '1.2.0')['state']);
        $this->assertNotNull($feed->status('panel', '1.2.0')['at']);
    }

    public function testTelemetryIsScopedAndStaleResultsAreMarked(): void
    {
        $server = $this->createServerModel(['status' => null]);
        $repo = $this->mock(DaemonConfigurationRepository::class);
        $repo->shouldReceive('setNode')->andReturnSelf();
        $repo->shouldReceive('getHttpClient')->andReturn($this->client([
            ['version' => '1.2.0', 'system' => ['os' => 'Linux', 'cpu_threads' => 4]],
            [['state' => 'running', 'configuration' => ['uuid' => $server->uuid, 'secret' => 'never-persist'], 'utilization' => ['memory_bytes' => 1024]], ['state' => 'running', 'configuration' => ['uuid' => 'foreign']]],
        ]));
        (new MonitorNode($server->node_id))->handle($repo);
        $sample = Cache::get('monitor:node:' . $server->node_id);
        $this->assertSame(1024, $sample['memory_bytes']);
        $this->assertCount(1, $sample['states']);
        $this->assertStringNotContainsString('never-persist', json_encode($sample));
        $sample['at'] = time() - 310;
        Cache::put('monitor:node:' . $server->node_id, $sample);
        $this->assertSame('stale', app(Monitor::class)->snapshot()['samples'][$server->node_id]['state']);
    }

    public function testCustomEggLogoCanBeReplacedAndReset(): void
    {
        Storage::fake('local');
        $egg = $this->cloneEggAndVariables($this->createServerModel()->egg);
        $media = app(EggMedia::class);
        $original = $egg->logoUrl();
        foreach (['one.png', 'two.png'] as $file) {
            $media->apply(Request::create('/', 'POST', [], [], ['logo' => UploadedFile::fake()->image($file, 120, 90)]), $egg);
            $path = $egg->logoUrl();
            $this->assertStringStartsWith('/egg-media/', $path);
            Storage::disk('local')->assertExists(ltrim($path, '/') . '.png');
        }
        $media->apply(Request::create('/', 'POST', ['reset_logo' => 1]), $egg);
        $this->assertSame($original, $egg->logoUrl());
        $this->assertSame([], Storage::disk('local')->files('egg-media'));
    }

    public function testRestrictedDiagnosticsUseAuthenticatedServerPath(): void
    {
        $server = $this->createServerModel(['status' => null]);
        $node = $server->node;
        $node->forceFill(['daemon_token' => encrypt('fixture-token'), 'scheme' => 'https'])->saveOrFail();
        $client = app(DaemonConfigurationRepository::class)->setNode($node)->getHttpClient();
        $history = [];
        $handler = HandlerStack::create(new MockHandler([
            new Response(504),
            new Response(502),
            new Response(200, [], json_encode([
                'state' => 'running',
                'configuration' => ['uuid' => $server->uuid],
                'utilization' => ['memory_bytes' => 8192],
            ])),
        ]));
        $handler->push(\GuzzleHttp\Middleware::history($history));
        $repository = \Mockery::mock(DaemonConfigurationRepository::class);
        $repository->shouldReceive('setNode')->andReturnSelf();
        $repository->shouldReceive('getHttpClient')->andReturn(new Client(['handler' => $handler] + $client->getConfig()));
        (new MonitorNode($node->id))->handle($repository);

        $this->assertCount(3, $history);
        foreach ($history as $index => $transaction) {
            $request = $transaction['request'];
            $this->assertSame(['/api/system', '/api/servers', '/api/servers/' . $server->uuid][$index], $request->getUri()->getPath());
            $this->assertSame('Bearer fixture-token', $request->getHeaderLine('Authorization'));
            $this->assertSame('application/json', $request->getHeaderLine('Accept'));
            $this->assertTrue($transaction['options']['verify']);
            $this->assertFalse($transaction['options']['allow_redirects']);
        }
        $sample = Cache::get('monitor:node:' . $node->id);
        $this->assertTrue($sample['online']);
        $this->assertArrayNotHasKey('memory_bytes', $sample);
        $this->assertSame('running', $sample['states'][$server->uuid]);
    }

    public function testWingsCompatibilityAndDiagnosticFailures(): void
    {
        $server = $this->createServerModel();
        foreach ([
            ['online', [new Response(404), new Response(200, [], json_encode(['version' => '1.4.3'])), new Response(200, [], '[]')]],
            ['online', [new Response(200, [], '{"version":"1.4.3"}'), new Response(403)]],
            ['online', [new Response(404), new Response(404), new Response(200, [], '[]')]],
            ['authentication failed', [new Response(401)]],
            ['online', [new Response(404), new Response(404), new Response(404), new Response(200, [], json_encode(['configuration' => ['uuid' => $server->uuid], 'state' => 'running']))]],
            ['access denied', [new Response(403), new Response(403)]],
            ['unsupported endpoint', [new Response(404), new Response(404), new Response(404), new Response(404)]],
            ['invalid response', [new Response(200, [], 'oops'), new Response(200, [], 'oops'), new Response(200, [], 'oops')]],
            ['TLS failure', [new \GuzzleHttp\Exception\ConnectException('error', new \GuzzleHttp\Psr7\Request('GET', 'https://example.test'), null, ['errno' => 60])]],
            ['timeout', [new \GuzzleHttp\Exception\ConnectException('error', new \GuzzleHttp\Psr7\Request('GET', 'https://example.test'), null, ['errno' => 28]), new Response(504), new Response(504)]],
            ['online', [new Response(403), new Response(200, [], '[]')]],
            ['online', [new Response(504), new Response(502), new Response(200, [], json_encode(['configuration' => ['uuid' => $server->uuid], 'state' => 'running']))]],
        ] as [$expected,$responses]) {
            $repo = \Mockery::mock(DaemonConfigurationRepository::class);
            $repo->shouldReceive('setNode')->andReturnSelf();
            $repo->shouldReceive('getHttpClient')->andReturn(new Client(['handler' => HandlerStack::create(new MockHandler($responses))]));
            (new MonitorNode($server->node_id))->handle($repo);
            $this->assertSame($expected, app(Monitor::class)->snapshot()['samples'][$server->node_id]['state']);
        }
    }
}
