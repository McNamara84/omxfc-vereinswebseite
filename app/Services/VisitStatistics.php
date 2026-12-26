<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeInterface;
use Illuminate\Support\Facades\DB;

final readonly class VisitStatistics
{
    public function __construct(private BrowserStatsService $browsers) {}

    /** @return array<string, string> */
    public function visitBuckets(string $section, ?DateTimeInterface $at): array
    {
        $buckets = ['section' => $section];

        if ($at !== null) {
            $buckets['day'] = $at->format('Y-m-d');
            $buckets['weekday_hour'] = $at->format('N-H');
        }

        return $buckets;
    }

    /** @return array<string, string> */
    public function clientBuckets(?string $userAgent): array
    {
        return $this->browsers->detectBrowser($userAgent) + [
            'device' => filled($userAgent) ? $this->browsers->detectDeviceType($userAgent) : 'Unbekannt',
        ];
    }

    public function record(string $routeTemplate, ?string $userAgent): void
    {
        // Only a static route segment may become a label, never a request parameter.
        $segment = explode('/', trim($routeTemplate, '/'), 2)[0];
        $section = preg_match('/^[a-z0-9-]*$/D', $segment) ? '/'.$segment : '/sonstige';

        $buckets = $this->visitBuckets($section, now()) + $this->clientBuckets($userAgent);
        $rows = [];
        foreach ($buckets as $metric => $bucket) {
            $rows[] = ['metric' => $metric, 'bucket' => $bucket, 'total' => 1];
        }

        // One atomic statement, independent counters with no shared visit key.
        DB::table('visit_counters')->upsert($rows, ['metric', 'bucket'], ['total' => DB::raw('total + 1')]);
    }
}
