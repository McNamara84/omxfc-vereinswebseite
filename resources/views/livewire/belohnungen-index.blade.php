<div class="py-12">
    <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
        <x-ui.page-header
            eyebrow="Mitgliederbereich"
            title="Belohnungen"
            description="Schalte mit deinen verdienten Baxx neue Features frei und behalte Guthaben, Sonderaktionen und bereits gekaufte Freischaltungen im Blick."
        >
            <x-slot:actions>
                <div class="flex flex-wrap gap-2">
                    <x-badge :value="$this->earnedBaxx . ' Baxx verdient'" class="badge-primary" icon="o-arrow-trending-up" />
                    @if ($this->walletWarning)
                        <x-badge value="Guthaben wird geprüft" class="badge-warning" icon="o-exclamation-triangle" />
                    @else
                        <x-badge :value="$this->spentBaxx . ' Baxx ausgegeben'" class="badge-ghost" icon="o-arrow-trending-down" />
                        <x-badge :value="$this->availableBaxx . ' Baxx verfügbar'" class="badge-success" icon="o-banknotes" />
                    @endif
                </div>
            </x-slot:actions>
        </x-ui.page-header>

        @if($this->reviewRewardConfiguration['prominent_special_offer'])
            <x-review-baxx-special-offer :offer="$this->reviewRewardConfiguration['prominent_special_offer']" />
        @endif

        @if($this->walletWarning)
            <x-alert icon="o-exclamation-triangle" class="alert-warning" dismissible>
                {{ $this->walletWarning }}
            </x-alert>
        @endif

        <x-ui.panel title="So funktioniert das Belohnungssystem" description="Wähle aus, welche Features du mit deinen Baxx freischalten möchtest, und filtere die Übersicht nach Status oder Kategorie.">
            <x-alert icon="o-information-circle" class="mb-6 alert-info" dismissible>
                <p>
                    <strong>So funktioniert das Belohnungssystem:</strong>
                    Mit deinen verdienten Baxx kannst du hier Features freischalten. Wähle aus, welche Features du
                    nutzen möchtest, und kaufe sie mit deinen Baxx. Einmal freigeschaltete Features bleiben dauerhaft aktiv.
                    Baxx verdienst du z.&nbsp;B. durch das Erledigen von Aufgaben, Rezensionen oder Romantausch-Angebote.
                    @if($this->reviewRewardConfiguration['effective_rule']['is_active'])
                        Aktuell gilt für Rezensionen: <strong>{{ $this->reviewRewardConfiguration['effective_rule']['rule_label'] }}</strong>.
                    @else
                        Aktuell gibt es keine Baxx für neue Rezensionen.
                    @endif
                </p>
            </x-alert>

            <div class="flex flex-wrap gap-4">
                <x-select
                    label="Status"
                    wire:model.live="filter"
                    :options="[
                        ['id' => 'alle', 'name' => 'Alle'],
                        ['id' => 'freigeschaltet', 'name' => 'Freigeschaltet'],
                        ['id' => 'nicht_freigeschaltet', 'name' => 'Nicht freigeschaltet'],
                    ]"
                    option-value="id"
                    option-label="name"
                    class="w-48"
                />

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
        </x-ui.panel>

        {{-- Rewards nach Kategorie gruppiert --}}
        @forelse($this->rewards as $category => $categoryRewards)
            <section aria-labelledby="reward-category-{{ \Illuminate\Support\Str::slug($category) }}">
                <div class="mb-4 mt-8 flex items-center justify-between gap-3">
                    <h2 id="reward-category-{{ \Illuminate\Support\Str::slug($category) }}" class="font-display text-2xl font-semibold tracking-tight text-primary">{{ $category }}</h2>
                    <x-badge :value="count($categoryRewards) . ' Features'" class="badge-ghost" icon="o-squares-2x2" />
                </div>

                @php($mapRewards = collect($categoryRewards)->where('map_order', '!==', false)->sortBy('map_order'))
                @if($mapRewards->isNotEmpty())
                    @include('livewire.partials.maddraxiversum-rewards')
                @endif
                <div class="mb-6 grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach($categoryRewards as $reward)
                        @continue($reward['map_order'] !== false)
                        <x-ui.panel class="{{ $reward['purchased'] ? 'border-l-4 border-success' : '' }}">
                            <div class="flex flex-col gap-3">
                                <div class="flex items-start justify-between gap-4">
                                    <div class="min-w-0">
                                        <h3 class="text-lg font-semibold text-primary">{{ $reward['title'] }}</h3>
                                        <p class="mt-1 text-sm text-base-content">{{ $reward['description'] }}</p>
                                    </div>
                                    <x-badge
                                        :value="$reward['cost_baxx'] . ' Baxx'"
                                        class="shrink-0 whitespace-nowrap {{ $reward['purchased'] ? 'badge-success' : ($reward['can_afford'] ? 'badge-primary' : 'badge-ghost') }}"
                                        icon="o-currency-dollar"
                                    />
                                </div>

                                <div class="flex flex-wrap justify-end gap-2">
                                    @if($reward['feature_url'])
                                        <x-button label="Zur Bildersuche" :link="$reward['feature_url']" wire:navigate class="btn-ghost btn-sm" />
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
                                            wire:click="purchase({{ $reward['id'] }})"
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
