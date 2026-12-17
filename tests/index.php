<?php
declare(strict_types=1);
require __DIR__ . '/../lib_operaplus/src/Index.php';
use OperaPlus\Atlas\Index;

function check(bool $condition, string $message): void {
    if (!$condition) { throw new RuntimeException($message); }
}
$entity = ['type'=>'opera','id'=>'oa-w-1','title'=>'Test','url'=>'https://opera.plus/atlas/opere/test/','image'=>null];
$raw = json_encode(['schema_version'=>1,'source_revision'=>str_repeat('a',40),'entities'=>[$entity]], JSON_THROW_ON_ERROR);
$index = Index::decode($raw);
check(isset($index['opera:oa-w-1']), 'Valid entity missing');
check(count(Index::resolve($index, ['opera:missing','opera:oa-w-1'])) === 1, 'Resolution failed');
check(Index::resolve($index, ['opera:missing']) === [], 'Missing reference must hide');
check(!Index::validReference('opera:../test'), 'Unsafe identifier accepted');
foreach (['https://evil.example/atlas/test','https://opera.plus@evil.example/atlas/test','javascript:alert(1)', 'https://opera.plus/atlas/../private/', 'https://opera.plus/atlas/%2e%2e/private/', 'https://opera.plus/atlas/a%2fb/', 'https://opera.plus/atlas/a%252fb/', 'https://opera.plus/atlas/a?token=example', 'https://opera.plus/atlas/a#fragment'] as $url) {
    $bad = $entity;
    $bad['url'] = $url;
    $decoded = Index::decode(json_encode(['schema_version'=>1,'source_revision'=>str_repeat('a',40),'entities'=>[$bad]], JSON_THROW_ON_ERROR));
    check($decoded['opera:oa-w-1']['url'] === null, 'Unsafe link accepted');
}
foreach ([['schema_version'=>2,'source_revision'=>str_repeat('a',40),'entities'=>[$entity]],['schema_version'=>1,'source_revision'=>str_repeat('a',40),'entities'=>[$entity,$entity]]] as $bad) {
    $failed = false;
    try { Index::decode(json_encode($bad, JSON_THROW_ON_ERROR)); } catch (UnexpectedValueException) { $failed = true; }
    check($failed, 'Invalid schema or duplicate accepted');
}
$dir = sys_get_temp_dir() . '/operaplus-test-' . bin2hex(random_bytes(8));
mkdir($dir);
$file = $dir . '/cache.json';
try {
    check(Index::load($file, fn () => $raw) === $index, 'Initial fetch failed');
    check(file_get_contents($file) === $raw, 'Cache not saved');
    touch($file, time() - 7200);
    clearstatcache();
    check(Index::load($file, fn () => '{bad') === $index, 'Last known good lost');
    check(file_get_contents($file) === $raw, 'Invalid data overwritten cache');
    check(Index::load($file, fn () => throw new RuntimeException('Must not retry')) === $index, 'Cooldown lost cached content');
    $calls = 0;
    Index::load($file, function () use (&$calls, $raw) { $calls++; return $raw; });
    check($calls === 0, 'Failed refresh retried before cooldown');
    $lock = fopen($file . '.lock', 'c+');
    flock($lock, LOCK_EX);
    Index::load($file, function () use (&$calls, $raw) { $calls++; return $raw; });
    check($calls === 0, 'Concurrent refresh should not fetch');
    flock($lock, LOCK_UN);
    fclose($lock);
    unlink($file . '.lock');
    $sentinel = $dir . '/sentinel.txt';
    file_put_contents($sentinel, 'unchanged');
    try {
        check(symlink($sentinel, $file . '.lock'), 'Symlink fixture setup');
        check(Index::load($file, function () use (&$calls, $raw) { $calls++; return $raw; }) === $index, 'Unsafe lock lost cached content');
        check($calls === 0 && file_get_contents($sentinel) === 'unchanged', 'Redirected lock used');
    } finally {
        if (is_link($file . '.lock')) { unlink($file . '.lock'); }
        unlink($sentinel);
    }
} finally {
    if (is_file($file)) { unlink($file); }
    if (is_file($file . '.lock')) { unlink($file . '.lock'); }
    rmdir($dir);
}
$second = $entity; $second['id'] = 'oa-w-2';
$two = Index::decode(json_encode(['schema_version'=>1,'source_revision'=>str_repeat('a',40),'entities'=>[$entity,$second]], JSON_THROW_ON_ERROR));
$refs = ['opera:oa-w-1','opera:oa-w-2'];
check(Index::resolve($two, $refs, false, 'opera:oa-w-2')[0]['id'] === 'oa-w-2', 'Primary not selected');
check(Index::resolve($two, ['opera:oa-w-1'], false, 'opera:oa-w-2')[0]['id'] === 'oa-w-1', 'Unassociated primary used');
check(Index::references('["opera:oa-w-1","bad","opera:oa-w-1"]') === ['opera:oa-w-1'], 'Invalid refs retained');
$portrait = ['url'=>'https://opera.plus/atlas/assets/images/media/' . str_repeat('b',64) . '.webp','alt'=>'Ritratto di Giuseppe Verdi','source_url'=>'https://commons.wikimedia.org/wiki/File:Giuseppi_Verdi_by_Ferdinand_Mulnier_c1870.jpg','author'=>'Ferdinand Mulnier','license'=>'Public Domain','license_url'=>'https://creativecommons.org/publicdomain/mark/1.0/','credit'=>'Ferdinand Mulnier — Wikimedia Commons — Public Domain'];
foreach ([$portrait['url'], 'https://thumb.wikimedia.org/image.jpg', 'https://opera.plus/atlas/other.jpg', 'https://opera.plus/atlas/assets/images/media/' . str_repeat('b',64) . '.webp?external=1', 'https://thumb.wikimedia.org.evil.example/image.jpg', 'http://thumb.wikimedia.org/image.jpg', 'https://thumb.wikimedia.org@evil.example/image.jpg'] as $url) {
    $candidate = $entity;
    $candidate['image'] = array_replace($portrait, ['url'=>$url]);
    $decoded = Index::decode(json_encode(['schema_version'=>1,'source_revision'=>str_repeat('a',40),'entities'=>[$candidate]], JSON_THROW_ON_ERROR));
    check(($decoded['opera:oa-w-1']['image'] !== null) === ($url === $portrait['url']), 'Thumbnail origin policy failed');
}
$composer = ['type'=>'composer','id'=>'oa-c-000041','title'=>'Giuseppe Verdi','url'=>'https://opera.plus/atlas/compositori/giuseppe-verdi/'];
foreach ([$composer['url'], null, 'https://evil.example/atlas/compositori/giuseppe-verdi/'] as $url) {
    $candidate = array_replace($composer, ['url'=>$url]);
    $decoded = Index::decode(json_encode(['schema_version'=>1,'source_revision'=>str_repeat('a',40),'entities'=>[$candidate]], JSON_THROW_ON_ERROR));
    check($decoded['composer:oa-c-000041']['url'] === ($url === $composer['url'] ? $url : null), 'Composer route policy failed');
}
// A fresh pre-route cache must not suppress a composer CTA for an hour.
$oldComposer = array_replace($composer, ['url'=>null]);
$encodeComposer = static fn (array $entity): string => json_encode(
    ['schema_version'=>1,'source_revision'=>str_repeat('a',40),'entities'=>[$entity]], JSON_THROW_ON_ERROR);
