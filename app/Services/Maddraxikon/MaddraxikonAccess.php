<?php

declare(strict_types=1);

namespace App\Services\Maddraxikon;

use App\Enums\Role;
use App\Models\MaddraxikonAccountLink;
use App\Models\Reward;
use App\Models\RewardPurchase;
use App\Models\User;
use App\Services\BildersucheAccessService;
use Carbon\CarbonImmutable;

/**
 * Berechnet, bis wann ein Mitglied das Maddraxikon lesen darf.
 *
 * Die Laufzeit ergibt sich immer neu aus Startmonat und nicht erstatteten Käufen.
 * Eine Erstattung braucht dadurch keine Korrekturbuchung.
 */
final readonly class MaddraxikonAccess
{
    public const string REWARD_SLUG = 'maddraxikon-monatskarte';

    /** Freier Zugang wird rollierend vergeben, damit er ohne Abgleich von selbst endet. */
    public const int FREE_DAYS = 60;

    public function __construct(
        private AccountEligibility $eligibility,
        private BildersucheAccessService $wikiTeam,
    ) {}

    public static function enabled(): bool
    {
        return (bool) config('maddraxikon.features.access_enabled');
    }

    public function activeLink(User $user): ?MaddraxikonAccountLink
    {
        return MaddraxikonAccountLink::query()
            ->active()
            ->where('wiki_key', (string) config('maddraxikon.wiki_key'))
            ->where('user_id', $user->getKey())
            ->first();
    }

    public function isFree(User $user): bool
    {
        return $this->eligibility->isEligible($user)
            && ($user->mitgliederTeamRole() === Role::Ehrenmitglied || $this->wikiTeam->isAgMember($user));
    }

    /** Ende von Startmonat und gekauften Monaten, auch wenn es schon vergangen ist. */
    public function paidUntil(User $user): ?CarbonImmutable
    {
        $starts = RewardPurchase::query()
            ->active()
            ->where('user_id', $user->getKey())
            ->whereIn('reward_id', Reward::query()->select('id')->where('slug', self::REWARD_SLUG))
            ->pluck('purchased_at')
            ->push($user->maddraxikon_start_month_at)
            ->filter()
            ->map(fn ($start): CarbonImmutable => CarbonImmutable::instance($start))
            ->sortBy(fn (CarbonImmutable $start): int => $start->getTimestamp());

        $until = null;
        foreach ($starts as $start) {
            $until = ($until === null || $until->lessThan($start) ? $start : $until)->addMonthNoOverflow();
        }

        return $until;
    }

    /** Ablaufdatum für das Wiki. `null` heißt: kein Zugang über die Vereinswebsite. */
    public function targetUntil(User $user): ?CarbonImmutable
    {
        if (! $this->eligibility->isEligible($user) || ! $this->activeLink($user) instanceof MaddraxikonAccountLink) {
            return null;
        }
        if ($this->isFree($user)) {
            return CarbonImmutable::now()->addDays(self::FREE_DAYS);
        }
        $until = $this->paidUntil($user);

        return $until?->isFuture() ? $until : null;
    }

    /** Der kostenlose Startmonat wird pro Mitglied genau einmal vergeben. */
    public function grantStartMonth(User $user): bool
    {
        $granted = User::query()
            ->whereKey($user->getKey())
            ->whereNull('maddraxikon_start_month_at')
            ->update(['maddraxikon_start_month_at' => now()]) === 1;

        $user->setAttribute('maddraxikon_start_month_at', User::query()->whereKey($user->getKey())->value('maddraxikon_start_month_at'));
        $user->syncOriginalAttribute('maddraxikon_start_month_at');

        return $granted;
    }
}
