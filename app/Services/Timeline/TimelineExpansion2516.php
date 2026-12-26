<?php

namespace App\Services\Timeline;

use Illuminate\Support\Facades\File;

/** Offline supplement for the calendar articles from 2013 through 2516. */
final class TimelineExpansion2516
{
    public const string LANDING = 'd174e130f0aac5f31449';

    private const string TIME_BUBBLE = 'bd70d1775104f5e6e6ea';

    /** @return array{pages:array,events:array} */
    public static function previousDefault(): array
    {
        return TimelineExpansion2012::extend(File::json(database_path('data/timeline-703.json')));
    }

    /** @param array{pages:array,events:array} $base
     * @return array{pages:array,events:array}
     */
    public static function extend(array $base): array
    {
        $addition = File::json(database_path('data/timeline-2013-2516.json'));
        if (array_intersect_key($base['pages'], $addition['pages'])) {
            return $base;
        }

        // Only exchange an untouched default card. The AG may have chosen other milestones.
        $original = self::previousDefault();
        $milestone = static fn (array $event): bool => $event['level'] === 1;
        if (array_keys(array_filter($base['events'], $milestone)) === array_keys(array_filter($original['events'], $milestone))
            && $base['events'][self::TIME_BUBBLE] === $original['events'][self::TIME_BUBBLE]) {
            $base['events'][self::TIME_BUBBLE]['level'] = 2;
            $addition['events'][self::LANDING]['level'] = 1;
        }

        $base['pages'] += $addition['pages'];
        $base['events'] += $addition['events'];

        return $base;
    }
}
