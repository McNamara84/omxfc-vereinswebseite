<?php

namespace App\Services;

use App\Enums\PollVisibility;
use App\Models\Team;
use App\Models\Veranstaltung;
use App\Services\Polls\ActivePollResolver;
use App\Support\UriSupport;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class PublicSitemap
{
    // Nur kanonische, indexierbare Seiten. Keine Bestätigungslinks oder Weiterleitungen.
    private const array PAGES = [
        'home', 'verein', 'baxx', 'kontakt', 'satzung', 'chronik', 'ehrenmitglieder',
        'termine', 'arbeitsgruppen', 'mitglied.werden', 'impressum', 'datenschutz',
        'spenden', 'changelog', 'fanfiction.public', 'zeitleiste.preview',
    ];

    public function xml(bool $refresh = false): string
    {
        $base = UriSupport::normalizeAbsoluteHttpUrl((string) config('app.url'));
        if (! $base || parse_url($base, PHP_URL_QUERY) !== null || parse_url($base, PHP_URL_FRAGMENT) !== null
            || parse_url($base, PHP_URL_USER) !== null
            || (app()->isProduction() && in_array(parse_url($base, PHP_URL_HOST), ['localhost', '127.0.0.1', '[::1]'], true))) {
            throw new RuntimeException('Für die Sitemap wird eine gültige öffentliche APP_URL benötigt.');
        }

        $base = rtrim($base, '/');
        $key = 'sitemap.xml.'.$base;
        if (! $refresh && is_string($cached = Cache::get($key))) {
            return $cached;
        }

        $sitemap = Sitemap::create();
        foreach (self::PAGES as $route) {
            $sitemap->add($base.route($route, absolute: false));
        }

        $groups = Team::query()->where('personal_team', false)->where('name', '!=', 'Mitglieder')
            ->whereNotNull('email')->where('email', '!=', '')->orderBy('id')->get();
        foreach ($groups as $group) {
            $sitemap->add($base.route('arbeitsgruppen.kontakt', $group, false));
        }

        foreach (Veranstaltung::query()->oeffentlichSichtbar()->orderBy('id')->get() as $event) {
            $url = Url::create($base.route('veranstaltungen.show', $event, false));
            if ($event->updated_at) {
                $url->setLastModificationDate($event->updated_at);
            }
            $sitemap->add($url);
        }

        $poll = app(ActivePollResolver::class)->current();
        if ($poll?->visibility === PollVisibility::Public && $poll->isWithinVotingWindow()) {
            $sitemap->add($base.route('umfrage.aktuell', absolute: false));
        }

        $xml = $sitemap->render();
        Cache::put($key, $xml, now()->addHour());

        return $xml;
    }
}
