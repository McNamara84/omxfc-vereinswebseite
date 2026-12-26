<?php

namespace App\Services\Timeline;

use Illuminate\Support\Facades\File;

/** Offline supplement for the calendar articles from 1001 through 2012. */
final class TimelineExpansion2012
{
    public const string IMPACT = 'c6e84f42f0e302fb5d8e';

    private const string RAMSES = '71c100efa7947550b75f';

    /** @param array{pages:array,events:array} $base
     * @return array{pages:array,events:array}
     */
    public static function extend(array $base): array
    {
        $addition = File::json(database_path('data/timeline-1001-2012.json'));
        if (array_intersect_key($base['pages'], $addition['pages'])) {
            return $base;
        }

        // Propose the impact only in place of the unedited default milestone.
        $original = File::json(database_path('data/timeline-703.json'));
        $milestone = static fn (array $event): bool => $event['level'] === 1;
        if (array_keys(array_filter($base['events'], $milestone)) === array_keys(array_filter($original['events'], $milestone))
            && $base['events'][self::RAMSES] === $original['events'][self::RAMSES]) {
            $base['events'][self::RAMSES]['level'] = 2;
            $addition['events'][self::IMPACT]['level'] = 1;
        }

        $base['pages'] += $addition['pages'];
        $base['events'] += $addition['events'];

        return $base;
    }
}
