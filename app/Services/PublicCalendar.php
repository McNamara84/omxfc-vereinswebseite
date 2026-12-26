<?php

declare(strict_types=1);

namespace App\Services;

use Carbon\CarbonImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Sabre\VObject\Component\VCalendar;
use Sabre\VObject\DateTimeParser;
use Sabre\VObject\Reader;

final class PublicCalendar
{
    private const string ID = '799a3f454cceabef883bba88ebc124552a7131ad769069bcd2b62dbfdc711c0f@group.calendar.google.com';

    private const string CACHE_KEY = 'public-calendar:v1';

    private const int MAX_BYTES = 2_000_000;

    public function refresh(): int
    {
        $url = 'https://calendar.google.com/calendar/ical/'.rawurlencode(self::ID).'/public/basic.ics';
        $response = Http::accept('text/calendar')->withoutRedirecting()->connectTimeout(3)->timeout(10)
            ->withOptions(['progress' => static function ($size, $downloaded): void {
                if (max($size, $downloaded) > self::MAX_BYTES) {
                    throw new RuntimeException('Kalenderdatei zu groß.');
                }
            }])->get($url);

        $body = $response->body();
        if (! $response->ok() || strlen($body) > self::MAX_BYTES || ! str_ends_with(rtrim($body), 'END:VCALENDAR')) {
            throw new RuntimeException('Kalenderdatei nicht verfügbar.');
        }

        $calendar = Reader::read($body);
        if (! $calendar instanceof VCalendar) {
            throw new RuntimeException('Ungültiger Vereinskalender.');
        }

        $zone = new DateTimeZone('Europe/Berlin');
        $now = CarbonImmutable::now($zone);
        $expanded = $calendar->expand($now->startOfDay(), $now->addMonthsNoOverflow(6), $zone);
        $events = [];
        foreach ($expanded->select('VEVENT') as $event) {
            if ((string) $event->STATUS === 'CANCELLED' || in_array((string) $event->CLASS, ['PRIVATE', 'CONFIDENTIAL'], true)) {
                continue;
            }

            $start = $event->DTSTART->getDateTime($zone);
            $allDay = ! $event->DTSTART->hasTime();
            $end = match (true) {
                isset($event->DTEND) => $event->DTEND->getDateTime($zone),
                isset($event->DURATION) => $start->add(DateTimeParser::parseDuration((string) $event->DURATION)),
                $allDay => $start->modify('+1 day'),
                default => $start,
            };

            // Do not cache descriptions, invitees, conference links or raw calendar data.
            $location = trim((string) $event->LOCATION);
            $events[] = [
                'title' => trim((string) $event->SUMMARY) ?: 'Vereinstermin',
                'location' => preg_match('~https?://~i', $location) ? '' : $location,
                'start' => $start->getTimestamp(),
                'end' => $end->getTimestamp(),
                'allDay' => $allDay,
            ];
        }

        // Replace the previous list only after the entire feed has been processed.
        if (! Cache::put(self::CACHE_KEY, ['updated' => $now->timestamp, 'events' => $events], 86_400)) {
            throw new RuntimeException('Terminliste konnte nicht gespeichert werden.');
        }

        return count($events);
    }

    public function agenda(): array
    {
        $data = Cache::get(self::CACHE_KEY);
        $now = CarbonImmutable::now('Europe/Berlin')->locale('de');
        $updated = isset($data['updated']) ? $now->setTimestamp($data['updated']) : null;

        $months = collect($data['events'] ?? [])
            ->filter(fn (array $event) => $event['end'] > $now->timestamp || $event['start'] >= $now->timestamp)
            ->sortBy('start')
            ->map(function (array $event) use ($now): array {
                $event['start'] = $now->setTimestamp($event['start']);
                $event['end'] = $now->setTimestamp($event['end']);
                // iCalendar uses an exclusive end date for all-day events.
                if ($event['allDay']) {
                    $event['end'] = $event['end']->subDay();
                }

                return $event;
            })
            ->groupBy(fn (array $event) => $event['start']->translatedFormat('F Y'));

        return [
            'calendarLink' => 'https://calendar.google.com/calendar/embed?src='.rawurlencode(self::ID).'&ctz=Europe%2FBerlin',
            'months' => $months,
            'updated' => $updated,
            'stale' => $updated && $updated->lt($now->subMinutes(30)),
        ];
    }
}
