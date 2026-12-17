<?php
declare(strict_types=1);

namespace OperaPlus\Atlas;

final class Index
{
    public const ENDPOINT = 'https://opera.plus/atlas/entities-local.json';
    public const MAX_BYTES = 4194304;
    private const RETRY_SECONDS = 300;

    public static function validReference(string $ref): bool
    {
        return preg_match('/^(opera|composer|theatre|festival|production):[a-zA-Z0-9_-]{1,128}$/D', $ref) === 1;
    }

    private static function https(mixed $url, array $hosts): bool
    {
        if (!is_string($url) || preg_match('/[\x00-\x20\\\\]/', $url)) {
            return false;
        }
        $p = parse_url($url);
        return is_array($p) && ($p['scheme'] ?? '') === 'https'
            && in_array($p['host'] ?? '', $hosts, true)
            && !isset($p['user']) && !isset($p['pass'])
            && (!isset($p['port']) || $p['port'] === 443);
    }

    private static function entityUrl(mixed $url): ?string
    {
        if (!self::https($url, ['opera.plus']) || !str_starts_with($url, 'https://opera.plus/atlas/')) {
            return null;
        }
        $parts = parse_url($url);
        $path = $parts['path'] ?? '';
        $decoded = rawurldecode($path);
        if (isset($parts['query']) || isset($parts['fragment'])
            || preg_match('~%(?:2f|5c)~i', $path)
            || preg_match('~[\x00-\x20\x7f\\\\%]~', $decoded)
            || str_contains($decoded, '//')
            || preg_match('~(?:^|/)\.{1,2}(?:/|$)~', $decoded)) {
            return null;
        }
        return $url;
    }

    // Source and licence URLs on reviewed local editorial art are metadata only.
    // They are never fetched by Joomla; retain the strict origin rule for pixels.
    private static function metadataHttps(mixed $url): bool
    {
        if (!is_string($url) || preg_match('/[\\x00-\\x20\\\\\\\\]/', $url)) {
            return false;
        }
        $parts = parse_url($url);
        return is_array($parts) && ($parts['scheme'] ?? '') === 'https'
            && !empty($parts['host']) && !isset($parts['user']) && !isset($parts['pass'])
            && (!isset($parts['port']) || $parts['port'] === 443);
    }

    private static function image(mixed $image, string $type, string $id): ?array
    {
        if (!is_array($image)) {
            return null;
        }
        $cover = $type === 'opera' && ($image['media_kind'] ?? null) === 'work_cover'
            && ($image['usage_scope'] ?? null) === 'opera_plus'
            && ($image['work_id'] ?? null) === $id;
        $venue = $type === 'theatre' && ($image['media_kind'] ?? null) === 'venue_photo'
            && ($image['usage_scope'] ?? null) === 'general';
        if (in_array($image['media_kind'] ?? null, ['work_cover', 'venue_photo'], true) && !$cover && !$venue) {
            return null;
        }
        $keys = ['url','alt','source_url','license','license_url','credit'];
        if (!$cover && !$venue) { $keys[] = 'author'; }
        foreach ($keys as $key) {
            if (!is_string($image[$key] ?? null) || trim($image[$key]) === '') {
                return null;
            }
        }
        if ((!$cover && !in_array($image['license'], ['Public Domain','CC0-1.0','CC-BY-4.0','CC-BY-SA-4.0','CC-BY-3.0','CC-BY-SA-3.0'], true))
            || !self::https($image['url'], ['opera.plus'])
            || !preg_match('~^https://opera\.plus/atlas/assets/images/media/[a-f0-9]{64}\.(?:webp|jpg|png)$~D', $image['url'])
            || (($cover || $venue)
                ? (!self::metadataHttps($image['source_url']) || !self::metadataHttps($image['license_url']))
                : (!self::https($image['source_url'], ['commons.wikimedia.org','opera.plus'])
                    || !self::https($image['license_url'], ['creativecommons.org','rightsstatements.org','commons.wikimedia.org'])))) {
            return null;
        }
        return $image;
    }

