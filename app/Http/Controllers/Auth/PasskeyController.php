<?php

namespace ravensrc\Http\Controllers\Auth;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use ravensrc\Services\Inbox;
use ravensrc\Facades\Activity;
use Webauthn\PublicKeyCredential;
use Illuminate\Support\Facades\DB;
use Laravel\Passkeys\Support\WebAuthn;
use Laravel\Passkeys\Actions\StorePasskey;
use Laravel\Passkeys\Actions\VerifyPasskey;
use Illuminate\Validation\ValidationException;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialCreationOptions;
use Laravel\Passkeys\Actions\GenerateRegistrationOptions;
use Laravel\Passkeys\Actions\GenerateVerificationOptions;

class PasskeyController extends AbstractLoginController
{
    public function index(Request $request)
    {
        return $request->user()->passkeys()->latest()->get(['id', 'name', 'created_at', 'last_used_at'])
            ->map->only(['id', 'name', 'created_at', 'last_used_at']);
    }

    public function options(Request $request, GenerateVerificationOptions $generate)
    {
        return $this->issue($request, 'login', $generate());
    }

    public function enroll(Request $request, GenerateRegistrationOptions $generate)
    {
        $request->validate(['password' => 'required|string|current_password:web']);

        return $this->issue($request, 'register', $generate($request->user()));
    }

    private function issue(Request $request, string $purpose, object $options): array
    {
        $id = Str::random(64);
        DB::table('passkey_challenges')->insert(['id' => $id, 'expires_at' => now()->addMinutes(2)]);
        $request->session()->put("webauthn.$purpose", [$id, $request->user()?->id, WebAuthn::toJson($options)]);

        return WebAuthn::toBrowserArray($options);
    }

    private function consume(Request $request, string $purpose, string $class): array
    {
        $request->validate(['credential' => 'required|array']);
        $session = $request->session()->pull("webauthn.$purpose");
        if (!$session || $session[1] !== $request->user()?->id
            || !DB::table('passkey_challenges')->where('id', $session[0])->where('expires_at', '>', now())->delete()) {
            throw ValidationException::withMessages(['credential' => 'This request expired. Please try again.']);
        }

        try {
            return [
                WebAuthn::fromJson(json_encode($request->input('credential'), JSON_THROW_ON_ERROR), PublicKeyCredential::class),
                WebAuthn::fromJson($session[2], $class),
            ];
        } catch (\Throwable) {
            throw ValidationException::withMessages(['credential' => 'Invalid passkey response.']);
        }
    }

    public function store(Request $request, StorePasskey $store)
    {
        $request->validate(['name' => 'required|string|max:80']);
        [$credential, $options] = $this->consume($request, 'register', PublicKeyCredentialCreationOptions::class);
        try {
            $key = $store($request->user(), $request->input('name'), $credential, $options);
        } catch (\Exception) {
            throw ValidationException::withMessages(['credential' => 'Registration failed. Check whether this passkey is already registered.']);
        }
        Inbox::send($request->user(), 'Passkey registered');
        Activity::event('user:passkey.create')->subject($request->user())->log();

        return $key->only(['id', 'name', 'created_at', 'last_used_at']);
    }

    public function remove(Request $request, int $id)
    {
        $request->validate(['password' => 'required|string|current_password:web']);
        $request->user()->passkeys()->findOrFail($id)->delete();
        Inbox::send($request->user(), 'Passkey removed');
        Activity::event('user:passkey.delete')->subject($request->user())->log();

        return response()->noContent();
    }

    public function verify(Request $request, VerifyPasskey $verify)
    {
        [$credential, $options] = $this->consume($request, 'login', PublicKeyCredentialRequestOptions::class);
        try {
            $key = $verify($credential, $options);
        } catch (\Exception) {
            Activity::event('auth:passkey.failed')->log();
            throw ValidationException::withMessages(['credential' => 'Passkey verification failed.']);
        }
        Activity::event('auth:passkey.verified')->subject($key->user)->log();

        return $this->completeAuthentication($request, $key->user, 'Passkey');
    }
}
