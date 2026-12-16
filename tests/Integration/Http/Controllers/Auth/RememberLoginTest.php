<?php

namespace ravensrc\Tests\Integration\Http\Controllers\Auth;

use ravensrc\Models\User;
use Illuminate\Support\Facades\Event;
use ravensrc\Events\Auth\DirectLogin;
use PHPUnit\Framework\Attributes\TestWith;
use ravensrc\Tests\Integration\Http\HttpTestCase;

class RememberLoginTest extends HttpTestCase
{
    #[TestWith([true, 'email'])]
    #[TestWith([false, 'username'])]
    #[TestWith([null, 'email'])]
    public function testSessionPreference(?bool $remember, string $field): void
    {
        config(['recaptcha.enabled' => false]);
        Event::fake([DirectLogin::class]);
        $user = User::factory()->create();
        $payload = ['user' => $user->{$field}, 'password' => 'password'];
        if (!is_null($remember)) {
            $payload['remember'] = $remember;
        }

        $this->postJson('/auth/login', $payload)->assertOk()->assertJsonPath('data.complete', true);
        $this->assertAuthenticatedAs($user);
        Event::assertDispatched(fn (DirectLogin $event) => $event->user->is($user) && $event->remember === ($remember ?? true));
    }

    public function testCheckpointRetainsTheOriginalPreference(): void
    {
        config(['recaptcha.enabled' => false]);
        $user = User::factory()->create(['use_totp' => true, 'totp_secret' => encrypt(str_repeat('a', 16))]);
        $this->postJson('/auth/login', ['user' => $user->email, 'password' => 'password', 'remember' => false])
            ->assertOk()
            ->assertJsonPath('data.complete', false)
            ->assertSessionHas('auth_confirmation_token.remember', false);
        $this->assertGuest();
    }
}
