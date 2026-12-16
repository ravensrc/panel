<?php

namespace ravensrc\Services\Eggs;

use ravensrc\Models\Egg;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class EggMedia
{
    public const LOGOS = [
        'ark' => 'ark.svg', 'bungeecord' => 'bungeecord.svg', 'vanilla' => 'vanilla.svg',
        'paper' => 'paper.png', 'forge' => 'forge.png', 'sponge' => 'sponge.png',
        'insurgency' => 'insurgency.png', 'rust' => 'rust.png', 'csgo' => 'csgo.svg', 'source' => 'source.svg', 'gmod' => 'gmod.svg',
        'tf2' => 'tf2.png', 'teamspeak' => 'teamspeak.svg', 'mumble' => 'mumble.svg',
    ];

    public static function key(string $name): string
    {
        $name = strtolower(trim($name));
        if (preg_match('/^ark(?:\b|_)/', $name)) {
            return 'ark';
        }
        if (preg_match('/\bbungee[ -]?cord\b/', $name)) {
            return 'bungeecord';
        }
        foreach (['insurgency' => 'insurgency', 'paper' => 'paper', 'forge' => 'forge', 'sponge' => 'sponge', 'garry' => 'gmod', 'gmod' => 'gmod',
            'team fortress' => 'tf2', 'tf2' => 'tf2', 'counter-strike: global' => 'csgo', 'cs:go' => 'csgo', 'source engine' => 'source',
            'team speak' => 'teamspeak', 'teamspeak' => 'teamspeak', 'mumble' => 'mumble'] as $token => $key) {
            if (str_contains($name, $token)) {
                return $key;
            }
        }

        if (preg_match('/^(?:vanilla(?: minecraft)?|minecraft vanilla)(?: server)?$/', $name)) {
            return 'vanilla';
        }

        return preg_match('/^rust( server)?$/', $name) ? 'rust' : 'unknown';
    }

    public static function url(Egg $egg, string $kind = 'logo'): ?string
    {
        $uuid = $egg->getAttribute($kind . '_file');
        if ($uuid && Str::isUuid($uuid)) {
            return '/egg-media/' . $uuid;
        }
        $logo = self::LOGOS[$egg->artworkKey()] ?? null;

        return $kind === 'logo' && $logo ? '/logos/' . $logo : null;
    }

    public function apply(Request $request, Egg $egg): void
    {
        $changes = [];
        $delete = [];
        $written = [];
        try {
            foreach (['logo', 'cover'] as $kind) {
                $file = $request->file($kind);
                if (!$file && !$request->boolean('reset_' . $kind)) {
                    continue;
                }
                $column = $kind . '_file';
                if ($egg->$column) {
                    $delete[] = $egg->$column;
                }
                $changes[$column] = null;
                if (!$file) {
                    continue;
                }
                [$w,$h] = getimagesize($file->getRealPath());
                $image = $w * $h <= 10000000 ? @imagecreatefromstring($file->get()) : false;
                if (!$image) {
                    throw ValidationException::withMessages([$kind => 'Use a valid image below 10 megapixels.']);
                }
                $ratio = min(1, ($kind === 'logo' ? 512 : 1600) / max($w, $h));
                $output = imagescale($image, max(1, (int) ($w * $ratio)), max(1, (int) ($h * $ratio)));
                imagesavealpha($output, true);
                ob_start();
                imagepng($output);
                $bytes = ob_get_clean();
                $changes[$column] = (string) Str::uuid();
                $path = 'egg-media/' . $changes[$column] . '.png';
                abort_unless($bytes && Storage::disk('local')->put($path, $bytes, 'private'), 500);
                $written[] = $path;
            }
            if ($changes) {
                $egg->forceFill($changes)->saveOrFail();
            }
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($written);
            throw $e;
        }
        if ($delete) {
            $egg->getConnection()->afterCommit(fn () => $this->discard($delete));
        }
    }

    public function discard(array $ids): void
    {
        foreach ($ids as $id) {
            if (is_string($id) && Str::isUuid($id)) {
                Storage::disk('local')->delete('egg-media/' . $id . '.png');
            }
        }
    }

    public function show(string $uuid)
    {
        abort_unless(Str::isUuid($uuid), 404);

        return Storage::disk('local')->response('egg-media/' . $uuid . '.png', 'image.png', [
            'Content-Type' => 'image/png', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
