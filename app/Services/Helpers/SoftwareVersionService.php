<?php

namespace ravensrc\Services\Helpers;

use GuzzleHttp\Client;
use Illuminate\Contracts\Cache\Repository;

class SoftwareVersionService
{
    public const VERSION_CACHE_KEY = 'ravensrc:versioning_data';
    private const RELEASE = '/^v?(\d+\.\d+\.\d+)(?:-([a-zA-Z0-9.-]+))?(?:\+[a-zA-Z0-9.-]+)?$/D';

    public function __construct(private Repository $cache, private Client $client)
    {
    }

    private function fetch(string $url): array
    {
        try {
            $response = $this->client->get($url, ['timeout' => 5, 'connect_timeout' => 2, 'allow_redirects' => false, 'headers' => ['User-Agent' => 'RavenSRC-Panel']]);

            return $response->getStatusCode() === 200 ? (array) json_decode((string) $response->getBody(), true, 32, JSON_THROW_ON_ERROR) : [];
        } catch (\Throwable) {
            return [];
        }
    }

    public function refresh(): void
    {
        $feed = $this->fetch(config('ravensrc.cdn.url'));
        $result = ['checked' => time()];
        foreach (['panel' => 'Panel', 'wings' => 'Wings'] as $product => $repo) {
            $versions = [];
            $candidate = $feed[$product] ?? null;
            if (is_string($candidate) && preg_match(self::RELEASE, $candidate)) {
                $versions[] = ltrim($candidate, 'v');
            }
            foreach ($this->fetch("https://api.github.com/repos/RavenSRC/$repo/releases?per_page=100") as $release) {
                $tag = $release['tag_name'] ?? null;
                if (!is_string($tag) || !preg_match(self::RELEASE, $tag, $parts) || ($release['draft'] ?? true) || (!empty($release['prerelease']) && empty($parts[2]))) {
                    continue;
                }
                $versions[] = ltrim($tag, 'v');
            }
            if ($versions) {
                usort($versions, fn ($a, $b) => version_compare($b, $a));
                $result[$product] = $versions;
                $this->cache->put("raven:last:$product", time(), 2592000);
            }
        }
        $this->cache->put(self::VERSION_CACHE_KEY, $result, 7200);
    }

    public function status(string $product, string $installed): array
    {
        $records = $this->cache->get(self::VERSION_CACHE_KEY, []);
        $versions = (array) ($records[$product] ?? []);
        $known = preg_match(self::RELEASE, $installed, $m);
        $preview = !empty($m[2]);
        $dev = !$known || preg_match('/dev|canary|nightly|snapshot/i', $installed);
        $channel = $installed === '' ? 'Unknown' : ($dev ? 'Development' : ($preview ? 'Prerelease' : 'Stable'));
        $latest = null;
        $stable = null;
        foreach ($versions as $tag) {
            if (!preg_match(self::RELEASE, $tag, $parts)) {
                continue;
            }
            if (empty($parts[2])) {
                $stable ??= $tag;
            }
            if (!$known || explode('.', $parts[1])[0] !== explode('.', $m[1])[0]) {
                continue;
            }
            if (!empty($parts[2]) && (!$preview || preg_match('/dev|canary|nightly|snapshot/i', $tag))) {
                continue;
            }
            $latest ??= $tag;
        }
        $state = 'Unavailable';
        if ($latest && !$dev) {
            $diff = version_compare(ltrim($installed, 'v'), $latest);
            $state = $diff < 0 ? 'Update available' : ($diff === 0 ? 'Up to date' : 'Ahead of release');
        } elseif ($stable && $dev && $installed !== '') {
            $state = 'Development build';
        }
        $at = $this->cache->get("raven:last:$product");
        $notes = 'https://github.com/RavenSRC/' . ucfirst($product) . '/releases';

        return compact('installed', 'channel', 'latest', 'stable', 'state', 'at', 'notes');
    }

    public function getPanel(): string
    {
        return $this->status('panel', config('app.version'))['stable'] ?? 'error';
    }

    public function getDaemon(): string
    {
        return $this->status('wings', '')['stable'] ?? 'error';
    }

    public function getDiscord(): string
    {
        return 'https://ravensrc.net/discord';
    }

    public function getDonations(): string
    {
        return 'https://github.com/sponsors/RavenSRC';
    }

    public function isLatestPanel(): bool
    {
        return $this->status('panel', config('app.version'))['state'] === 'Up to date';
    }

    public function isLatestDaemon(string $version): bool
    {
        return $this->status('wings', $version)['state'] === 'Up to date';
    }
}
