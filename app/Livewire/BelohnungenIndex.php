<?php

namespace App\Livewire;

use App\Enums\BaxxPurchaseStatus;
use App\Enums\FanfictionStatus;
use App\Enums\Role;
use App\Models\BaxxPurchase;
use App\Models\BaxxShopSetting;
use App\Models\Reward;
use App\Models\Team;
use App\Services\BildersucheAccessService;
use App\Services\FanfictionAccessService;
use App\Services\Maddraxikon\MaddraxikonAccess;
use App\Services\MaddraxiversumAccess;
use App\Services\ReviewBaxxService;
use App\Services\RewardService;
use App\Services\Timeline\TimelineAccess;
use App\Support\RewardCatalogue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class BelohnungenIndex extends Component
{
    #[Url(except: 'alle')]
    public string $filter = 'alle';

    #[Url(except: 'alle')]
    public string $categoryFilter = 'alle';

    #[Url(as: 'suche', except: '')]
    public string $search = '';

    #[Url(as: 'bereich', except: 'katalog')]
    public string $area = 'katalog';

    #[Url(as: 'konto', except: false)]
    public bool $showHistory = false;

    #[Locked]
    public ?int $reviewId = null;

    #[Locked]
    public ?int $paid = null;

    #[Locked]
    public ?string $purchaseError = null;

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
    public function offers(): Collection
    {
        $user = Auth::user();
        $rewardService = app(RewardService::class);
        $unlockedRewardSlugs = $rewardService->getUnlockedRewardSlugs($user);
        $map = new MaddraxiversumAccess($user, $unlockedRewardSlugs);
        $walletAvailableBaxx = $this->hasAvailableWallet ? $this->availableBaxx : null;

        $membersTeamId = Team::membersTeam()?->id;
        $rewards = $this->visibleRewardsQuery()
            ->with(['download:id,title,slug,is_active', 'fanfiction:id,team_id,user_id,reward_id,status', 'threeDModel:id,reward_id'])
            ->orderBy('sort_order')->orderBy('cost_baxx')->orderBy('id')->get()
            ->filter(fn (Reward $reward) => (! $reward->download || $reward->download->is_active)
                && (! $reward->fanfiction || ($reward->fanfiction->team_id === $membersTeamId && $reward->fanfiction->status === FanfictionStatus::Published)));

        return $rewards->keyBy('id')->map(function (Reward $reward) use ($unlockedRewardSlugs, $walletAvailableBaxx, $user, $map) {
            $mapOrder = array_search($reward->slug, MaddraxiversumAccess::slugs(), true);
            $honorary = ($mapOrder === 0 || $reward->slug === 'zeitleiste') && $map->honorary;
            $agAccess = in_array($reward->slug, ['bildersuche', 'zeitleiste'], true) && app(BildersucheAccessService::class)->isAgMember($user);
            $ownStory = $reward->fanfiction && app(FanfictionAccessService::class)->isOwnContribution($user, $reward->fanfiction);
            $purchased = $agAccess || $honorary || $ownStory || in_array($reward->slug, $unlockedRewardSlugs, true);
            $requiresMap = $mapOrder !== false && $mapOrder > 0 && ! $map->hasAccess;
            $canAfford = $walletAvailableBaxx !== null && $walletAvailableBaxx >= $reward->cost_baxx;
            $missingBaxx = $walletAvailableBaxx !== null && ! $canAfford
                ? $reward->cost_baxx - $walletAvailableBaxx
                : null;

            $offer = [
                'id' => $reward->id,
                'slug' => $reward->slug,
                'title' => $reward->title,
                'label' => $reward->download?->title ?? $reward->title,
                'summary' => RewardCatalogue::summary($reward),
                'image' => RewardCatalogue::image($reward->slug),
                'section' => RewardCatalogue::section($reward),
                'download' => (bool) $reward->download?->is_active,
                'description' => $reward->description,
                'category' => $reward->category,
                'cost_baxx' => $reward->cost_baxx,
                'purchased' => $purchased,
                'upcoming' => ! $reward->is_active && ! $purchased,
                'map_order' => $mapOrder,
                'honorary' => $honorary,
                'requires_map' => $requiresMap,
                'ag_access' => $agAccess,
                'own_story' => $ownStory,
                'feature_url' => $purchased && ! $requiresMap ? RewardCatalogue::destination($reward) : null,
                'redeemable' => ! $purchased && ! $requiresMap && $reward->is_active && $canAfford,
                'wallet_unavailable' => $walletAvailableBaxx === null,
                'missing_baxx' => $missingBaxx,
                'card' => null,
            ];

            return $reward->slug === MaddraxikonAccess::REWARD_SLUG
                ? $this->monthlyCard($reward, $offer, $canAfford)
                : $offer;
        });
    }

    /**
     * Die Monatskarte gilt befristet und lässt sich verlängern. Ein früherer Kauf allein
     * bedeutet deshalb nicht, dass sie noch freigeschaltet ist.
     *
     * @param  array<string, mixed>  $offer
     * @return array<string, mixed>
     */
    private function monthlyCard(Reward $reward, array $offer, bool $canAfford): array
    {
        $user = Auth::user();
        $access = app(MaddraxikonAccess::class);
        $linked = $access->activeLink($user) !== null;
        $agAccess = app(BildersucheAccessService::class)->isAgMember($user);
        $honorary = $user->mitgliederTeamRole() === Role::Ehrenmitglied;
        $author = $access->hasAuthorAccess($user);
        $free = $agAccess || $honorary || $author;
        $paidUntil = $access->paidUntil($user);
        $validUntil = $paidUntil?->isFuture() ? $paidUntil : null;
        $purchased = $linked && ($free || $validUntil !== null);

        return [
            ...$offer,
            'purchased' => $purchased,
            'ag_access' => $agAccess,
            'honorary' => $honorary,
            'feature_url' => $purchased ? RewardCatalogue::destination($reward) : null,
            'redeemable' => $linked && ! $free && $reward->is_active && $canAfford,
            'card' => [
                'needs_link' => ! $linked,
                'free' => $free,
                'valid_until' => $validUntil,
                'extended_until' => ($validUntil ?? now()->toImmutable())->addMonthNoOverflow(),
            ],
        ];
    }

    #[Computed]
    public function matches(): Collection
    {
        $query = trim($this->search);

        return $this->offers->filter(function (array $offer) use ($query) {
            if ($this->categoryFilter !== 'alle' && $offer['category'] !== $this->categoryFilter) {
                return false;
            }
            if ($query !== '' && ! RewardCatalogue::matches($offer, $query)) {
                return false;
            }

            return match ($this->filter) {
                'einloesbar' => $offer['redeemable'],
                'freigeschaltet' => $offer['purchased'],
                'nicht_freigeschaltet' => ! $offer['purchased'],
                default => true,
            };
        });
    }

    #[Computed]
    public function categories(): array
    {
        return $this->offers->pluck('category')->unique()->sort()->values()->all();
    }

    #[Computed]
    public function mapBase(): ?array
    {
        return $this->offers->firstWhere('slug', MaddraxiversumAccess::BASE);
    }

    #[Computed]
    public function catalogue(): Collection
    {
        // Bei einer gezielten Suche direkt zur einzelnen Freischaltung führen.
        $search = mb_strtolower(trim($this->search));
        $cards = $this->matches->whereNull('section')->values();
        foreach (['maddraxiversum', 'statistiken'] as $section) {
            $entries = $this->matches->where('section', $section);
            if ($entries->isEmpty()) {
                continue;
            }

            $map = $section === 'maddraxiversum';
            $base = $map ? $this->mapBase : null;
            $isGroupSearch = $search === $section || ($map && $search === 'weltkarte');
            if ($search !== '' && ! $isGroupSearch && ! ($map && $entries->contains('slug', MaddraxiversumAccess::BASE))) {
                $cards = $cards->concat($entries);

                continue;
            }

            $cards->push([
                'group' => $section,
                'slug' => $section,
                'label' => $map ? 'Karte der Erde' : 'Statistiken',
                'summary' => $map
                    ? 'Erkunde die Weltkarte und ergänze Länder, Reiserouten und Ortssuche.'
                    : 'Vergleiche Bewertungen, Figuren und die Werke der Autorinnen und Autoren.',
                'image' => $map ? 'einschlag/mapdrax' : 'einschlag/papier',
                'owned' => $entries->where('purchased', true)->count(),
                'price' => $map ? ($base['cost_baxx'] ?? null) : $entries->min('cost_baxx'),
            ]);
        }

        return $cards->sortBy(RewardCatalogue::priority(...))->values();
    }

    public function resetFilters(): void
    {
        $this->reset('filter', 'categoryFilter', 'search');
    }

    public function reviewPurchase(int $rewardId, int $displayedCost): void
    {
        $offer = $this->offers->get($rewardId);
        $this->reviewId = $rewardId;
        $this->paid = null;
        $this->purchaseError = match (true) {
            ! $offer => 'Diese Belohnung ist derzeit nicht verfügbar.',
            $offer['cost_baxx'] !== $displayedCost => 'Der Preis hat sich geändert. Prüfe bitte den neuen Preis und dein Restguthaben.',
            default => null,
        };
        $this->dispatch('review-reward');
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
        if (! app(MaddraxikonAccess::class)->isOffered(Auth::user())) {
            $query->where('slug', '!=', MaddraxikonAccess::REWARD_SLUG);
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
        $reward = Reward::find($rewardId);
        $inDialog = $this->reviewId === $rewardId && $this->paid === null;
        $service = app(RewardService::class);

        try {
            if (! $reward) {
                throw ValidationException::withMessages(['reward' => 'Diese Belohnung ist derzeit nicht verfügbar.']);
            }
            if ($confirmedCost === null) {
                throw ValidationException::withMessages(['reward' => 'Bitte bestätige zuerst den angezeigten Preis.']);
            }
            $purchase = $service->purchaseReward(Auth::user(), $reward, $confirmedCost);
            if ($inDialog) {
                $this->paid = $purchase->cost_baxx;
                $this->purchaseError = null;
                $this->dispatch('reward-unlocked');
            } else {
                $this->dispatch('toast', type: 'success', title: e($reward->title).' freigeschaltet!', description: "{$purchase->cost_baxx} Baxx wurden abgezogen.");
            }
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first();
            if ($inDialog) {
                $this->purchaseError = $message;
            } else {
                $this->dispatch('toast', type: 'error', title: 'Fehler', description: $message);
            }
        }

        // Invalidate computed caches (earnedBaxx bleibt – ein Kauf ändert nicht die verdienten Baxx)
        unset($this->walletState, $this->availableBaxx, $this->spentBaxx, $this->walletWarning, $this->hasAvailableWallet, $this->offers, $this->matches, $this->mapBase, $this->catalogue, $this->movements);
        $this->dispatch('baxx-updated', balance: $this->walletState['availableBaxx']);
        if (isset($purchase)) {
            $this->dispatch('refresh-navigation-menu');
        }
    }

    public function placeholder()
    {
        return view('components.skeleton-card', ['cols' => 3, 'rows' => 2]);
    }

    public function render()
    {
        $area = in_array($this->area, ['maddraxiversum', 'statistiken'], true) ? $this->area : 'katalog';
        $filters = array_filter([
            'filter' => $this->filter !== 'alle' ? $this->filter : null,
            'categoryFilter' => $this->categoryFilter !== 'alle' ? $this->categoryFilter : null,
            'suche' => trim($this->search),
        ], fn ($value) => $value !== null && $value !== '');
        $parameters = $area === 'katalog' ? $filters : ['bereich' => $area] + $filters;
        $section = $this->showHistory ? 'konto' : $area;
        $heading = match ($section) {
            'konto' => 'Mein Baxx-Konto',
            'maddraxiversum' => 'Karte der Erde',
            'statistiken' => 'Statistiken',
            default => 'Belohnungen',
        };

        return view('livewire.belohnungen-index', compact('section', 'heading', 'filters', 'parameters'))
            ->layout('layouts.member', ['title' => $section === 'katalog' ? 'Belohnungen einlösen' : $heading]);
    }
}
