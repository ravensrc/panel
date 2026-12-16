<?php

namespace ravensrc\Services;

use ravensrc\Models\User;
use ravensrc\Models\Server;
use Illuminate\Support\Facades\DB;

final class Inbox
{
    public static function send(User $user, string $event, ?Server $server = null, ?string $key = null): void
    {
        if ($server && !$user->server_notifications) {
            return;
        }
        DB::table('inbox')->insertOrIgnore([
            'user_id' => $user->id,
            'server_id' => $server?->id,
            'event' => $event,
            'deduplication_key' => hash('sha256', implode('|', [$user->id, $event, $server?->id, $key ?? now()->format('YmdHi')])),
            'created_at' => now(),
        ]);
    }
}
