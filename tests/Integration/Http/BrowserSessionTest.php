<?php

namespace ravensrc\Tests\Integration\Http;

use ravensrc\Models\User;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use ravensrc\Services\BrowserSessions;

class BrowserSessionTest extends HttpTestCase
{
    private function device(User $user, bool $remember = false): object
    {
        $secret = Str::random(64);
        $row = ['user_id' => $user->id, 'id' => (string) Str::uuid(), 'binding' => hash('sha256', $secret), 'agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0', 'last_active' => now(), 'expires_at' => now()->addHour(), 'remember' => $remember, 'password_stamp' => BrowserSessions::stamp($user)];
        DB::table('browser_sessions')->insert($row);

        return (object) ($row + ['secret' => $secret]);
    }

    public function testDevicesAndOwnership(): void
    {
        $user = User::factory()->create(['password' => bcrypt('test-password')]);
        $mine = $this->device($user);
        $other = $this->device($user, true);
        $foreign = $this->device(User::factory()->create());
        $this->actingAs($user)->withSession([auth()->guard('web')->getName() => $user->id, BrowserSessions::KEY => $mine->binding]);
        $this->getJson('/profile/devices')->assertOk()->assertJsonCount(2)->assertJsonFragment(['current' => true])->assertJsonMissingPath('0.binding');
        $this->patchJson('/profile/devices/' . $other->id, ['name' => 'Desk'])->assertNoContent();
        $this->patchJson('/profile/devices/' . $foreign->id, ['name' => 'Desk'])->assertNotFound();
        $this->deleteJson('/profile/devices/all', ['password' => 'wrong'])->assertUnprocessable();
        $this->deleteJson('/profile/devices/' . $foreign->id, ['password' => 'test-password'])->assertNotFound();
        $this->deleteJson('/profile/devices/others', ['password' => 'test-password'])->assertOk()->assertJson(['signed_out' => false]);
        $this->assertDatabaseMissing('browser_sessions', ['id' => $other->id]);
        $this->assertDatabaseHas('browser_sessions', ['id' => $foreign->id]);
        $this->getJson('/profile/devices')->assertJsonCount(1);
        $this->deleteJson('/profile/devices/all', ['password' => 'test-password'])->assertOk()->assertJson(['signed_out' => true]);
        $this->assertGuest();
    }

    public function testRevokedCookieSessionCannotReachApi(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession([auth()->guard('web')->getName() => $user->id, BrowserSessions::KEY => Str::random(64)])
            ->withHeader('Referer', config('app.url') . '/')->getJson('/api/client/account')->assertUnauthorized();
    }

    public function testUpdateAccount(): void
    {
        $user = User::factory()->create(['password' => bcrypt('test-password')]);
        $this->actingAs($user)->getJson('/profile/settings')->assertJsonStructure(['languages', 'username']);
        $data = ['name_first' => 'Sam', 'name_last' => 'Park', 'language' => 'en', 'username' => 'samp' . Str::lower(Str::random(8)), 'password' => 'test-password', 'gravatar' => true, 'root_admin' => true];
        $this->patchJson('/profile/settings', ['password' => 'wrong'] + $data)->assertUnprocessable();
        $this->patchJson('/profile/settings', ['language' => 'fiction'] + $data)->assertUnprocessable();
        $this->patchJson('/profile/settings', ['username' => User::factory()->create()->username] + $data)->assertUnprocessable();
        $this->patchJson('/profile/settings', $data)->assertOk()->assertJson(['username' => $data['username']]);
        $this->assertFalse((bool) $user->refresh()->root_admin);
    }

    public function testRememberedLoginRequiresTheOriginalUnrevokedBinding(): void
    {
        config(['recaptcha.enabled' => false]);
        $user = User::factory()->create(['password' => bcrypt('test-password'), 'use_totp' => false]);
        $response = $this->postJson('/auth/login', ['user' => $user->email, 'password' => 'test-password', 'remember' => true])->assertOk();
        $cookie = auth()->guard('web')->getRecallerName();
        $response->assertCookie($cookie)->assertCookie(BrowserSessions::KEY);
        $this->assertDatabaseHas('browser_sessions', ['user_id' => $user->id, 'method' => 'Password', 'remember' => true]);
        $this->withCredentials()->withCookies([$cookie => $response->getCookie($cookie)->getValue(), BrowserSessions::KEY => $response->getCookie(BrowserSessions::KEY)->getValue()]);
        $this->flushSession();
        auth()->forgetGuards();
        $this->getJson('/profile/devices')->assertOk()->assertJsonCount(1)->assertJsonFragment(['current' => true]);
        $this->assertTrue(auth()->guard('web')->viaRemember());
        DB::table('browser_sessions')->where('user_id', $user->id)->delete();
        $this->flushSession();
        auth()->forgetGuards();
        $this->getJson('/profile/devices')->assertUnauthorized();
        $this->assertGuest();
    }

    public function testNonPersistentLoginAndSingleRevocation(): void
    {
        config(['recaptcha.enabled' => false]);
        $user = User::factory()->create(['password' => bcrypt('test-password'), 'use_totp' => false]);
        $this->postJson('/auth/login', ['user' => $user->email, 'password' => 'test-password', 'remember' => false])->assertOk()->assertCookieMissing(auth()->guard('web')->getRecallerName());
        $this->assertDatabaseHas('browser_sessions', ['user_id' => $user->id, 'remember' => false]);
        $other = $this->device($user, true);
        $this->deleteJson('/profile/devices/' . $other->id, ['password' => 'test-password'])->assertOk()->assertJson(['signed_out' => false]);
        $this->assertDatabaseMissing('browser_sessions', ['id' => $other->id]);
        $this->assertAuthenticatedAs($user);
    }
}