    public static function decode(string $raw): array
    {
        if (strlen($raw) > self::MAX_BYTES) {
            throw new \UnexpectedValueException('Index too large');
        }
        $doc = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($doc) || ($doc['schema_version'] ?? null) !== 1
            || !is_array($doc['entities'] ?? null) || !array_is_list($doc['entities']) || !$doc['entities']
            || !is_string($doc['source_revision'] ?? null)
            || !preg_match('/^[a-f0-9]{40}$/D', $doc['source_revision'])) {
            throw new \UnexpectedValueException('Invalid index');
        }
        $result = [];
        foreach ($doc['entities'] as $entity) {
            if (!is_array($entity) || !is_string($entity['type'] ?? null) || !is_string($entity['id'] ?? null)
                || !is_string($entity['title'] ?? null) || trim($entity['title']) === '') {
                throw new \UnexpectedValueException('Invalid entity');
            }
            $key = $entity['type'] . ':' . $entity['id'];
            if (!self::validReference($key) || isset($result[$key])) {
                throw new \UnexpectedValueException('Invalid or duplicate reference');
            }
            $url = $entity['url'] ?? null;
            $entity['url'] = self::entityUrl($url);
            $entity['subtitle'] = is_string($entity['subtitle'] ?? null) ? $entity['subtitle'] : null;
            $entity['image'] = self::image($entity['image'] ?? null, $entity['type'], $entity['id']);
            $entity['fallback_image'] = self::image($entity['fallback_image'] ?? null, $entity['type'], $entity['id']);
            $result[$key] = $entity;
        }
        // Production entities carry canonical work IDs. Resolve only after
        // decoding the whole index, so feed order cannot affect the result.
        // A multi-work programme uses the first available verified cover in
        // the published work order. Never use a composer portrait as a cover.
        foreach ($result as &$entity) {
            if ($entity['type'] !== 'production' || !is_array($entity['work_ids'] ?? null)) {
                continue;
            }
            foreach ($entity['work_ids'] as $workId) {
                if (!is_string($workId) || !self::validReference('opera:' . $workId)) {
                    continue;
                }
                $cover = $result['opera:' . $workId]['image'] ?? null;
                if (is_array($cover) && ($cover['media_kind'] ?? null) === 'work_cover'
                    && ($cover['work_id'] ?? null) === $workId
                    && ($cover['usage_scope'] ?? null) === 'opera_plus') {
                    // The opera image has already passed the same validation
                    // as a standalone cover. Retain the production fallback
                    // for installations outside the authorized hostname.
                    $entity['fallback_image'] = $entity['image'] ?? $entity['fallback_image'] ?? null;
                    $entity['image'] = $cover;
                    break;
                }
            }
        }
        unset($entity);
        return $result;
    }

    public static function fetch(): string
    {
        $context = stream_context_create(['http' => [
            'method' => 'GET', 'timeout' => 5, 'follow_location' => 0,
            'max_redirects' => 0, 'header' => "Accept: application/json\r\nUser-Agent: OperaPlus-Joomla/1.0\r\n",
        ], 'ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $raw = @file_get_contents(self::ENDPOINT, false, $context, 0, self::MAX_BYTES + 1);
        if (!is_string($raw) || !preg_match('/^HTTP\/\S+ 200\b/', $http_response_header[0] ?? '')) {
            throw new \RuntimeException('Atlas unavailable');
        }
        return $raw;
    }

    private static function cached(string $file): array
    {
        clearstatcache(true, $file);
        if (!is_file($file) || is_link($file)) { return []; }
        try {
            $raw = @file_get_contents($file, false, null, 0, self::MAX_BYTES + 1);
            return is_string($raw) ? self::decode($raw) : [];
        } catch (\Throwable) {
            return [];
        }
    }

    // An index saved before composer detail routes were introduced can be valid
    // but incomplete. Refresh only when the current module needs such a route.
    private static function missingComposerRoute(array $index, array $refs): bool
    {
        foreach ($refs as $ref) {
            if (is_string($ref) && str_starts_with($ref, 'composer:') && isset($index[$ref])
                && empty($index[$ref]['url'])) {
                return true;
            }
        }
        return false;
    }

    public static function load(string $cacheFile, ?callable $fetch = null, int $ttl = 3600, array $requiredRefs = []): array
    {
        $fresh = static fn (array $index): bool => $index
            && filemtime($cacheFile) >= time() - max(0, $ttl)
            && !self::missingComposerRoute($index, $requiredRefs);
        $previous = self::cached($cacheFile);
        if ($fresh($previous)) {
            return $previous;
        }
        // Never hold up a page waiting for another request to refresh.
        $dir = dirname($cacheFile);
        $lockPath = $cacheFile . '.lock';
        clearstatcache(true, $lockPath);
        // Do not open or truncate redirected cache locks or special files.
        if (is_link($lockPath) || (file_exists($lockPath) && !is_file($lockPath))) {
            return $previous;
        }
        $lock = is_dir($dir) && is_writable($dir) ? @fopen($lockPath, 'c+') : false;
        if (!$lock) {
            // Degrade without filesystem caching when the server cache is unavailable.
            try { return self::decode(($fetch ?? self::fetch(...))()); }
            catch (\Throwable) { return $previous; }
        }
        clearstatcache(true, $lockPath);
        $opened = fstat($lock);
        $named = @lstat($lockPath);
        if (!$opened || !$named || ($named['mode'] & 0170000) !== 0100000
            || $opened['dev'] !== $named['dev'] || $opened['ino'] !== $named['ino']
            || $opened['nlink'] !== 1) {
            fclose($lock);
            return $previous;
        }
        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            return $previous;
        }
        try {
            $latest = self::cached($cacheFile);
            if ($latest) { $previous = $latest; }
            if ($fresh($latest)) {
                return $latest;
            }
            rewind($lock);
            $lastAttempt = (int) stream_get_contents($lock, 32);
            if ($lastAttempt > time() - self::RETRY_SECONDS) {
                return $previous;
            }
            // A failed network call must not cause a retry on every page view.
            rewind($lock);
            ftruncate($lock, 0);
            fwrite($lock, (string) time());
            fflush($lock);
            try {
                $raw = ($fetch ?? self::fetch(...))();
                $index = self::decode($raw);
                $temporary = tempnam($dir, 'atlas-');
                if ($temporary !== false) {
                    try {
                        if (file_put_contents($temporary, $raw, LOCK_EX) === strlen($raw)) {
                            @rename($temporary, $cacheFile);
                        }
                    } finally {
                        if (is_file($temporary)) { @unlink($temporary); }
                    }
                }
                // If Atlas still supplies no route, keep the same retry cooldown
                // as a network failure to avoid fetching on every page view.
                if (!self::missingComposerRoute($index, $requiredRefs)) {
                    rewind($lock);
                    ftruncate($lock, 0);
                    fflush($lock);
                }
                return $index;
            } catch (\Throwable) {
                return $previous;
            }
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public static function references(mixed $value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : [$value];
        }
        if (!is_array($value)) { return []; }
        return array_values(array_unique(array_filter($value, static fn ($v) => is_string($v) && self::validReference($v))));
    }

    public static function resolve(array $index, array $refs, bool $all = false, ?string $primary = null): array
    {
        $refs = self::references($refs);
        if ($primary !== null && in_array($primary, $refs, true)) {
            $refs = array_merge([$primary], array_values(array_diff($refs, [$primary])));
        }
        $result = [];
        foreach ($refs as $ref) {
            if (is_string($ref) && self::validReference($ref) && isset($index[$ref])) {
                $result[$ref] = $index[$ref];
                if (!$all) { break; }
            }
        }
        return array_values($result);
    }
}
