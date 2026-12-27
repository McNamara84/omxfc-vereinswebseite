<?php

namespace App\Services\Timeline;

use Illuminate\Support\Facades\File;

/** Offline supplement for the calendar articles from 2517 through 2556. */
final class TimelineExpansion2556
{
    public const string BLACKOUT = '6c514a21cfa566d6b0af';

    private const array MILESTONES = [
        'f8af2a05ffacf688128a', // Beginn des Permanenten EMP
        '47a9ac72c67b492ba6aa', // Ende des Permanenten EMP
        '2fc2ada93794d18c3b21', // Abwehr des Streiters in der gültigen Zeitlinie
        'c9e021740703840c6f50', // Projekt Mondsprung
        '8077395be08ca14183fb', // Zweiter Streiter
        self::BLACKOUT,
    ];

    private const array RETAINED = [
        '7d5ad8b44d018c49b0a4', // Kristall auf dem Mars
        '5a65079fa81e91af1056', // Weltenwanderung
        TimelineExpansion2012::IMPACT,
        TimelineExpansion2516::LANDING,
    ];

    /** @return array{pages:array,events:array} */
    public static function previousDefault(): array
    {
        return TimelineExpansion2516::extend(TimelineExpansion2516::previousDefault());
    }

    /** @param array{pages:array,events:array} $base
     * @return array{pages:array,events:array}
     */
    public static function extend(array $base): array
    {
        $addition = File::json(database_path('data/timeline-2517-2556.json'));
        if (array_intersect_key($base['pages'], $addition['pages'])) {
            return $base;
        }

        // Keep the AG's selection if the milestones changed or a card to be replaced was edited.
        $milestone = static fn (array $event): bool => $event['level'] === 1;
        $defaults = array_filter(self::previousDefault()['events'], $milestone);
        $current = array_filter($base['events'], $milestone);
        $replace = array_diff_key($defaults, array_flip(self::RETAINED));
        if (array_keys($current) === array_keys($defaults) && array_intersect_key($current, $replace) === $replace) {
            foreach (array_keys($replace) as $id) {
                $base['events'][$id]['level'] = 2;
            }
            foreach (self::MILESTONES as $id) {
                $addition['events'][$id]['level'] = 1;
            }
        }

        $base['pages'] += $addition['pages'];
        $base['events'] += $addition['events'];

        return $base;
    }
}
