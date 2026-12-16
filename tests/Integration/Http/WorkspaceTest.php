<?php

namespace ravensrc\Tests\Integration\Http;

use ravensrc\Models\User;
use ravensrc\Models\ApiKey;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use ravensrc\Services\Helpers\SoftwareVersionService;

class WorkspaceTest extends HttpTestCase
{
    public function testAdminWorkspace(): void
    {
        if (!defined('LARAVEL_START')) {
            define('LARAVEL_START', microtime(true));
        }
        Cache::put(SoftwareVersionService::VERSION_CACHE_KEY, ['panel' => '1', 'wings' => '1']);
        $browser = getenv('RAVEN_ADMIN_BROWSER') === '1';
        $pages = [];
        if (!$browser) {
            $this->withoutVite();
        }
        $this->actingAs(User::factory()->create())->get('/admin/health')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create());
        $server = $this->createServerModel(['status' => null]);
        $egg = $this->cloneEggAndVariables($server->egg);
        $egg->forceFill(['nest_id' => null])->saveOrFail();
        $server->forceFill(['egg_id' => $egg->id, 'nest_id' => null])->saveOrFail();
        $this->withoutExceptionHandling();
        $host = \ravensrc\Models\DatabaseHost::factory()->create();
        $mount = \ravensrc\Models\Mount::forceCreate(['uuid' => \Illuminate\Support\Str::uuid()->toString(), 'name' => 'Fixture ' . uniqid(), 'source' => '/srv/example', 'target' => '/mnt/example']);
        $ids = ['nest' => 1, 'server' => $server->id, 'location' => $server->node->location_id, 'node' => $server->node_id, 'egg' => $server->egg_id, 'user' => $server->owner_id, 'host' => $host->id, 'mount' => $mount->id];
        foreach (\Illuminate\Support\Facades\Route::getRoutes() as $route) {
            $path = $route->uri();
            if (!str_starts_with($path, 'admin') || !in_array('GET', $route->methods()) || preg_match('#export|accounts.json|system-information#', $path)) {
                continue;
            }
            $uri = preg_replace_callback('/\{(\w+)(?::id)?\}/', fn ($m) => $ids[$m[1]], $path);
            $response = $this->get('/' . $uri)->assertOk();
            if ($browser) {
                $pages[str_replace('/', '-', $uri)] = $response->getContent();
            }
        }
        if ($browser) {
            $chrome = new \Symfony\Component\Process\Process(['node', 'tests/Browser/admin-layouts.cjs'], base_path());
            $chrome->setTimeout(240)->setInput(json_encode($pages, JSON_THROW_ON_ERROR))->mustRun();
        }
    }

    public function testAvatarAndPasskeys(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['password' => bcrypt('testing-123'), 'gravatar' => true]);
        $this->actingAs($user)->postJson('/profile/passkeys/options', ['password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/profile/passkeys/options', ['password' => 'testing-123'])->assertOk()->assertJsonStructure(['challenge', 'user', 'rp']);
        $this->getJson('/profile/passkeys')->assertExactJson([]);
        $this->postJson('/profile/avatar', ['avatar' => UploadedFile::fake()->create('bad.png', 20, 'text/plain')])->assertUnprocessable();
        $this->postJson('/profile/avatar', ['avatar' => UploadedFile::fake()->image('profile.png', 128, 64)])->assertNoContent();
        $path = '/profile/avatar/' . $user->uuid;
        $this->actingAs($user->refresh())->get($path)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->flushSession();
        $this->actingAs(User::factory()->create())->get($path)->assertNotFound();
        $this->flushSession();
        $this->actingAs($user)->deleteJson('/profile/avatar')->assertNoContent();
        $this->actingAs($user->refresh())->get($path)->assertRedirectContains('gravatar.com');
    }

    public function testServerAlerts(): void
    {
        $server = $this->createServerModel(['status' => 'installing']);
        $server->forceFill(['status' => null])->saveOrFail();
        $this->actingAs($server->user)->getJson('/profile/inbox')->assertJsonPath('unread', 1)->assertJsonPath('items.0.title', 'Installation completed');
        $this->actingAs(User::factory()->create())->getJson('/profile/inbox')->assertJsonPath('unread', 0);
        $this->postJson('/profile/inbox/read', ['all' => true])->assertNoContent();
        $this->actingAs($server->user)->getJson('/profile/inbox')->assertJsonPath('unread', 1);
        $this->postJson('/profile/inbox/read', ['all' => true])->assertNoContent();
        $this->getJson('/profile/inbox')->assertJsonPath('unread', 0);
    }

    public function testLegacyEggImportWithoutParent(): void
    {
        $file = new UploadedFile(database_path('Seeders/eggs/minecraft/egg-paper.json'), 'egg.json', 'application/json', null, true);
        $egg = app(\ravensrc\Services\Eggs\Sharing\EggImporterService::class)->handle($file);
        $this->assertNull($egg->nest_id);
        $this->assertSame('paper', $egg->artworkKey());
        $export = json_decode(app(\ravensrc\Services\Eggs\Sharing\EggExporterService::class)->handle($egg->id), true);
        $this->assertSame($egg->name, $export['name']);
        $this->assertSame($egg->variables()->count(), count($export['variables']));
    }

    public function testKeyCompatibility(): void
    {
        $user = User::factory()->create();
        foreach ([ApiKey::TYPE_APPLICATION => 'rvna_', ApiKey::TYPE_ACCOUNT => 'rvnc_'] as $type => $prefix) {
            $id = ApiKey::generateTokenIdentifier($type);
            $this->assertStringStartsWith($prefix, $id);
            foreach ([$id, ($type === ApiKey::TYPE_APPLICATION ? 'ptla_' : 'ptlc_') . substr($id, 5)] as $identifier) {
                $key = ApiKey::factory()->create(['identifier' => $identifier, 'key_type' => $type, 'user_id' => $user->id]);
                $this->assertTrue(ApiKey::findToken($identifier . decrypt($key->token))->is($key));
                $this->assertNull(ApiKey::findToken($identifier . 'invalid'));
            }
        }
    }
}