$dir = sys_get_temp_dir() . '/operaplus-routes-' . bin2hex(random_bytes(8));
mkdir($dir);
$file = $dir . '/cache.json';
$ref = 'composer:oa-c-000041';
try {
    file_put_contents($file, $encodeComposer($oldComposer));
    $calls = 0;
    $fetch = static function () use (&$calls, $encodeComposer, $composer): string {
        $calls++;
        return $encodeComposer($composer);
    };
    check(Index::load($file, $fetch, requiredRefs: ['opera:other'])[$ref]['url'] === null && $calls === 0, 'Unrelated request should use fresh cache');
    check(Index::load($file, $fetch, requiredRefs: [$ref])[$ref]['url'] === $composer['url'] && $calls === 1, 'Fresh legacy cache suppressed composer route');
    check(Index::load($file, $fetch, requiredRefs: [$ref])[$ref]['url'] === $composer['url'] && $calls === 1, 'Valid composer route should use fresh cache');
    file_put_contents($file, $encodeComposer($oldComposer));
    $missing = static function () use (&$calls, $encodeComposer, $oldComposer): string {
        $calls++;
        return $encodeComposer($oldComposer);
    };
    check(Index::load($file, $missing, requiredRefs: [$ref])[$ref]['url'] === null && $calls === 2, 'Missing route must stay absent');
    check(Index::load($file, $fetch, requiredRefs: [$ref])[$ref]['url'] === null && $calls === 2, 'Missing route refresh must respect cooldown');
    file_put_contents($file . '.lock', (string) (time() - 301));
    check(Index::load($file, static fn () => throw new RuntimeException('Offline'), requiredRefs: [$ref])[$ref]['url'] === null, 'Offline refresh must preserve cached entity');
    check(file_get_contents($file) === $encodeComposer($oldComposer), 'Offline refresh destroyed last known good');
} finally {
    if (is_file($file)) unlink($file);
    if (is_file($file . '.lock')) unlink($file . '.lock');
    rmdir($dir);
}
// Editorial covers must be bound to the exact opera and stay on Atlas' image origin.
$cover = array_replace($portrait, ['media_kind'=>'work_cover','usage_scope'=>'opera_plus',
    'work_id'=>$entity['id'],'source_url'=>'https://example.org/programme','license'=>'Site editorial use',
    'license_url'=>'https://example.org/programme','credit'=>'Theatre']);
