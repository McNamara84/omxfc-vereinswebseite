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
        return [self::BASE, ...array_map(self::slug(...), array_keys(self::COUNTRIES))];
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

    public function assertPurchasable(string $slug): void
    {
        if ($slug === self::BASE && $this->honorary) {
            throw ValidationException::withMessages(['reward' => 'Als Ehrenmitglied hast du bereits kostenlosen Grundzugang.']);
        }
        if ($slug !== self::BASE && ! $this->hasAccess) {
            throw ValidationException::withMessages(['reward' => 'Schalte zuerst den Grundzugang zum Maddraxiversum frei.']);
        }
    }

    /** @return list<array{country: string, title: string, cost: int, point: array{float, float}}> */
    public function offers(): array
    {
        if (! $this->hasAccess) {
            return [];
        }

        $available = Reward::query()->where('is_active', true)
            ->whereIn('slug', array_diff(self::slugs(), $this->unlocked))
            ->get()->keyBy('slug');

        $offers = [];
        foreach (self::COUNTRIES as $key => $point) {
            /** @var (Reward&object{title: string, cost_baxx: int})|null $reward */
            $reward = $available->get(self::slug($key));
            if ($reward) {
                $offers[] = ['country' => $key, 'title' => $reward->title, 'cost' => $reward->cost_baxx, 'point' => $point];
            }
        }

        return $offers;
    }
}
