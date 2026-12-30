<x-member-page>
    <x-ui.page-header title="Belohnungen" description="Wähle frei aus, wofür du deine Baxx einsetzt." />
    @if($this->reviewRewardConfiguration['prominent_special_offer'])
        <x-review-baxx-special-offer :offer="$this->reviewRewardConfiguration['prominent_special_offer']" />
    @endif
    @if($this->walletWarning)
        <x-alert icon="o-exclamation-triangle" class="alert-warning mb-5" dismissible>
            {{ $this->walletWarning }}
        </x-alert>
    @endif

    <div class="mx-columns-internal mx-rewards">
        <aside class="mx-stack-internal" aria-label="Dein Baxx-Konto">
            <section id="bilanz" class="mx-sheet scroll-mt-24">
                <h2>Guthaben</h2>
                <div class="mx-value flex items-center">
                    <img width="23" height="23" src="{{ asset('images/einschlag/icons/credit.svg') }}" class="inline-block mr-1" alt="">
                    {{ $this->hasAvailableWallet ? $this->availableBaxx.' Baxx verfügbar' : 'Guthaben wird geprüft' }}
                </div>
                <p class="my-3">{{ $this->earnedBaxx }} Baxx verdient
                    @if ($this->purchasedBaxx > 0)
                        · {{ $this->purchasedBaxx }} Baxx gekauft
                    @endif
                    @if ($this->hasAvailableWallet)
                        · {{ $this->spentBaxx }} Baxx ausgegeben
                    @endif
                </p>
                <button class="mx-row-link w-full text-left" type="button" wire:click="$toggle('showHistory')"
                        aria-expanded="{{ $showHistory ? 'true' : 'false' }}" aria-controls="mx-movements">
                    Kontobewegungen
                </button>
                <div id="mx-movements" @if (! $showHistory) hidden @endif>
                    @if ($showHistory)
                        <p class="text-sm my-3">Die letzten 20 Buchungen des Vereinskontos</p>
                        <ol class="divide-y divide-base-300">
                            @forelse ($this->movements as $movement)
                                <li class="flex items-center justify-between gap-3 py-3 text-sm">
                                    <div class="min-w-0 wrap-anywhere">
                                        <span class="mx-label block">{{ $movement['at']?->format('d.m.Y') }}</span>
                                        {{ $movement['label'] }}
                                    </div>
                                    <strong class="tabular-nums text-primary">{{ sprintf('%+d', $movement['amount']) }}</strong>
                                </li>
                            @empty
                                <li>Noch keine Buchungen.</li>
                            @endforelse
                        </ol>
                    @endif
                </div>
                <a class="mx-row-link" href="{{ route('todos.index') }}" wire:navigate>Baxx verdienen</a>
                @if ($this->shopIsActive)
                    <a class="mx-row-link" href="{{ route('baxx-kaufen') }}" wire:navigate>Baxx kaufen</a>
                @endif
            </section>
            <details class="mx-sheet">
                <summary class="cursor-pointer font-semibold">So funktioniert das Belohnungssystem</summary>
                <p class="mt-3">Du bestätigst jeden Kauf einzeln. Deine Freischaltungen bleiben dauerhaft aktiv.
                    Baxx verdienst du zum Beispiel mit Challenges und Romanangeboten.</p>
                <p class="mt-3">
                    @if($this->reviewRewardConfiguration['effective_rule']['is_active'])
                        Aktuell gilt für Rezensionen: <strong>{{ $this->reviewRewardConfiguration['effective_rule']['rule_label'] }}</strong>.
                    @else
                        Aktuell gibt es keine Baxx für neue Rezensionen.
                    @endif
                </p>
            </details>
        </aside>

        <div class="mx-stack-internal">
            <div class="flex flex-wrap gap-3 items-end justify-between">
                <div class="mx-tabs" role="group" aria-label="Status">
                    @foreach (['alle' => 'Alle', 'freigeschaltet' => 'Freigeschaltet', 'nicht_freigeschaltet' => 'Noch offen'] as $value => $label)
                        <button type="button" wire:click="$set('filter', '{{ $value }}')"
                                aria-pressed="{{ $filter === $value ? 'true' : 'false' }}">{{ $label }}</button>
                    @endforeach
                </div>
                <x-select
                    label="Kategorie"
                    wire:model.live="categoryFilter"
                    :options="array_merge(
                        [['id' => 'alle', 'name' => 'Alle Kategorien']],
                        array_map(fn($c) => ['id' => $c, 'name' => $c], $this->categories)
                    )"
                    option-value="id"
                    option-label="name"
                    class="w-56"
                />
            </div>
            @forelse($this->rewards as $category => $categoryRewards)
                <section aria-labelledby="reward-category-{{ \Illuminate\Support\Str::slug($category) }}">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <h2 id="reward-category-{{ \Illuminate\Support\Str::slug($category) }}" class="mx-subhead">{{ $category }}</h2>
                        <x-badge :value="trans_choice(':count Belohnung|:count Belohnungen', count($categoryRewards))" class="badge-ghost" icon="o-squares-2x2" />
                    </div>

                    @php($mapRewards = collect($categoryRewards)->where('map_order', '!==', false)->sortBy('map_order'))
                    @if($mapRewards->isNotEmpty())
                        @include('livewire.partials.maddraxiversum-rewards')
                    @endif
                    <div class="mx-benefits-list">
                        @foreach($categoryRewards as $reward)
                            @continue($reward['map_order'] !== false)
                            <x-ui.panel wire:key="reward-{{ $reward['id'] }}" class="{{ $reward['purchased'] ? 'border-l-4 border-success' : '' }}">
                                <div class="flex flex-col gap-3">
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="min-w-0">
                                            <h3 class="text-lg font-semibold text-primary">{{ $reward['title'] }}</h3>
                                            <p class="mt-1 text-sm text-base-content">{{ $reward['description'] }}</p>
                                        </div>
                                        <x-badge
                                            :value="$reward['cost_baxx'] . ' Baxx'"
                                            class="shrink-0 whitespace-nowrap {{ $reward['purchased'] ? 'badge-success' : ($reward['can_afford'] ? 'badge-primary' : 'badge-ghost') }}"
                                            icon="o-credit-card"
                                        />
                                    </div>

                                    <div class="flex flex-wrap justify-end gap-2">
                                        @if($reward['feature_url'])
                                            <x-button :label="'Zur '.$reward['category']" :link="$reward['feature_url']" wire:navigate class="btn-ghost btn-sm" />
                                        @endif
                                        @if($reward['ag_access'])
                                            <x-badge value="Zugang durch AG-Mitgliedschaft" class="badge-success" icon="o-lock-open" />
                                        @elseif($reward['purchased'])
                                            <x-badge value="Freigeschaltet" class="badge-success badge-lg" icon="o-lock-open" />
                                        @elseif($reward['wallet_unavailable'])
                                            <x-badge value="Guthaben wird geprüft" class="badge-warning badge-lg" icon="o-exclamation-triangle" />
                                        @elseif($reward['can_afford'])
                                            <x-button
                                                label="Freischalten"
                                                icon="o-lock-open"
                                                class="btn-primary btn-sm"
                                                wire:click="purchase({{ $reward['id'] }}, {{ $reward['cost_baxx'] }})"
                                                wire:loading.attr="disabled" wire:target="purchase"
                                                wire:confirm="Möchtest du '{{ $reward['title'] }}' für {{ $reward['cost_baxx'] }} Baxx freischalten? Dein verfügbares Guthaben: {{ $this->availableBaxx }} Baxx. Nach dem Kauf: {{ $this->availableBaxx - $reward['cost_baxx'] }} Baxx."
                                                spinner="purchase"
                                            />
                                        @else
                                            <x-badge
                                                :value="$reward['missing_baxx'] . ' Baxx fehlen'"
                                                class="badge-ghost badge-lg"
                                                icon="o-lock-closed"
                                            />
                                        @endif
                                    </div>
                                </div>
                            </x-ui.panel>
                        @endforeach
                    </div>
                </section>
            @empty
                <x-alert icon="o-face-frown" class="alert-warning">
                    Keine Belohnungen gefunden, die deinen Filtern entsprechen.
                </x-alert>
            @endforelse
        </div>
    </div>
</x-member-page>
