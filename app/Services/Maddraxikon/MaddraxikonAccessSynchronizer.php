<?php

declare(strict_types=1);

namespace App\Services\Maddraxikon;

use App\Exceptions\MaddraxikonApiException;
use App\Models\MaddraxikonAccessGrant;
use App\Models\MaddraxikonAccountLink;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Überträgt Zugänge als befristete Gruppen in das Maddraxikon.
 *
 * Das Wiki wird nur angesprochen, wenn sich etwas geändert hat. Fällt die Website aus,
 * beendet das Ablaufdatum im Wiki jeden Zugang trotzdem von selbst.
 */
final readonly class MaddraxikonAccessSynchronizer
{
    public const int AUTHOR_EDITS = 10;

    public const int AUTHOR_DAYS = 90;

    /** Rollierende Zugänge werden erst kurz vor dem Ende neu geschrieben. */
    private const int RENEW_WITHIN_DAYS = 30;

    private const int KEEP_EXPIRED_AUTHORS_DAYS = 30;

    /** Der Rest folgt im nächsten Lauf, damit kein Lauf am Zeitlimit des Jobs abbricht. */
    private const int RUN_SECONDS = 90;

    public function __construct(
        private MaddraxikonAccess $access,
        private MaddraxikonAccessClient $client,
        private MaddraxikonApiClient $api,
        private MaddraxikonMonitoring $monitoring,
    ) {}

    public function syncMembers(): void
    {
        if (! MaddraxikonAccess::enabled()) {
            return;
        }

        $wikiKey = (string) config('maddraxikon.wiki_key');
        $deadline = hrtime(true) + self::RUN_SECONDS * 1_000_000_000;
        $grants = MaddraxikonAccessGrant::query()
            ->forWiki($wikiKey, MaddraxikonAccessGrant::GROUP_MEMBER)
            ->get()->keyBy('wiki_user_id');

        foreach (MaddraxikonAccountLink::query()->active()->where('wiki_key', $wikiKey)->with('user')->lazyById(200) as $link) {
            $until = $link->user instanceof User ? $this->access->targetUntil($link->user) : null;
            if ($until === null) {
                continue;
            }

            $grant = $grants->pull($link->wiki_user_id);
            if ($grant instanceof MaddraxikonAccessGrant && ! $this->memberNeedsUpdate($grant, $until, $this->access->isFree($link->user))) {
                continue;
            }
            if (! $this->set($grant ?? $this->newGrant($link->wiki_user_id, MaddraxikonAccessGrant::GROUP_MEMBER), $link->wiki_username, $until)
                || hrtime(true) > $deadline) {
                return;
            }
        }

        // Übrig sind Einträge ohne Anspruch: erstattet, getrennt, ausgetreten, gelöscht oder abgelaufen.
        foreach ($grants as $grant) {
            if (! $this->remove($grant) || hrtime(true) > $deadline) {
                return;
            }
        }

        $this->monitoring->recordAccessSync();
    }

    public function refreshAuthors(): void
    {
        if (! MaddraxikonAccess::enabled()) {
            return;
        }

        $serviceAccount = $this->normalizeName((string) config('services.maddraxikon.access_user'));
        $authors = collect($this->api->recentEdits(CarbonImmutable::now()->subDays(self::AUTHOR_DAYS)))
            ->reject(fn (array $edit): bool => $this->normalizeName($edit['username']) === $serviceAccount)
            ->groupBy('user_id')
            ->filter(fn ($edits): bool => $edits->count() >= self::AUTHOR_EDITS);
        $grants = MaddraxikonAccessGrant::query()
            ->forWiki((string) config('maddraxikon.wiki_key'), MaddraxikonAccessGrant::GROUP_AUTHOR)
            ->get()->keyBy('wiki_user_id');
        $renewBefore = CarbonImmutable::now()->addDays(self::RENEW_WITHIN_DAYS);

        foreach ($authors as $wikiUserId => $edits) {
            $latest = $edits->sortByDesc(fn (array $edit): int => $edit['edited_at']->getTimestamp())->values();
            // Genau an diesem Tag fällt die zehntletzte Bearbeitung aus dem Zeitraum.
            $until = $latest[self::AUTHOR_EDITS - 1]['edited_at']->addDays(self::AUTHOR_DAYS);
            $grant = $grants->get($wikiUserId);
            $synced = $grant?->synced_until;
            if ($synced !== null && $grant->last_error === null
                && ($synced->greaterThanOrEqualTo($renewBefore) || $until->lessThanOrEqualTo($synced))) {
                continue;
            }
            if (! $this->set($grant ?? $this->newGrant((int) $wikiUserId, MaddraxikonAccessGrant::GROUP_AUTHOR), $latest[0]['username'], $until)) {
                break;
            }
        }

        MaddraxikonAccessGrant::query()
            ->where('group', MaddraxikonAccessGrant::GROUP_AUTHOR)
            ->whereRaw('COALESCE(synced_until, updated_at) < ?', [now()->subDays(self::KEEP_EXPIRED_AUTHORS_DAYS)])
            ->delete();
    }

    private function memberNeedsUpdate(MaddraxikonAccessGrant $grant, CarbonImmutable $until, bool $free): bool
    {
        if ($grant->last_error !== null || $grant->synced_until === null) {
            return true;
        }

        return $free
            ? $grant->synced_until->lessThan(CarbonImmutable::now()->addDays(self::RENEW_WITHIN_DAYS))
            // Als Text vergleichen: In der doppelten Stunde der Zeitumstellung wäre derselbe Wert sonst ungleich.
            : $grant->synced_until->toDateTimeString() !== $until->toDateTimeString();
    }

    private function newGrant(int $wikiUserId, string $group): MaddraxikonAccessGrant
    {
        return new MaddraxikonAccessGrant([
            'wiki_key' => (string) config('maddraxikon.wiki_key'),
            'wiki_user_id' => $wikiUserId,
            'group' => $group,
        ]);
    }

    /** @return bool `false`, wenn der Lauf enden muss */
    private function set(MaddraxikonAccessGrant $grant, string $username, CarbonImmutable $until): bool
    {
        // Vor dem Aufruf speichern: Nach einem Abbruch ist die Gruppe sonst im Wiki, aber hier unbekannt.
        $grant->fill(['wiki_username' => $username])->save();

        return $this->attempt($grant, function () use ($grant, $until): void {
            $this->client->setGroup($grant->wiki_user_id, $grant->group, $until);
            $grant->update(['synced_until' => $until, 'last_error' => null]);
        });
    }

    /** @return bool `false`, wenn der Lauf enden muss */
    private function remove(MaddraxikonAccessGrant $grant): bool
    {
        if ($grant->synced_until?->isPast() && $grant->last_error === null) {
            $grant->delete();

            return true;
        }

        return $this->attempt($grant, function () use ($grant): void {
            $this->client->removeGroup($grant->wiki_user_id, $grant->group);
            $grant->delete();
        });
    }

    /** @param callable(): void $change */
    private function attempt(MaddraxikonAccessGrant $grant, callable $change): bool
    {
        try {
            $change();

            return true;
        } catch (MaddraxikonApiException $exception) {
            $grant->update(['last_error' => Str::limit($exception->getMessage(), 500)]);
            Log::warning('Maddraxikon-Zugang konnte nicht übertragen werden.', [
                'event' => 'maddraxikon.access.change_failed',
                'group' => $grant->group,
                'api_code' => $exception->apiCode,
                'http_status' => $exception->statusCode,
            ]);

            return ! in_array($exception->apiCode, [MaddraxikonAccessClient::LOGIN_FAILED, MaddraxikonAccessClient::UNREACHABLE], true);
        }
    }

    /** MediaWiki schreibt den ersten Buchstaben groß und behandelt Unterstriche als Leerzeichen. */
    private function normalizeName(string $name): string
    {
        return mb_ucfirst(trim(str_replace('_', ' ', $name)));
    }
}