unset($cover['author']);
$decodeImage = static function (array $candidate): ?array {
    $decoded = Index::decode(json_encode(['schema_version'=>1,'source_revision'=>str_repeat('a',40),
        'entities'=>[$candidate]], JSON_THROW_ON_ERROR));
    return $decoded[$candidate['type'] . ':' . $candidate['id']]['image'];
};
check($decodeImage(array_replace($entity, ['image'=>$cover])) === $cover, 'Scoped cover rejected');
foreach ([['work_id'=>'wrong'],['usage_scope'=>'general'],['url'=>'https://example.org/cover.webp'],
    ['source_url'=>'javascript:alert(1)'],['credit'=>'']] as $bad) {
    check($decodeImage(array_replace($entity, ['image'=>array_replace($cover,$bad)])) === null, 'Invalid scoped cover accepted');
}
check($decodeImage(array_replace($composer, ['image'=>$cover])) === null, 'Cover accepted on composer');
$venue = ['type'=>'theatre','id'=>'oa-v-1','title'=>'Theatre','url'=>'https://opera.plus/atlas/city/theatre/'];
$photo = array_replace($portrait, ['media_kind'=>'venue_photo','usage_scope'=>'general',
    'source_url'=>'https://example.org/theatre']);
check($decodeImage(array_replace($venue, ['image'=>$photo])) === $photo, 'Venue photo rejected');
check($decodeImage(array_replace($venue, ['image'=>array_replace($photo,['license'=>'Site editorial use'])])) === null, 'Unlicensed venue photo accepted');
echo "Atlas index tests passed\n";

// Production cards resolve exact work covers independent of feed order.
$cover = [
    'url'=>'https://opera.plus/atlas/assets/images/media/' . str_repeat('c',64) . '.webp',
    'alt'=>'Copertina', 'source_url'=>'https://example.org/cover',
    'license'=>'Editorial permission', 'license_url'=>'https://example.org/rights',
    'credit'=>'Fonte', 'media_kind'=>'work_cover', 'usage_scope'=>'opera_plus', 'work_id'=>'oa-w-1',
];
$work = array_replace($entity, ['image'=>$cover]);
$production = ['type'=>'production','id'=>'oa-s-1','title'=>'Produzione',
    'work_ids'=>['oa-w-1'],'image'=>null];
$decodeEntities = static fn (array $entities): array => Index::decode(json_encode(
    ['schema_version'=>1,'source_revision'=>str_repeat('a',40),'entities'=>$entities], JSON_THROW_ON_ERROR));
foreach ([[$production,$work],[$work,$production]] as $entities) {
    $decoded = $decodeEntities($entities);
    check($decoded['production:oa-s-1']['image'] === $cover, 'Production cover missing');
}
$wrong = array_replace($work, ['image'=>array_replace($cover, ['work_id'=>'oa-w-other'])]);
check($decodeEntities([$production,$wrong])['production:oa-s-1']['image'] === null, 'Mismatched cover accepted');
$portraitWork = array_replace($work, ['image'=>$portrait]);
check($decodeEntities([$production,$portraitWork])['production:oa-s-1']['image'] === null, 'Portrait used as cover');
$multi = array_replace($production, ['work_ids'=>['missing','oa-w-1']]);
check($decodeEntities([$multi,$work])['production:oa-s-1']['image'] === $cover, 'Programme cover missing');
$invalid = array_replace($work, ['image'=>array_replace($cover, ['url'=>'https://evil.example/cover.webp'])]);
check($decodeEntities([$production,$invalid])['production:oa-s-1']['image'] === null, 'Unsafe cover accepted');
