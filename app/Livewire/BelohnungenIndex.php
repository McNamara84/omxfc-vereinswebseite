<?php

namespace App\Livewire;

use App\Enums\BaxxPurchaseStatus;
use App\Enums\Role;
use App\Models\BaxxPurchase;
use App\Models\BaxxShopSetting;
use App\Models\Reward;
use App\Models\Team;
use App\Services\BildersucheAccessService;
use App\Services\MaddraxiversumAccess;
use App\Services\ReviewBaxxService;
use App\Services\RewardService;
use App\Services\Timeline\TimelineAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

class BelohnungenIndex extends Component
{
    #[Url(except: 'alle')]
    public string $filter = 'alle';

    #[Url(except: 'alle')]
    public string $categoryFilter = 'alle';

    public bool $showHistory = false;

    /** @return Collection<int, array{at: mixed, label: string, amount: int}> */
    #[Computed]
    public function movements(): Collection
    {
        $user = Auth::user();
        $team = Team::membersTeam();
        if (! $team) {
            return collect();
        }

        // Nur das Vereinskonto auswerten. Eine Erstattung ist eine eigene Bewegung.
        $credits = $user->points()->where('team_id', $team->id)->with('todo:id,title')
            ->latest()->limit(20)->get()->map(fn ($entry) => [
                'at' => $entry->created_at, 'label' => $entry->todo?->title ?? 'Baxx-Buchung', 'amount' => $entry->points,
            ]);
        $purchases = $user->rewardPurchases()->where('wallet_team_id', $team->id)->with('reward:id,title');
        $debits = (clone $purchases)->latest('purchased_at')->limit(20)->get()->map(fn ($entry) => [
            'at' => $entry->purchased_at, 'label' => $entry->reward?->title ?? 'Freischaltung', 'amount' => -$entry->cost_baxx,
        ]);
        $refunds = $purchases->refunded()->latest('refunded_at')->limit(20)->get()->map(fn ($entry) => [
            'at' => $entry->refunded_at, 'label' => 'Erstattung · '.($entry->reward?->title ?? 'Freischaltung'), 'amount' => $entry->cost_baxx,
        ]);

        $bought = BaxxPurchase::query()->where('user_id', $user->id)->whereNotNull('confirmed_at');
        $boughtCredits = (clone $bought)->latest('confirmed_at')->limit(20)->get()->map(fn (BaxxPurchase $entry) => [
            'at' => $entry->confirmed_at, 'label' => 'Baxx-Kauf '.$entry->number, 'amount' => $entry->baxx,
        ]);
        $boughtRefunds = $bought->where('status', BaxxPurchaseStatus::Refunded)->latest('closed_at')->limit(20)->get()->map(fn (BaxxPurchase $entry) => [
            'at' => $entry->closed_at, 'label' => 'Erstattung · Baxx-Kauf '.$entry->number, 'amount' => -$entry->baxx,
        ]);

        return $credits->concat($debits)->concat($refunds)->concat($boughtCredits)->concat($boughtRefunds)->sortByDesc('at')->take(20)->values();
    }

    #[Computed]
    public function walletState(): array
    {
        return app(RewardService::class)->getWalletState(Auth::user());
    }

    #[Computed]
    public function availableBaxx(): int
    {
        return $this->walletState['availableBaxx'] ?? 0;
    }

    #[Computed]
    public function earnedBaxx(): int
    {
        return $this->walletState['earnedBaxx'];
    }

    #[Computed]
    public function purchasedBaxx(): int
    {
        return $this->walletState['purchasedBaxx'];
    }

    #[Computed]
    public function shopIsActive(): bool
    {
        return BaxxShopSetting::pageIsActive();
    }

    #[Computed]
    public function spentBaxx(): int
    {
        return $this->walletState['spentBaxx'] ?? 0;
    }

    #[Computed]
    public function walletWarning(): ?string
    {
        return $this->walletState['warning'];
    }

    #[Computed]
    public function hasAvailableWallet(): bool
    {
        return is_int($this->walletState['availableBaxx']);
    }

