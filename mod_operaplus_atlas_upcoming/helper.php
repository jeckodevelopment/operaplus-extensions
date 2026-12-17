<?php
declare(strict_types=1);

defined('_JEXEC') or die;

use OperaPlus\Atlas\Index;

final class OperaPlusAtlasUpcoming
{
    /** Filter before choosing the first recital for each canonical production. */
    public static function select(array $index, \DateTimeImmutable $today, int $days, int $limit, string $region = '', string $city = '', bool $allowCovers = false): array
    {
        $first = $today->format('Y-m-d');
        $last = $today->modify('+' . (max(1, min(365, $days)) - 1) . ' days')->format('Y-m-d');
        $region = trim($region);
        $city = trim($city);
        $result = [];
        foreach ($index as $ref => $entity) {
            if (($entity['type'] ?? null) !== 'production' || empty($entity['url'])
                || !is_array($entity['schedule'] ?? null) || !array_is_list($entity['schedule'])) {
                continue;
            }
            $next = null;
            foreach ($entity['schedule'] as $row) {
                if (!is_array($row) || !self::validRow($row)
                    || $row['date'] < $first || $row['date'] > $last
                    || ($region !== '' && !self::same($region, $row['region']))
                    || ($city !== '' && !self::same($city, $row['municipality']))) {
                    continue;
                }
                if ($next === null || self::order($row, $next) < 0) {
                    $next = $row;
                }
            }
            if ($next === null) {
                continue;
            }
            $image = null;
            // Composite programmes never inherit a component's artwork.
            if ($allowCovers && ($entity['production_kind'] ?? null) !== 'program') {
                $resolved = Index::resolve($index, [$ref]);
                $candidate = $resolved[0]['image'] ?? null;
                if (($candidate['media_kind'] ?? null) === 'work_cover'
                    && ($candidate['usage_scope'] ?? null) === 'opera_plus') {
                    $image = $candidate;
                }
            }
            $result[] = array_merge($next, ['ref' => $ref, 'url' => $entity['url'], 'image' => $image]);
        }
        usort($result, static fn ($a, $b) => self::order($a, $b) ?: strcmp($a['ref'], $b['ref']));
        return array_slice($result, 0, max(1, min(24, $limit)));
    }

    private static function same(string $a, string $b): bool
    {
        return function_exists('mb_strtolower')
            ? mb_strtolower($a, 'UTF-8') === mb_strtolower($b, 'UTF-8')
            : strcasecmp($a, $b) === 0;
    }

    private static function validRow(array $row): bool
    {
        foreach (['date', 'title', 'composer', 'venue', 'municipality', 'region'] as $field) {
            if (!is_string($row[$field] ?? null) || strlen($row[$field]) > 1024 || trim($row[$field]) === '') {
                return false;
            }
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $row['date']);
        if (!$date || $date->format('Y-m-d') !== $row['date']) {
            return false;
        }
        $time = $row['starts_at'] ?? null;
        return $time === null || (is_string($time)
            && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:Z|[+-]\d{2}:\d{2})$/D', $time) === 1
            && substr($time, 0, 10) === $row['date']);
    }

    private static function order(array $a, array $b): int
    {
        return strcmp($a['date'], $b['date'])
            ?: ((($a['starts_at'] ?? null) === null) <=> (($b['starts_at'] ?? null) === null))
            ?: strcmp($a['starts_at'] ?? '', $b['starts_at'] ?? '')
            ?: strcmp($a['municipality'], $b['municipality'])
            ?: strcmp($a['title'], $b['title'])
            ?: strcmp($a['venue'], $b['venue']);
    }
}
