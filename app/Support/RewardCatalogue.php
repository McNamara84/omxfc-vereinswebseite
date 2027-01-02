<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Reward;
use App\Services\Maddraxikon\MaddraxikonAccess;
use App\Services\MaddraxiversumAccess;
use Illuminate\Support\Str;

final class RewardCatalogue
{
    /** Reihenfolge der Einstiege. Weitere Angebote folgen in der Reihenfolge der Verwaltung. */
    private const array ORDER = ['kompendium', MaddraxikonAccess::REWARD_SLUG, 'maddraxiversum', 'zeitleiste', 'downloads-kurzgeschichte-1', 'bildersuche', 'statistiken'];

    /** @param  array{slug: string}  $offer */
    public static function priority(array $offer): int
    {
        $rank = array_search($offer['slug'], self::ORDER, true);

        return $rank === false ? count(self::ORDER) : $rank;
    }

    public static function section(Reward $reward): ?string
    {
        if (in_array($reward->slug, MaddraxiversumAccess::slugs(), true)) {
            return 'maddraxiversum';
        }

        return $reward->category === 'Statistiken' ? 'statistiken' : null;
    }

    public static function destination(Reward $reward): ?string
    {
        if ($reward->download?->is_active) {
            return route('downloads.download', $reward->download);
        }

        if ($reward->fanfiction) {
            return route('fanfiction.show', $reward->fanfiction);
        }

        if ($reward->threeDModel) {
            return route('3d-modelle.show', $reward->threeDModel);
        }

        if (self::section($reward) === 'maddraxiversum') {
            return route('karten.erde.index');
        }

        if (str_starts_with($reward->slug, 'statistik-')) {
            return route('statistik.index').'#'.Str::after($reward->slug, 'statistik-');
        }

        return match ($reward->slug) {
            'kompendium', 'kompendium-suche' => route('kompendium.index'),
            'bildersuche', 'zeitleiste' => route($reward->slug.'.index'),
            'mitgliederkarte' => route('mitglieder.karte'),
            MaddraxikonAccess::REWARD_SLUG => (string) config('maddraxikon.base_url'),
            default => null,
        };
    }

    public static function image(string $slug): string
    {
        return match ($slug) {
            'kompendium', 'kompendium-suche' => 'einschlag/baxx',
            'mitgliederkarte', 'maddraxiversum' => 'einschlag/mapdrax',
            'zeitleiste' => 'einschlag/termine',
            MaddraxikonAccess::REWARD_SLUG => 'einschlag/zugang',
            'downloads-kurzgeschichte-1' => 'belohnungen/geschichte',
            'downloads-proto', 'downloads-euphoriewurm' => 'einschlag/videokassetten',
            'maddraxiversum-suizza', 'maddraxiversum-doyzland', 'maddraxiversum-beljeq' => 'belohnungen/'.Str::after($slug, 'maddraxiversum-'),
            'statistik-top-romane' => 'einschlag/mx-699',
            'bildersuche', 'statistik-author-chart' => 'einschlag/mx-700',
            'statistik-teamplayer' => 'einschlag/mx-701',
            default => match (true) {
                str_starts_with($slug, 'maddraxiversum-') => 'einschlag/mapdrax',
                str_starts_with($slug, 'statistik-') => 'einschlag/archiv',
                str_starts_with($slug, 'fanfiction-') => 'einschlag/schreibtisch',
                str_starts_with($slug, '3d-') => 'einschlag/studio',
                default => 'einschlag/belohnungen',
            },
        };
    }

    /** Die vollständige Beschreibung der Verwaltung bleibt im Kaufdialog erhalten. */
    public static function summary(Reward $reward): string
    {
        return match ($reward->slug) {
            'kompendium' => 'Durchsuche die Romane im Volltext und finde einzelne Textstellen.',
            MaddraxikonAccess::REWARD_SLUG => 'Lies einen Monat lang alle Seiten im Maddraxikon.',
            'maddraxiversum' => 'Erkunde die Weltkarte und ergänze Länder, Reiserouten und Ortssuche.',
            'zeitleiste' => 'Folge der Geschichte von der Urzeit bis ins Jahr 2557.',
            'downloads-kurzgeschichte-1' => 'Eine Kurzgeschichte von Max T. Hardwet zum Download.',
            'bildersuche' => 'Finde Titelbilder nach Figuren, Orten oder Motiven.',
            'maddraxiversum-suizza' => 'Entdecke Züri und die Bergwelt der Alpen.',
            'maddraxiversum-doyzland' => 'Erkunde die Ruinen von Coellen.',
            'maddraxiversum-beljeq' => 'Erkunde Bryssels und seine Umgebung.',
            'statistik-top-romane' => 'Die besten Romane nach den Bewertungen im Maddraxikon.',
            'statistik-author-chart' => 'Anzahl der veröffentlichten Maddrax-Romane pro Person.',
            'statistik-teamplayer' => 'Welche Autorinnen und Autoren schreiben besonders oft zusammen?',
            default => Str::limit((string) $reward->description, 135, preserveWords: true),
        };
    }

    /** @param  array{title: string, label: string, summary: string, description: ?string, category: string, section: ?string}  $offer */
    public static function matches(array $offer, string $query): bool
    {
        $text = implode(' ', [$offer['title'], $offer['label'], $offer['summary'], $offer['description'] ?? '', $offer['category']]);
        if ($offer['section'] === 'maddraxiversum') {
            $text .= ' Weltkarte';
        }

        return Str::contains(Str::ascii($text), Str::ascii($query), ignoreCase: true);
    }
}
