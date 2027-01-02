<?php

declare(strict_types=1);

namespace App\Services\Maddraxikon;

use App\Enums\Role;
use App\Models\MaddraxikonAccessGrant;
use App\Models\MaddraxikonAccountLink;
use App\Models\Reward;
use App\Models\RewardPurchase;
use App\Models\User;
use App\Services\BildersucheAccessService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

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

    /** Ein zweiter Kauf in dieser Zeit ist ein Doppelklick und keine Verlängerung. */
    private const int DOUBLE_PURCHASE_SECONDS = 60;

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

    /** Aktive Autorinnen und Autoren erkennt der tägliche Abgleich mit dem Wiki. */
    public function hasAuthorAccess(User $user): bool
    {
        $link = $this->activeLink($user);

        return $link instanceof MaddraxikonAccountLink && MaddraxikonAccessGrant::query()
            ->forWiki($link->wiki_key, MaddraxikonAccessGrant::GROUP_AUTHOR)
            ->where('wiki_user_id', $link->wiki_user_id)
            ->where('synced_until', '>', now())
            ->exists();
    }

    /** Ob die Monatskarte für dieses Konto überhaupt angeboten wird. */
    public function isOffered(User $user): bool
    {
        return self::enabled() && $this->eligibility->isEligible($user);
    }

    /** @throws ValidationException */
    public function assertPurchasable(User $user): void
    {
        $error = match (true) {
            ! $this->isOffered($user) => 'Diese Belohnung ist derzeit nicht verfügbar.',
            ! $this->activeLink($user) instanceof MaddraxikonAccountLink => 'Verknüpfe zuerst dein Maddraxikon-Konto in deinem Profil.',
            $this->isFree($user) || $this->hasAuthorAccess($user) => 'Du hast bereits freien Zugang.',
            $this->cardPurchases($user)
                ->where('purchased_at', '>', now()->subSeconds(self::DOUBLE_PURCHASE_SECONDS))
                ->exists() => 'Du hast gerade eben eine Monatskarte gekauft.',
            default => null,
        };

        if ($error !== null) {
            throw ValidationException::withMessages(['reward' => $error]);
        }
    }

    /** Ende von Startmonat und gekauften Monaten, auch wenn es schon vergangen ist. */
    public function paidUntil(User $user): ?CarbonImmutable
    {
        $starts = $this->cardPurchases($user)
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

    /**
     * Zugang für die Anzeige im Profil. `pending` heißt: Das Wiki kennt ihn noch nicht.
     *
     * @return array{state: 'free'|'author'|'paid'|'none', until: ?CarbonImmutable, pending: bool}
     */
    public function status(User $user): array
    {
        $target = $this->targetUntil($user);
        $free = $target instanceof CarbonImmutable && $this->isFree($user);
        if (! $free && $this->hasAuthorAccess($user)) {
            return ['state' => 'author', 'until' => null, 'pending' => false];
        }
        if (! $target instanceof CarbonImmutable) {
            return ['state' => 'none', 'until' => null, 'pending' => false];
        }

        $link = $this->activeLink($user);
        $synced = MaddraxikonAccessGrant::query()
            ->forWiki((string) $link?->wiki_key, MaddraxikonAccessGrant::GROUP_MEMBER)
            ->where('wiki_user_id', $link?->wiki_user_id)
            ->where('synced_until', '>', now())
            ->exists();

        return ['state' => $free ? 'free' : 'paid', 'until' => $free ? null : $target, 'pending' => ! $synced];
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

    /** @return Builder<RewardPurchase> */
    private function cardPurchases(User $user): Builder
    {
        return RewardPurchase::query()
            ->active()
            ->where('user_id', $user->getKey())
            ->whereIn('reward_id', Reward::query()->select('id')->where('slug', self::REWARD_SLUG));
    }
}
