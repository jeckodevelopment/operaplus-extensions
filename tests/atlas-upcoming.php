<?php
declare(strict_types=1);
define('_JEXEC', 1);
require __DIR__ . '/../lib_operaplus/src/Index.php';
require __DIR__ . '/../mod_operaplus_atlas_upcoming/helper.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}
function recital(string $date, string $city = 'Torino', ?string $time = null): array
{
    return ['date' => $date, 'title' => 'Opera', 'composer' => 'Composer', 'venue' => 'Theatre',
        'municipality' => $city, 'region' => 'Piemonte', 'starts_at' => $time];
}
function production(string $id, array $schedule, string $kind = 'staging'): array
{
    return ['type' => 'production', 'id' => $id, 'title' => 'Opera', 'url' => 'https://opera.plus/atlas/produzioni/' . $id . '/',
        'production_kind' => $kind, 'work_ids' => ['w'], 'schedule' => $schedule, 'image' => null];
}
$cover = ['media_kind' => 'work_cover', 'usage_scope' => 'opera_plus', 'url' => 'https://opera.plus/atlas/assets/images/media/' . str_repeat('a',64) . '.webp'];
$index = [
    'opera:w' => ['type' => 'opera', 'id' => 'w', 'image' => $cover],
    'production:g' => production('g', [recital('2027-01-02'), recital('2027-01-01', 'Milano'), recital('2026-12-31'), recital('2027-01-03')], 'group'),
    'production:p' => production('p', [recital('2027-01-01', 'Torino', '2027-01-01T18:00:00+01:00')], 'program'),
    'production:s' => production('s', [recital('2027-01-01'), recital('2027-02-31')]),
    'production:bad' => production('bad', [['date' => '2027-01-01']]),
    'production:old' => production('old', [recital('2026-12-31')]),
];
$today = new DateTimeImmutable('2027-01-01', new DateTimeZone('Europe/Rome'));
$all = OperaPlusAtlasUpcoming::select($index, $today, 30, 24);
check(count($all) === 3, 'One row per production and no past/invalid data');
check($all[0]['ref'] === 'production:p' && $all[0]['image'] === null, 'Known time first; program has no arbitrary cover');
$filtered = OperaPlusAtlasUpcoming::select($index, $today, 30, 24, 'piemonte', 'torino');
check($filtered[2]['ref'] === 'production:g' && $filtered[2]['date'] === '2027-01-02', 'Filter before deduplication');
check($filtered[2]['image'] === $cover, 'Canonical work artwork reused');
$cards = OperaPlusAtlasUpcoming::select($index, $today, 1, 24);
check($cards[1]['image'] === $cover && $cards[2]['image'] === $cover, 'Canonical covers are selected by default without a request-host flag');
check(count(OperaPlusAtlasUpcoming::select($index, $today, 1, 24, '', 'Torino')) === 2, 'Inclusive date range');
check(OperaPlusAtlasUpcoming::select([], $today, 30, 4) === [], 'Unavailable index fails closed');
echo "Upcoming module selection tests passed\n";
