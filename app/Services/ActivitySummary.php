<?php

namespace ravensrc\Services;

use Illuminate\Support\Str;
use ravensrc\Models\ActivityLog;

final class ActivitySummary
{
    public static function describe(ActivityLog $event): string
    {
        $data = $event->properties;
        $explicit = match ($event->event) {
            'server:startup.command' => ($data['reset'] ?? false) ? 'Restored the default startup command' : 'Changed the startup command',
            'server:startup.edit' => 'Updated startup variable ' . ($data['variable'] ?? ''),
            'server:console.command' => 'Sent a console command',
            'user:device.rename' => 'Renamed a signed-in device',
            'user:device.revoke' => 'Signed out ' . (int) ($data['count'] ?? 1) . Str::plural(' browser session', (int) ($data['count'] ?? 1)),
            'user:profile.updated' => 'Updated ' . implode(', ', array_map(fn ($v) => str_replace('_', ' ', $v), (array) ($data['fields'] ?? []))),
            'user:passkey.create' => 'Registered a passkey',
            'user:passkey.delete' => 'Removed a passkey',
            'auth:passkey.verified' => 'Verified a passkey',
            'auth:passkey.failed' => 'Passkey verification failed',
            'user:account.email-changed' => 'Changed the account email',
            'server:settings.description' => 'Updated the server description',
            default => null,
        };
        if ($explicit) {
            return trim($explicit);
        }
        $key = 'activity.' . str_replace(':', '.', $event->event);
        $text = trans($key);
        $fallback = ucfirst(str_replace(['.', '_', '-'], ' ', Str::after($event->event, ':')));
        if (!is_string($text) || $text === $key || str_contains($text, '|')) {
            return $fallback;
        }
        $values = [];
        foreach (['name', 'file', 'directory', 'action', 'count', 'allocation', 'port', 'schedule', 'variable', 'database', 'signal'] as $name) {
            if (is_scalar($data[$name] ?? null)) {
                $values[':' . $name] = Str::limit((string) $data[$name], 100);
            }
        }
        $text = strtr($text, $values);

        return preg_match('/:[a-z_]+/i', $text) ? $fallback : $text;
    }
}
