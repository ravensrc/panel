<?php

namespace ravensrc\Tests\Integration\Http;

use ravensrc\Models\User;
use Symfony\Component\Process\Process;

class CeremonyTest extends HttpTestCase
{
    private function sign($options, $key = null)
    {
        $p = new Process(['node', 'tests/Browser/passkey.cjs'], base_path());
        $p->setInput(json_encode(compact('options', 'key')));
        if ($p->run()) {
            throw new \RuntimeException($p->getErrorOutput());
        }

        return json_decode($p->getOutput(), true);
    }

    public function testCeremony(): void
    {
        $pw = ['password' => 'demo-1234'];
        $user = User::factory()->create(['password' => bcrypt($pw['password']), 'use_totp' => false]);
        $create = $this->actingAs($user)->postJson('/profile/passkeys/options', $pw)->assertOk()->json();
        $data = $this->sign($create);
        $reg = ['credential' => $data['response'], 'name' => 'Chrome test'];
        $id = $this->postJson('/profile/passkeys', $reg)->assertSuccessful()->json('id');
        $this->postJson('/profile/passkeys', $reg)->assertUnprocessable();
        auth()->logout();
        $this->flushSession();
        $options = $this->postJson('/auth/passkeys/options')->assertOk()->json();
        $signed = $this->sign($options, $data['key']);
        $this->postJson('/auth/passkeys/verify', ['credential' => $signed['response']])->assertOk()->assertJsonPath('data.complete', true);
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->passkeys()->first()->last_used_at);
        $user->forceFill(['use_totp' => true])->saveOrFail();
        auth()->logout();
        $this->flushSession();
        $options = $this->postJson('/auth/passkeys/options')->assertOk()->json();
        $signed = $this->sign($options, $signed['key']);
        $this->postJson('/auth/passkeys/verify', ['credential' => $signed['response']])->assertOk()->assertJsonPath('data.complete', false)->assertJsonStructure(['data' => ['confirmation_token']]);
        $this->assertGuest();
        $this->actingAs($user);
        $this->deleteJson('/profile/passkeys/' . $id, $pw)->assertNoContent();
        $this->assertSame(0, $user->passkeys()->count());
    }
}