    #[Computed]
    public function rewards(): array
    {
        $user = Auth::user();
        $rewardService = app(RewardService::class);
        $unlockedRewardSlugs = $rewardService->getUnlockedRewardSlugs($user);
        $map = new MaddraxiversumAccess($user, $unlockedRewardSlugs);
        $walletAvailableBaxx = $this->hasAvailableWallet ? $this->availableBaxx : null;

        $query = $this->visibleRewardsQuery()->orderBy('sort_order')->orderBy('cost_baxx');

        if ($this->categoryFilter !== 'alle') {
            $query->byCategory($this->categoryFilter);
        }

        $rewards = $query->get()->map(function (Reward $reward) use ($unlockedRewardSlugs, $walletAvailableBaxx, $user, $map) {
            $mapOrder = array_search($reward->slug, MaddraxiversumAccess::slugs(), true);
            $honorary = ($mapOrder === 0 || $reward->slug === 'zeitleiste') && $map->honorary;
            $agAccess = in_array($reward->slug, ['bildersuche', 'zeitleiste'], true) && app(BildersucheAccessService::class)->isAgMember($user);
            $purchased = $agAccess || $honorary || in_array($reward->slug, $unlockedRewardSlugs, true);
            $canAfford = $walletAvailableBaxx !== null && $walletAvailableBaxx >= $reward->cost_baxx;
            $missingBaxx = $walletAvailableBaxx !== null && ! $canAfford
                ? $reward->cost_baxx - $walletAvailableBaxx
                : null;

            return [
                'id' => $reward->id,
                'title' => $reward->title,
                'description' => $reward->description,
                'category' => $reward->category,
                'cost_baxx' => $reward->cost_baxx,
                'purchased' => $purchased,
                'upcoming' => ! $reward->is_active && ! $purchased,
                'map_order' => $mapOrder,
                'honorary' => $honorary,
                'requires_map' => $mapOrder !== false && $mapOrder > 0 && ! $map->hasAccess,
                'ag_access' => $agAccess,
                'feature_url' => $purchased && in_array($reward->slug, ['bildersuche', 'zeitleiste'], true) ? route($reward->slug.'.index') : null,
                'can_afford' => $canAfford,
                'wallet_unavailable' => $walletAvailableBaxx === null,
                'missing_baxx' => $missingBaxx,
            ];
        });

        // Apply status filter
        if ($this->filter === 'freigeschaltet') {
            $rewards = $rewards->where('purchased', true);
        } elseif ($this->filter === 'nicht_freigeschaltet') {
            $rewards = $rewards->where('purchased', false);
        }

        return $rewards->groupBy('category')->toArray();
    }

    #[Computed]
    public function categories(): array
    {
        return $this->visibleRewardsQuery()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category')
            ->toArray();
    }

    private function visibleRewardsQuery(): Builder
    {
        // Bereits gekaufte Karteninhalte bleiben auch bei einem Verkaufsstopp sichtbar.
        $query = Reward::query()->where(function (Builder $query) {
            $query->active()->orWhere(function (Builder $query) {
                $query->whereIn('slug', MaddraxiversumAccess::extensionSlugs())->where('disabled_by_rollback', false);
            })->orWhere(function (Builder $query) {
                $query->whereIn('slug', MaddraxiversumAccess::slugs())
                    ->whereHas('activePurchases', fn ($purchases) => $purchases->where('user_id', Auth::id()));
            });
            if (Auth::user()->mitgliederTeamRole() === Role::Ehrenmitglied) {
                $query->orWhere('slug', MaddraxiversumAccess::BASE);
            }
        });
        if (! config('bildersuche.enabled') || ! app(BildersucheAccessService::class)->isEligible(Auth::user())) {
            $query->where('slug', '!=', 'bildersuche');
        }
        $timeline = app(TimelineAccess::class);
        if (! $timeline->eligible(Auth::user()) || ! $timeline->available()) {
            $query->where('slug', '!=', 'zeitleiste');
        }

        return $query;
    }

    #[Computed]
    public function reviewRewardConfiguration(): array
    {
        return app(ReviewBaxxService::class)->getMemberConfiguration();
    }

    public function purchase(int $rewardId, ?int $confirmedCost = null): void
    {
        $reward = Reward::findOrFail($rewardId);
        $service = app(RewardService::class);

        try {
            if ($confirmedCost === null && in_array($reward->slug, MaddraxiversumAccess::slugs(), true)) {
                throw ValidationException::withMessages(['reward' => 'Bitte bestätige zuerst den angezeigten Preis.']);
            }
            $purchase = $service->purchaseReward(Auth::user(), $reward, $confirmedCost);
            $this->dispatch('toast', type: 'success', title: e($reward->title).' freigeschaltet!', description: "{$purchase->cost_baxx} Baxx wurden abgezogen.");
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first();
            $this->dispatch('toast', type: 'error', title: 'Fehler', description: $message);
        }

        // Invalidate computed caches (earnedBaxx bleibt – ein Kauf ändert nicht die verdienten Baxx)
        unset($this->walletState, $this->availableBaxx, $this->spentBaxx, $this->walletWarning, $this->hasAvailableWallet, $this->rewards, $this->movements);
        $this->dispatch('baxx-updated', balance: $this->walletState['availableBaxx']);
        if (isset($purchase)) {
            $this->dispatch('refresh-navigation-menu');
        }
    }

    public function updatedFilter(): void
    {
        unset($this->rewards);
    }

    public function updatedCategoryFilter(): void
    {
        unset($this->rewards);
    }

    public function placeholder()
    {
        return view('components.skeleton-card', ['cols' => 3, 'rows' => 2]);
    }

    public function render()
    {
        return view('livewire.belohnungen-index')
            ->layout('layouts.member', ['title' => 'Belohnungen']);
    }
}
