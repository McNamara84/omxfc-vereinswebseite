<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Role;
use App\Models\Reward;
use App\Models\User;
use App\Support\MaddraxiversumFog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

final readonly class MaddraxiversumAccess
{
    public const string BASE = 'maddraxiversum';

    public const array CYCLES = [
        2 => 'reiserouten-meeraka',
        3 => 'reiserouten-expedition',
        4 => 'reiserouten-kratersee',
    ];

    public const string SEARCH = 'ortssuche';

    public const string COMING_SOON = 'Erscheint mit dem nächsten Update';

    /** Kaufpositionen in Leaflet-Reihenfolge [Breite, Länge], zugleich Reihenfolge der Tabelle. */
    public const array COUNTRIES = [
        'suizza' => [46.8, 8.2],
        'doyzland' => [51.1, 10.4],
        'beljeq' => [50.7, 4.7],
        'fraace' => [46.55, 2.1],
        'britana' => [52.75, -1.7],
        'sveedi' => [60.7, 15.2],
        'thul-izela' => [64.98, -18.85],
        'new-york' => [42.92, -75.5],
        'new-jersey' => [40.0, -74.5],
        'sylvaania' => [40.9, -77.716667],
        'district-of-columbia' => [38.904722, -77.016389],
        'maryland' => [39.426, -77.534],
        'floydaa' => [28.34, -81.55],
        'virginia' => [37.56, -78.65],
        'tennessee' => [35.81, -86.05],
        'north-carolina' => [35.5, -80.0],
        'south-carolina' => [33.95, -80.95],
        'georgia' => [32.683333, -83.416667],
        'texx' => [31.666667, -99.45],
        'arkansas' => [34.904722, -92.438889],
        'new-mexico' => [34.35, -106.14],
        'oklahoma' => [35.4, -97.8],
        'arizona' => [34.286667, -111.656944],
        'nevada' => [38.585, -116.98],
        'calfoonien' => [37.08, -119.68],
        'oregon' => [43.935833, -120.575],
        'washington' => [47.504596, -120.504539],
        'britisch-kolumbien' => [53.726669, -127.647621],
        'yukon' => [64.282327, -135.0],
        'alaska' => [64.5, -153.8],
        'tschukotka' => [66.66667, 171.0],
        'nordwest-territorien' => [65.016667, -117.95],
        'jakutien' => [66.0, 133.0],
        'krasnojarsk' => [62.45, 96.3],
        'irkutsk' => [55.8, 98.2],
        'tuwa' => [52.3, 94.8],
        'chabarowsk' => [56.43, 137.05],
        'amur' => [52.22, 132.32],
        'juedische-autonome-oblast' => [48.554, 134.46],
        'primorje' => [45.46, 135.2],
        'kore' => [41.43, 127.45],
        'mongolei' => [47.54, 99.45],
        'cinna' => [36.81, 112.0],
        'kasachstan' => [49.0, 69.4],
        'magadan' => [62.55, 154.0],
        'tjumen' => [63.5, 72.0],
        'komi' => [64.4, 55.0],
        'perm' => [58.15, 56.0],
        'poolen' => [52.09, 19.32],
        'swerdlowsk' => [59.125, 61.55],
    ];

    public bool $hasAccess;

    public bool $honorary;

    /** @param list<string> $unlocked */
    public function __construct(User $user, private array $unlocked)
    {
        $this->honorary = $user->mitgliederTeamRole() === Role::Ehrenmitglied;
        $this->hasAccess = $this->honorary || in_array(self::BASE, $unlocked, true);
    }

    public static function forUser(User $user): self
    {
        /** @var list<string> $slugs */
        $slugs = Reward::query()
            ->whereHas('activePurchases', fn (Builder $query) => $query->where('user_id', $user->id))
            ->whereIn('slug', self::slugs())
            ->pluck('slug')->all();

        return new self($user, $slugs);
    }

    /** @return list<string> */
    public static function slugs(): array
    {
        return [self::BASE, ...self::extensionSlugs()];
    }

    /** @return list<string> */
    public static function extensionSlugs(): array
    {
        return array_map(self::slug(...), [...array_keys(self::COUNTRIES), ...self::CYCLES, self::SEARCH]);
    }

    public static function slug(string $country): string
    {
        return self::BASE.'-'.$country;
    }

    /** @return list<string> */
    public function countries(): array
    {
        return array_values(array_filter(array_keys(self::COUNTRIES),
            fn (string $key): bool => $this->hasAccess && in_array(self::slug($key), $this->unlocked, true)));
    }

    public function fog(): MaddraxiversumFog
    {
        return new MaddraxiversumFog($this->countries());
    }

    /** @return list<int> */
    public function cycles(): array
    {
        if (! $this->hasAccess) {
            return [];
        }

        return [1, ...array_keys(array_filter(self::CYCLES,
            fn (string $key): bool => in_array(self::slug($key), $this->unlocked, true)))];
    }

    public function canSearch(): bool
    {
        return $this->hasAccess && in_array(self::slug(self::SEARCH), $this->unlocked, true);
    }

    public function assertPurchasable(string $slug): void
    {
        if ($slug === self::BASE && $this->honorary) {
            throw ValidationException::withMessages(['reward' => 'Als Ehrenmitglied hast du bereits kostenlosen Grundzugang.']);
        }
        if ($slug !== self::BASE && ! $this->hasAccess) {
            throw ValidationException::withMessages(['reward' => 'Schalte zuerst den Grundzugang zur Karte der Erde frei.']);
        }
    }

    /** @return array<string, array{title: string, cost: int, notice: ?string}> */
    private function pendingOffers(array $keys): array
    {
        if (! $this->hasAccess) {
            return [];
        }

        $rewards = Reward::query()->where('disabled_by_rollback', false)
            ->whereIn('slug', array_diff(array_map(self::slug(...), $keys), $this->unlocked))->get();
        $pending = [];
        foreach ($rewards as $reward) {
            $pending[$reward->slug] = [
                'title' => $reward->title,
                'cost' => $reward->cost_baxx,
                'notice' => $reward->is_active ? null : self::COMING_SOON,
            ];
        }

        return $pending;
    }

    /** @return list<array{country: string, title: string, cost: int, point: array{float, float}, fallbackPoint?: array{float, float}, notice: ?string}> */
    public function offers(): array
    {
        $pending = $this->pendingOffers(array_keys(self::COUNTRIES));
        $offers = [];
        foreach (self::COUNTRIES as $key => $point) {
            if (! isset($pending[self::slug($key)])) {
                continue;
            }
            $offer = ['country' => $key, 'point' => $point, ...$pending[self::slug($key)]];
            if ($key === 'tschukotka') {
                // Von Alaska aus ist oft nur die Ostspitze der Halbinsel im Bild.
                $offer['fallbackPoint'] = [66.7, -175.2];
            }
            $offers[] = $offer;
        }

        return $offers;
    }

    /** @return array<int, array{cycle: int, title: string, cost: int, notice: ?string}> */
    public function cycleOffers(): array
    {
        $pending = $this->pendingOffers(self::CYCLES);
        $offers = [];
        foreach (self::CYCLES as $cycle => $key) {
            if (isset($pending[self::slug($key)])) {
                $offers[$cycle] = ['cycle' => $cycle, ...$pending[self::slug($key)]];
            }
        }

        return $offers;
    }

    /** @return array{search: true, title: string, cost: int, notice: ?string}|null */
    public function searchOffer(): ?array
    {
        $offer = array_first($this->pendingOffers([self::SEARCH]));

        return $offer === null ? null : ['search' => true, ...$offer];
    }
}
