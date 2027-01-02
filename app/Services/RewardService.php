<?php

namespace App\Services;

use App\Enums\BaxxPurchaseStatus;
use App\Jobs\SyncMaddraxikonAccess;
use App\Models\Activity;
use App\Models\BaxxPurchase;
use App\Models\Reward;
use App\Models\RewardPurchase;
use App\Models\Team;
use App\Models\User;
use App\Services\Maddraxikon\MaddraxikonAccess;
use App\Services\Timeline\TimelineAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class RewardService
{
    /**
     * Legacy-Reward-Slugs, die weiterhin als gültige Freischaltungen gelten.
     *
     * @var array<string, array<int, string>>
     */
    private const array REWARD_SLUG_ALIASES = [
        'kompendium' => ['kompendium-suche'],
    ];

    private const string MITGLIEDERKARTE_SLUG = 'mitgliederkarte';

    private const string MITGLIEDERKARTE_TITLE = 'Mitgliederkarte';

    public function __construct(
        private readonly TeamPointService $teamPointService
    ) {}

    /**
     * @return array{
     *     status: 'ok'|'ambiguous-legacy'|'missing-members-team',
     *     earnedBaxx: int,
     *     purchasedBaxx: int,
     *     spentBaxx: ?int,
     *     availableBaxx: ?int,
     *     warning: ?string
     * }
     */
    public function getWalletState(User $user): array
    {
        $walletTeam = Team::membersTeam();

        if (! $walletTeam) {
            return [
                'status' => 'missing-members-team',
                'earnedBaxx' => 0,
                'purchasedBaxx' => 0,
                'spentBaxx' => null,
                'availableBaxx' => null,
                'warning' => $this->missingMembersTeamWarning(),
            ];
        }

        $earnedBaxx = $this->teamPointService->getUserPointsForTeam($user, $walletTeam);
        // Gekaufte Baxx stehen nicht in user_points, damit sie weder Rangliste noch Meilensteine verändern.
        $purchasedBaxx = (int) BaxxPurchase::query()
            ->where('user_id', $user->id)
            ->where('status', BaxxPurchaseStatus::Confirmed)
            ->sum('baxx');

        if ($this->hasAmbiguousLegacyPurchases($user)) {
            return [
                'status' => 'ambiguous-legacy',
                'earnedBaxx' => $earnedBaxx,
                'purchasedBaxx' => $purchasedBaxx,
                'spentBaxx' => null,
                'availableBaxx' => null,
                'warning' => $this->ambiguousLegacyWarning(),
            ];
        }

        $spentBaxx = $this->getAssignedSpentBaxx($user, $walletTeam);

        return [
            'status' => 'ok',
            'earnedBaxx' => $earnedBaxx,
            'purchasedBaxx' => $purchasedBaxx,
            'spentBaxx' => $spentBaxx,
            'availableBaxx' => max(0, $earnedBaxx + $purchasedBaxx - $spentBaxx),
            'warning' => null,
        ];
    }

    /**
     * Purchase a reward for a user.
     *
     * @throws ValidationException
     */
    public function purchaseReward(User $user, Reward $reward, ?int $confirmedCost = null): RewardPurchase
    {
        if (! $reward->is_active) {
            throw ValidationException::withMessages([
                'reward' => 'Diese Belohnung ist derzeit nicht verfügbar.',
            ]);
        }

        $purchase = DB::transaction(function () use ($user, $reward, $confirmedCost) {
            // A user row exists even before their first purchase. Serialize all
            // wallet spending before reading purchases or the available balance.
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $reward = Reward::query()->lockForUpdate()->findOrFail($reward->id);
            if (! $reward->is_active) {
                throw ValidationException::withMessages(['reward' => 'Diese Belohnung ist derzeit nicht verfügbar.']);
            }
            if ($reward->slug === 'bildersuche') {
                app(BildersucheAccessService::class)->assertPurchasable($user);
            }
            if ($reward->slug === 'zeitleiste') {
                app(TimelineAccess::class)->assertPurchasable($user, $reward, $confirmedCost);
            }
            if (in_array($reward->slug, MaddraxiversumAccess::slugs(), true)) {
                MaddraxiversumAccess::forUser($user)->assertPurchasable($reward->slug);
            }
            $isMonthlyCard = $reward->slug === MaddraxikonAccess::REWARD_SLUG;
            if ($isMonthlyCard) {
                app(MaddraxikonAccess::class)->assertPurchasable($user);
            }
            if ($confirmedCost !== null && $reward->cost_baxx !== $confirmedCost) {
                throw ValidationException::withMessages([
                    'reward' => "Der Preis hat sich auf {$reward->cost_baxx} Baxx geändert. Bitte bestätige den Kauf erneut.",
                ]);
            }

            // Die Monatskarte darf wiederholt gekauft werden und verlängert dann den Zugang.
            $alreadyUnlocked = ! $isMonthlyCard && RewardPurchase::where('user_id', $user->id)
                ->where('reward_id', $reward->id)
                ->active()
                ->exists();

            if ($alreadyUnlocked) {
                throw ValidationException::withMessages([
                    'reward' => 'Du hast diese Belohnung bereits freigeschaltet.',
                ]);
            }

            $this->assertSpendableWallet($user);

            $walletTeam = $this->resolveRewardWalletTeam();
            $availableBaxx = $this->getAvailableBaxx($user);

            if ($availableBaxx < $reward->cost_baxx) {
                throw ValidationException::withMessages([
                    'reward' => "Du benötigst {$reward->cost_baxx} Baxx, hast aber nur {$availableBaxx} verfügbar.",
                ]);
            }

            $purchase = RewardPurchase::create([
                'user_id' => $user->id,
                'reward_id' => $reward->id,
                'wallet_team_id' => $walletTeam->id,
                'cost_baxx' => $reward->cost_baxx,
                'purchased_at' => now(),
            ]);

            Activity::create([
                'user_id' => $user->id,
                'subject_type' => RewardPurchase::class,
                'subject_id' => $purchase->id,
                'action' => 'reward_unlocked',
            ]);

            return $purchase;
        });

        $this->syncMonthlyCard($purchase);

        return $purchase;
    }

    /**
     * Refund a reward purchase (admin action).
     */
    public function refundPurchase(RewardPurchase $purchase, User $admin): void
    {
        DB::transaction(function () use ($purchase, $admin): void {
            // Use the same user-before-purchase lock order as wallet spending.
            User::query()->whereKey($purchase->user_id)->lockForUpdate()->firstOrFail();
            $current = RewardPurchase::query()->lockForUpdate()->findOrFail($purchase->id);
            if ($current->isRefunded()) {
                throw ValidationException::withMessages(['purchase' => 'Dieser Kauf wurde bereits erstattet.']);
            }
            $current->update(['refunded_at' => now(), 'refunded_by' => $admin->id]);
        }, 3);
        $purchase->refresh();
        $this->syncMonthlyCard($purchase);
    }

    private function syncMonthlyCard(RewardPurchase $purchase): void
    {
        if ($purchase->reward?->slug === MaddraxikonAccess::REWARD_SLUG) {
            SyncMaddraxikonAccess::request();
        }
    }

    public function getEarnedBaxx(User $user): int
    {
        return $this->getWalletState($user)['earnedBaxx'];
    }

    /**
     * @throws LogicException
     */
    public function getAvailableBaxx(User $user): int
    {
        $walletState = $this->getWalletState($user);

        if (! is_int($walletState['availableBaxx'])) {
            throw new LogicException($walletState['warning'] ?? 'Das Baxx-Guthaben ist aktuell nicht verfügbar.');
        }

        return $walletState['availableBaxx'];
    }

    /**
     * @throws LogicException
     */
    public function getSpentBaxx(User $user): int
    {
        $walletState = $this->getWalletState($user);

        if (! is_int($walletState['spentBaxx'])) {
            throw new LogicException($walletState['warning'] ?? 'Das Baxx-Guthaben ist aktuell nicht verfügbar.');
        }

        return $walletState['spentBaxx'];
    }

    public function hasUnlockedReward(User $user, string $slug): bool
    {
        $rewardIds = Reward::query()
            ->whereIn('slug', $this->resolveRewardSlugs($slug))
            ->pluck('id');

        if ($rewardIds->isEmpty()) {
            return false;
        }

        return RewardPurchase::where('user_id', $user->id)
            ->whereIn('reward_id', $rewardIds)
            ->active()
            ->exists();
    }

    public function hasUnlockedRewardId(User $user, int $rewardId): bool
    {
        return RewardPurchase::where('user_id', $user->id)
            ->where('reward_id', $rewardId)
            ->active()
            ->exists();
    }

    public function resolveMitgliederkarteReward(): Reward
    {
        $reward = Reward::query()
            ->where('slug', self::MITGLIEDERKARTE_SLUG)
            ->first();

        if (! $reward) {
            $reward = Reward::query()
                ->where('title', self::MITGLIEDERKARTE_TITLE)
                ->oldest('id')
                ->first();
        }

        $defaults = $this->mitgliederkarteDefaults();

        if (! $reward) {
            return Reward::query()->create($defaults);
        }

        $updates = [];

        if ($reward->slug !== self::MITGLIEDERKARTE_SLUG && ! Reward::query()
            ->where('slug', self::MITGLIEDERKARTE_SLUG)
            ->whereKeyNot($reward->id)
            ->exists()) {
            $updates['slug'] = self::MITGLIEDERKARTE_SLUG;
        }

        if (blank($reward->title)) {
            $updates['title'] = $defaults['title'];
        }

        if (blank($reward->description)) {
            $updates['description'] = $defaults['description'];
        }

        if (blank($reward->category)) {
            $updates['category'] = $defaults['category'];
        }

        if (! is_int($reward->cost_baxx) || $reward->cost_baxx < 1) {
            $updates['cost_baxx'] = $defaults['cost_baxx'];
        }

        if (! is_int($reward->sort_order)) {
            $updates['sort_order'] = $defaults['sort_order'];
        }

        if ($reward->is_active === null) {
            $updates['is_active'] = $defaults['is_active'];
        }

        if ($updates !== []) {
            $reward->update($updates);
        }

        return $reward->fresh();
    }

    /**
     * @return array<int, string>
     */
    public function getUnlockedRewardSlugs(User $user): array
    {
        return Reward::query()
            ->whereIn(
                'id',
                RewardPurchase::query()
                    ->where('user_id', $user->id)
                    ->active()
                    ->pluck('reward_id')
            )
            ->pluck('slug')
            ->flatMap(fn (string $rewardSlug): array => $this->resolveRewardSlugs($rewardSlug))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<int>
     */
    public function getUnlockedRewardIds(User $user): array
    {
        return RewardPurchase::where('user_id', $user->id)
            ->active()
            ->pluck('reward_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * @throws AuthorizationException
     */
    public function assertRewardUnlocked(string $rewardSlug): void
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            throw new AuthorizationException('Nicht authentifiziert.');
        }

        if (! $this->hasUnlockedReward($user, $rewardSlug)) {
            throw new AuthorizationException('Du musst diese Belohnung zuerst im Bereich Belohnungen einlösen freischalten.');
        }
    }

    /**
     * @return array{title: string, description: string, category: string, slug: string, cost_baxx: int, is_active: bool, sort_order: int}
     */
    private function mitgliederkarteDefaults(): array
    {
        $legacyReward = collect(config('rewards.legacy', []))
            ->firstWhere('title', self::MITGLIEDERKARTE_TITLE);

        $description = is_array($legacyReward)
            ? (string) ($legacyReward['description'] ?? 'Zeigt die Wohnorte der Vereinsmitglieder auf einer Karte.')
            : 'Zeigt die Wohnorte der Vereinsmitglieder auf einer Karte.';

        $costBaxx = is_array($legacyReward)
            ? max(1, (int) ($legacyReward['points'] ?? 1))
            : 1;

        return [
            'title' => self::MITGLIEDERKARTE_TITLE,
            'description' => $description,
            'category' => 'Allgemein',
            'slug' => self::MITGLIEDERKARTE_SLUG,
            'cost_baxx' => $costBaxx,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    /**
     * @return array{
     *     total_spent_baxx: int,
     *     rewards_stats: Collection,
     *     never_purchased_rewards: Collection,
     *     recent_purchases: Collection
     * }
     */
    public function getAdminStatistics(): array
    {
        $totalSpentBaxx = (int) RewardPurchase::active()->sum('cost_baxx');

        $rewardsStats = Reward::query()
            ->withCount(['activePurchases as purchase_count'])
            ->withSum('activePurchases as total_baxx_earned', 'cost_baxx')
            ->orderByDesc('purchase_count')
            ->get();

        $neverPurchased = Reward::query()
            ->whereDoesntHave('activePurchases')
            ->where('is_active', true)
            ->get();

        $recentPurchases = RewardPurchase::with(['user', 'reward', 'refundedByUser'])
            ->latest('purchased_at')
            ->limit(50)
            ->get();

        return [
            'total_spent_baxx' => $totalSpentBaxx,
            'rewards_stats' => $rewardsStats,
            'never_purchased_rewards' => $neverPurchased,
            'recent_purchases' => $recentPurchases,
        ];
    }

    private function assertSpendableWallet(User $user): void
    {
        $walletState = $this->getWalletState($user);

        if ($walletState['status'] === 'ok') {
            return;
        }

        throw ValidationException::withMessages([
            'reward' => $walletState['warning'] ?? 'Das Baxx-Guthaben ist aktuell nicht verfügbar.',
        ]);
    }

    private function getAssignedSpentBaxx(User $user, Team $walletTeam): int
    {
        return (int) RewardPurchase::where('user_id', $user->id)
            ->active()
            ->where('wallet_team_id', $walletTeam->id)
            ->sum('cost_baxx');
    }

    private function resolveRewardWalletTeam(): Team
    {
        $walletTeam = Team::membersTeam();

        if (! $walletTeam) {
            throw new LogicException($this->missingMembersTeamWarning());
        }

        return $walletTeam;
    }

    private function hasAmbiguousLegacyPurchases(User $user): bool
    {
        return RewardPurchase::where('user_id', $user->id)
            ->active()
            ->whereNull('wallet_team_id')
            ->exists();
    }

    private function ambiguousLegacyWarning(): string
    {
        return 'Dein Baxx-Guthaben enthält ältere Käufe ohne eindeutige Wallet-Zuordnung. Bereits freigeschaltete Inhalte bleiben nutzbar, neue Käufe sind aktuell nicht möglich.';
    }

    private function missingMembersTeamWarning(): string
    {
        return 'Das Mitglieder-Team ist derzeit nicht verfügbar. Baxx-Guthaben und neue Freischaltungen können aktuell nicht geladen werden.';
    }

    /**
     * @return array<int, string>
     */
    private function resolveRewardSlugs(string $slug): array
    {
        foreach (self::REWARD_SLUG_ALIASES as $canonicalSlug => $legacySlugs) {
            $knownSlugs = [$canonicalSlug, ...$legacySlugs];

            if (in_array($slug, $knownSlugs, true)) {
                return $knownSlugs;
            }
        }

        return [$slug];
    }
}
