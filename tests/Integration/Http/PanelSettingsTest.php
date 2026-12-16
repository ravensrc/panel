<?php

namespace ravensrc\Tests\Integration\Http;

use ravensrc\Models\User;
use ravensrc\Providers\SettingsServiceProvider;

class PanelSettingsTest extends HttpTestCase
{
    public function testOrganizationIsLoadedAgainAfterRepeatedUpdates(): void
    {
        config(['ravensrc.load_environment_only' => false]);
        $this->actingAs(User::factory()->admin()->create());

        foreach (['Northstar & Co', 'Null'] as $name) {
            $this->patch('/admin/settings', [
                'app:name' => $name,
                'app:locale' => 'en',
                'ravensrc:auth:2fa_required' => '0',
            ])->assertSessionHasNoErrors()->assertRedirect(route('admin.settings'));

            config(['app.name' => 'Before']);
            $this->app->call([new SettingsServiceProvider($this->app), 'boot']);
            $this->assertSame($name, config('app.name'));
            $this->assertStringContainsString(e($name), view('partials.brand')->render());
        }
    }

    public function testEnvironmentOnlyModeRejectsEdits(): void
    {
        config(['ravensrc.load_environment_only' => true]);
        $this->actingAs(User::factory()->admin()->create());
        $this->patch('/admin/settings', [
            'app:name' => 'Ignored edit',
            'app:locale' => 'en',
            'ravensrc:auth:2fa_required' => '0',
        ])->assertForbidden();
        $this->assertDatabaseMissing('settings', ['key' => 'settings::app:name', 'value' => 'Ignored edit']);
    }
}
