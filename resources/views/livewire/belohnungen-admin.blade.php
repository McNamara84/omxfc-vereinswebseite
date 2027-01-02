<div>
    <x-member-page class="space-y-6">
        <x-ui.page-header
            eyebrow="Adminbereich"
            title="Belohnungen - Admin"
            description="Verwalte Belohnungen, Vergaberegeln, Baxx-Pakete, Downloads und Freischaltungen in einer zentralen Administrationsansicht."
        >
            <x-slot:actions>
                <x-button label="Maddraxikon-Baxx" link="{{ route('rewards.admin.maddraxikon') }}" wire:navigate icon="o-book-open" class="btn-primary" />
            </x-slot:actions>
        </x-ui.page-header>

        {{-- Tabs --}}
        @php($tabBadges = $this->tabBadges())

        <x-tabs wire:model.live="activeTab" active-class="font-semibold text-primary" label-class="min-h-12" content-class="px-0 sm:px-3">
            <x-tab name="rewards" label="Belohnungen" icon="o-gift" :badge="$tabBadges['rewards']" badge-class="badge-primary">
                @if ($activeTab === 'rewards')

                <x-ui.panel class="mb-6 border border-primary/15 bg-base-100">
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div class="space-y-2">
                            <p class="text-xs font-semibold uppercase tracking-[0.24em] text-primary/70">Schnellzugriff</p>
                            <div>
                                <h3 class="text-lg font-bold text-primary">Mitgliederkarte</h3>
                                <p class="text-sm text-base-content/70">
                                    Aktuell kostet die Freischaltung
                                    <span class="font-semibold text-base-content">{{ $this->mitgliederkarteReward->cost_baxx }} Baxx</span>.
                                    Der Reward wird bei Bedarf automatisch wiederhergestellt.
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            @if($this->mitgliederkarteReward->is_active)
                                <x-badge value="Aktiv" class="badge-success" icon="o-check" />
                            @else
                                <x-badge value="Inaktiv" class="badge-ghost" icon="o-x-mark" />
                            @endif

                            <x-badge :value="$this->mitgliederkarteReward->category" class="badge-outline" icon="o-map" />
                            <x-button label="Mitgliederkarte bearbeiten" icon="o-map" class="btn-primary" wire:click="openEditMitgliederkarteReward" />
                        </div>
                    </div>
                </x-ui.panel>

                <x-ui.panel title="Karte der Erde · Länder, Reiserouten und Suche" class="mb-6">
                    <p class="mb-3 text-sm">Preisänderungen gelten für neue Käufe auf der Karte und unter Belohnungen.
                        Inaktive Angebote zeigen „{{ \App\Services\MaddraxiversumAccess::COMING_SOON }}“. Bestehende Freischaltungen bleiben erhalten.</p>
                    @php($mapOffers = $this->rewards->whereIn('slug', \App\Services\MaddraxiversumAccess::extensionSlugs())->where('disabled_by_rollback', false))
                    <div class="flex flex-wrap gap-2">
                        @foreach($mapOffers as $offer)
                            <button type="button" class="btn btn-outline btn-sm h-auto min-h-10"
                                wire:click="openEditReward({{ $offer->id }})">
                                {{ $offer->title }} · {{ $offer->cost_baxx }} Baxx{{ $offer->is_active ? '' : ' (inaktiv)' }}
                            </button>
                        @endforeach
                    </div>
                    @if($mapOffers->contains('is_active', false))
                        <fieldset class="mt-4 border-t border-base-300 pt-2">
                            <legend class="font-semibold">Angebote gemeinsam freigeben</legend>
                            <div class="flex flex-wrap gap-x-5 gap-y-2">
                                @foreach($mapOffers->where('is_active', false) as $offer)
                                    <label class="inline-flex items-center gap-2" wire:key="map-release-{{ $offer->id }}">
                                        <input type="checkbox" class="checkbox checkbox-sm" wire:model="mapRelease" value="{{ $offer->slug }}">
                                        {{ $offer->title }}
                                    </label>
                                @endforeach
                            </div>
                            @error('mapRelease') <p role="alert" class="text-error">{{ $message }}</p> @enderror
                            <button type="button" class="btn btn-primary btn-sm mt-3"
                                    wire:click="publishMapRewards" wire:loading.attr="disabled"
                                    wire:confirm="Die ausgewählten Angebote jetzt zum Kauf freigeben?">
                                Auswahl freigeben
                            </button>
                        </fieldset>
                    @endif
                </x-ui.panel>

                <div id="belohnungen-liste" class="flex justify-end mb-4">
                    <x-button label="Neue Belohnung" icon="o-plus" class="btn-primary" wire:click="openCreateReward" />
                </div>

                <x-table :headers="[
                    ['key' => 'sort_order', 'label' => '#'],
                    ['key' => 'title', 'label' => 'Titel'],
                    ['key' => 'category', 'label' => 'Kategorie'],
                    ['key' => 'cost_baxx', 'label' => 'Preis (Baxx)'],
                    ['key' => 'purchase_count', 'label' => 'Käufe'],
                    ['key' => 'linked_content', 'label' => 'Verknüpft mit'],
                    ['key' => 'is_active', 'label' => 'Status'],
                    ['key' => 'actions', 'label' => 'Aktionen'],
                ]" :rows="$this->rewardRows" striped>

                    @scope('cell_linked_content', $reward)
                        @if($reward->threeDModel)
                            <x-badge value="3D: {{ Str::limit($reward->threeDModel->name, 20) }}" class="badge-info badge-sm" icon="o-cube" />
                        @elseif($reward->fanfiction)
                            <x-badge value="FF: {{ Str::limit($reward->fanfiction->title, 20) }}" class="badge-accent badge-sm" icon="o-book-open" />
                        @elseif($reward->download)
                            <x-badge value="DL: {{ Str::limit($reward->download->title, 20) }}" class="badge-warning badge-sm" icon="o-arrow-down-tray" />
                        @else
                            <span class="text-base-content/75 text-xs">—</span>
                        @endif
                    @endscope

                    @scope('cell_is_active', $reward)
                        @if($reward->is_active)
                            <x-badge value="Aktiv" class="badge-success" icon="o-check" />
                        @else
                            <x-badge value="Inaktiv" class="badge-ghost" icon="o-x-mark" />
                        @endif
                    @endscope

                    @scope('cell_actions', $reward)
                        <div class="flex gap-2">
                            <x-ui.icon-action icon="o-pencil" class="btn-ghost btn-xs" wire:click="openEditReward({{ $reward->id }})" tooltip="Bearbeiten" tooltip-align="end" />
                            <x-ui.icon-action
                                icon="{{ $reward->is_active ? 'o-eye-slash' : 'o-eye' }}"
                                class="btn-ghost btn-xs"
                                wire:click="toggleRewardActive({{ $reward->id }})"
                                tooltip="{{ $reward->is_active ? 'Deaktivieren' : 'Aktivieren' }}"
                                tooltip-align="end"
                            />
                        </div>
                    @endscope
                </x-table>

                <div class="pt-4">{{ $this->rewardRows->links(data: ['scrollTo' => '#belohnungen-liste']) }}</div>
                @else
                    <p role="status">Wird geladen …</p>
                @endif
            </x-tab>

            <x-tab name="rules" label="Vergaberegeln" icon="o-cog-6-tooth" :badge="$tabBadges['rules']" badge-class="badge-secondary">
                @if ($activeTab === 'rules')

                <x-alert icon="o-information-circle" class="mb-4 alert-info">
                    Hier kannst du festlegen, wie viele Baxx Mitglieder für bestimmte Aktionen erhalten.
                </x-alert>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <x-stat
                        title="Basisregel Rezensionen"
                        :value="$this->reviewRewardConfiguration['base_rule']['rule_label']"
                        icon="o-book-open"
                        class="shadow"
                    />
                    <x-stat
                        title="Aktuell wirksam"
                        :value="$this->reviewRewardConfiguration['effective_rule']['rule_label']"
                        icon="o-bolt"
                        class="shadow"
                    />
                    <x-stat
                        title="Sonderaktion"
                        :value="$this->reviewRewardConfiguration['prominent_special_offer'] ? 'Prominent sichtbar' : 'Keine prominente Aktion'"
                        icon="o-megaphone"
                        class="shadow"
                    />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                    <x-stat
                        title="Basisregel Maddraxiversum"
                        :value="$this->maddraxiversumRewardConfiguration['base_rule']['rule_label']"
                        icon="o-globe-alt"
                        class="shadow"
                    />
                    <x-stat
                        title="Aktuell wirksam"
                        :value="$this->maddraxiversumRewardConfiguration['effective_rule']['rule_label']"
                        icon="o-rocket-launch"
                        class="shadow"
                    />
                    <x-stat
                        title="Sonderaktion"
                        :value="$this->maddraxiversumRewardConfiguration['prominent_special_offer'] ? 'Prominent sichtbar' : 'Keine prominente Aktion'"
                        icon="o-megaphone"
                        class="shadow"
                    />
                </div>

                <x-table :headers="[
                    ['key' => 'action_key', 'label' => 'Aktion'],
                    ['key' => 'label', 'label' => 'Bezeichnung'],
                    ['key' => 'description', 'label' => 'Beschreibung'],
                    ['key' => 'rule_pattern', 'label' => 'Regel'],
                    ['key' => 'is_active', 'label' => 'Status'],
                    ['key' => 'actions', 'label' => 'Aktionen'],
                ]" :rows="$this->earningRules" striped>

                    @scope('cell_rule_pattern', $rule)
                        @if($rule->every_count === 1)
                            {{ $rule->points }} Baxx pro Auslöser
                        @else
                            {{ $rule->points }} Baxx pro {{ $rule->every_count }} Auslöser
                        @endif
                    @endscope

                    @scope('cell_is_active', $rule)
                        @if($rule->is_active)
                            <x-badge value="Aktiv" class="badge-success" icon="o-check" />
                        @else
                            <x-badge value="Inaktiv" class="badge-ghost" icon="o-x-mark" />
                        @endif
                    @endscope

                    @scope('cell_actions', $rule)
                        <div class="flex gap-2">
                            <x-ui.icon-action icon="o-pencil" class="btn-ghost btn-xs" wire:click="openEditRule({{ $rule->id }})" tooltip="Bearbeiten" tooltip-align="end" />
                            <x-ui.icon-action
                                icon="{{ $rule->is_active ? 'o-eye-slash' : 'o-eye' }}"
                                class="btn-ghost btn-xs"
                                wire:click="toggleRuleActive({{ $rule->id }})"
                                tooltip="{{ $rule->is_active ? 'Deaktivieren' : 'Aktivieren' }}"
                                tooltip-align="end"
                            />
                        </div>
                    @endscope
                </x-table>

                <div class="flex items-center justify-between mt-8 mb-4 gap-4">
                    <div>
                        <h3 class="text-lg font-bold text-primary">Maddraxiversum-Sonderaktionen</h3>
                        <p class="text-sm text-base-content">Zeitlich begrenzte Mission-Boni überschreiben die Basisregel für abgeschlossene Missionen automatisch bis zum Endzeitpunkt.</p>
                    </div>
                    <x-button label="Neue Maddraxiversum-Sonderaktion" icon="o-plus" class="btn-primary" wire:click="openCreateMaddraxiversumSpecialOffer" />
                </div>

                <x-table :headers="[
                    ['key' => 'rule_pattern', 'label' => 'Aktionsregel'],
                    ['key' => 'ends_at', 'label' => 'Endet'],
                    ['key' => 'status', 'label' => 'Status'],
                    ['key' => 'actions', 'label' => 'Aktionen'],
                ]" :rows="$this->maddraxiversumSpecialOffers" striped>

                    @scope('cell_rule_pattern', $offer)
                        @if($offer->every_count === 1)
                            {{ $offer->points }} Baxx pro Mission
                        @else
                            {{ $offer->points }} Baxx pro {{ $offer->every_count }} Missionen
                        @endif
                    @endscope

                    @scope('cell_ends_at', $offer)
                        {{ $offer->ends_at->format('d.m.Y H:i') }}
                    @endscope

                    @scope('cell_status', $offer)
                        @if($offer->is_active && $offer->ends_at->isFuture())
                            <x-badge value="Aktiv" class="badge-success" icon="o-bolt" />
                        @elseif($offer->ends_at->isPast())
                            <x-badge value="Abgelaufen" class="badge-warning" icon="o-clock" />
                        @else
                            <x-badge value="Inaktiv" class="badge-ghost" icon="o-pause" />
                        @endif
                    @endscope

                    @scope('cell_actions', $offer)
                        @php($toggleAction = $this->specialOfferToggleAction($offer->is_active, $offer->ends_at))
                        <div class="flex gap-2">
                            <x-ui.icon-action icon="o-pencil" class="btn-ghost btn-xs" wire:click="openEditMaddraxiversumSpecialOffer({{ $offer->id }})" tooltip="Bearbeiten" tooltip-align="end" />
                            <x-ui.icon-action
                                icon="{{ $toggleAction['icon'] }}"
                                class="btn-ghost btn-xs"
                                wire:click="toggleMaddraxiversumSpecialOfferActive({{ $offer->id }})"
                                tooltip="{{ $toggleAction['tooltip'] }}"
                                tooltip-align="end"
                                :disabled="$toggleAction['disabled']"
                            />
                        </div>
                    @endscope
                </x-table>

                <div class="flex items-center justify-between mt-8 mb-4 gap-4">
                    <div>
                        <h3 class="text-lg font-bold text-primary">Romantausch-Sonderaktionen</h3>
                        <p class="text-sm text-base-content">Sonderaktionen überschreiben die jeweilige Basisregel nur für Angebot, Gesuch oder abgeschlossenen Tausch.</p>
                    </div>
                    <x-button label="Neue Romantausch-Sonderaktion" icon="o-plus" class="btn-primary" wire:click="openCreateRomantauschSpecialOffer" />
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 mb-6">
                    @foreach($this->romantauschRewardConfiguration as $configuration)
                        <x-ui.panel class="space-y-3">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <h4 class="font-semibold text-base-content">{{ $configuration['action_label'] }}</h4>
                                    <p class="text-sm text-base-content/70">Basisregel: {{ $configuration['base_rule']['rule_label'] }}</p>
                                </div>

                                @if($configuration['effective_rule']['is_special_offer'])
                                    <x-badge value="Sonderaktion aktiv" class="badge-warning" icon="o-bolt" />
                                @elseif($configuration['effective_rule']['is_active'])
                                    <x-badge value="Basisregel aktiv" class="badge-success" icon="o-check" />
                                @else
                                    <x-badge value="Inaktiv" class="badge-ghost" icon="o-x-mark" />
                                @endif
                            </div>

                            <div class="space-y-1 text-sm">
                                <p><span class="font-medium">Wirksam:</span> {{ $configuration['effective_rule']['rule_label'] }}</p>
                                @if($configuration['effective_rule']['is_special_offer'] && $configuration['effective_rule']['ends_at_formatted'])
                                    <p class="text-base-content/70">Läuft bis {{ $configuration['effective_rule']['ends_at_formatted'] }}</p>
                                @endif
                            </div>
                        </x-ui.panel>
                    @endforeach
                </div>

                <x-table :headers="[
                    ['key' => 'action_label', 'label' => 'Aktion'],
                    ['key' => 'rule_pattern', 'label' => 'Aktionsregel'],
                    ['key' => 'ends_at', 'label' => 'Endet'],
                    ['key' => 'status', 'label' => 'Status'],
                    ['key' => 'actions', 'label' => 'Aktionen'],
                ]" :rows="$this->romantauschSpecialOffers" striped>

                    @scope('cell_action_label', $offer)
                        {{ \App\Models\RomantauschBaxxSpecialOffer::actionLabel($offer->action_key) }}
                    @endscope

                    @scope('cell_rule_pattern', $offer)
                        @if($offer->every_count === 1)
                            {{ $offer->points }} Baxx pro Auslöser
                        @else
                            {{ $offer->points }} Baxx pro {{ $offer->every_count }} Auslöser
                        @endif
                    @endscope

                    @scope('cell_ends_at', $offer)
                        {{ $offer->ends_at->format('d.m.Y H:i') }}
                    @endscope

                    @scope('cell_status', $offer)
                        @if($offer->is_active && $offer->ends_at->isFuture())
                            <x-badge value="Aktiv" class="badge-success" icon="o-bolt" />
                        @elseif($offer->ends_at->isPast())
                            <x-badge value="Abgelaufen" class="badge-warning" icon="o-clock" />
                        @else
                            <x-badge value="Inaktiv" class="badge-ghost" icon="o-pause" />
                        @endif
                    @endscope

                    @scope('cell_actions', $offer)
                        @php($toggleAction = $this->specialOfferToggleAction($offer->is_active, $offer->ends_at))
                        <div class="flex gap-2">
                            <x-ui.icon-action icon="o-pencil" class="btn-ghost btn-xs" wire:click="openEditRomantauschSpecialOffer({{ $offer->id }})" tooltip="Bearbeiten" tooltip-align="end" />
                            <x-ui.icon-action
                                icon="{{ $toggleAction['icon'] }}"
                                class="btn-ghost btn-xs"
                                wire:click="toggleRomantauschSpecialOfferActive({{ $offer->id }})"
                                tooltip="{{ $toggleAction['tooltip'] }}"
                                tooltip-align="end"
                                :disabled="$toggleAction['disabled']"
                            />
                        </div>
                    @endscope
                </x-table>

                <div class="flex items-center justify-between mt-8 mb-4 gap-4">
                    <div>
                        <h3 class="text-lg font-bold text-primary">Rezensions-Sonderaktionen</h3>
                        <p class="text-sm text-base-content">Zeitlich begrenzte Aktionen überschreiben die Basisregel automatisch bis zum Endzeitpunkt.</p>
                    </div>
                    <x-button label="Neue Sonderaktion" icon="o-plus" class="btn-primary" wire:click="openCreateReviewSpecialOffer" />
                </div>

                <x-table :headers="[
                    ['key' => 'rule_pattern', 'label' => 'Aktionsregel'],
                    ['key' => 'ends_at', 'label' => 'Endet'],
                    ['key' => 'status', 'label' => 'Status'],
                    ['key' => 'actions', 'label' => 'Aktionen'],
                ]" :rows="$this->reviewSpecialOffers" striped>

                    @scope('cell_rule_pattern', $offer)
                        @if($offer->every_count === 1)
                            {{ $offer->points }} Baxx pro Rezension
                        @else
                            {{ $offer->points }} Baxx pro {{ $offer->every_count }} Rezensionen
                        @endif
                    @endscope

                    @scope('cell_ends_at', $offer)
                        {{ $offer->ends_at->format('d.m.Y H:i') }}
                    @endscope

                    @scope('cell_status', $offer)
                        @if($offer->is_active && $offer->ends_at->isFuture())
                            <x-badge value="Aktiv" class="badge-success" icon="o-bolt" />
                        @elseif($offer->ends_at->isPast())
                            <x-badge value="Abgelaufen" class="badge-warning" icon="o-clock" />
                        @else
                            <x-badge value="Inaktiv" class="badge-ghost" icon="o-pause" />
                        @endif
                    @endscope

                    @scope('cell_actions', $offer)
                        @php($toggleAction = $this->specialOfferToggleAction($offer->is_active, $offer->ends_at))
                        <div class="flex gap-2">
                            <x-ui.icon-action icon="o-pencil" class="btn-ghost btn-xs" wire:click="openEditReviewSpecialOffer({{ $offer->id }})" tooltip="Bearbeiten" tooltip-align="end" />
                            <x-ui.icon-action
                                icon="{{ $toggleAction['icon'] }}"
                                class="btn-ghost btn-xs"
                                wire:click="toggleReviewSpecialOfferActive({{ $offer->id }})"
                                tooltip="{{ $toggleAction['tooltip'] }}"
                                tooltip-align="end"
                                :disabled="$toggleAction['disabled']"
                            />
                        </div>
                    @endscope
                </x-table>
                @else
                    <p role="status">Wird geladen …</p>
                @endif
            </x-tab>

            <x-tab name="packages" label="Baxx-Pakete" icon="o-banknotes" :badge="$tabBadges['packages']" badge-class="badge-accent">
                @if ($activeTab === 'packages')
                <livewire:baxx-pakete-admin />
                @else
                    <p role="status">Wird geladen …</p>
                @endif
            </x-tab>

            <x-tab name="purchases" label="Freischaltungen" icon="o-shopping-cart" :badge="$tabBadges['purchases']" badge-class="badge-info">
                @if ($activeTab === 'purchases')

                {{-- Filter --}}
                <div id="freischaltungen-liste" class="flex flex-wrap gap-4 mb-4">
                    <x-input
                        wire:model.live.debounce.300ms="purchaseSearch"
                        placeholder="Mitglied suchen..."
                        icon="o-magnifying-glass"
                        class="w-64"
                    />
                    <x-select
                        wire:model.live="purchaseRewardFilter"
                        :options="array_merge(
                            [['id' => 'alle', 'name' => 'Alle Belohnungen']],
                            $this->rewards->map(fn($r) => ['id' => (string) $r->id, 'name' => $r->title])->toArray()
                        )"
                        option-value="id"
                        option-label="name"
                        class="w-64"
                    />
                </div>

                <x-table :headers="[
                    ['key' => 'user_name', 'label' => 'Mitglied', 'sortable' => false],
                    ['key' => 'reward_title', 'label' => 'Belohnung', 'sortable' => false],
                    ['key' => 'cost_baxx', 'label' => 'Kosten (Baxx)'],
                    ['key' => 'purchased_at', 'label' => 'Kaufdatum'],
                    ['key' => 'status', 'label' => 'Status', 'sortBy' => 'refunded_at'],
                    ['key' => 'actions', 'label' => 'Aktionen', 'sortable' => false],
                ]" :rows="$this->purchases" :sort-by="$purchaseSortBy" sort-by-property="purchaseSortBy" striped>

                    @scope('cell_user_name', $purchase)
                        {{ $purchase->user?->name ?? 'Gelöscht' }}
                    @endscope

                    @scope('cell_reward_title', $purchase)
                        {{ $purchase->reward?->title ?? 'Gelöscht' }}
                    @endscope

                    @scope('cell_purchased_at', $purchase)
                        {{ $purchase->purchased_at->format('d.m.Y H:i') }}
                    @endscope

                    @scope('cell_status', $purchase)
                        @if($purchase->isRefunded())
                            <x-badge value="Erstattet" class="badge-warning" icon="o-arrow-uturn-left" />
                            <span class="text-xs text-base-content/75 block mt-1">
                                {{ $purchase->refunded_at->format('d.m.Y') }} von {{ $purchase->refundedByUser?->name ?? 'System' }}
                            </span>
                        @else
                            <x-badge value="Aktiv" class="badge-success" icon="o-check" />
                        @endif
                    @endscope

                    @scope('cell_actions', $purchase)
                        @unless($purchase->isRefunded())
                            <x-button
                                icon="o-arrow-uturn-left"
                                label="Erstatten"
                                class="btn-ghost btn-xs text-error"
                                wire:click="refundPurchase({{ $purchase->id }})"
                                wire:confirm="Freischaltung rückgängig machen? {{ $purchase->user?->name }} erhält {{ $purchase->cost_baxx }} Baxx zurück."
                            />
                        @endunless
                    @endscope
                </x-table>

                <div class="pt-4">{{ $this->purchases->links(data: ['scrollTo' => '#freischaltungen-liste']) }}</div>
                @else
                    <p role="status">Wird geladen …</p>
                @endif
            </x-tab>

            <x-tab name="statistics" label="Statistiken" icon="o-chart-bar" :badge="$tabBadges['statistics']" badge-class="badge-accent">
                @if ($activeTab === 'statistics')

                {{-- Gesamtstatistiken --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
                    <x-stat
                        title="Gesamt ausgegebene Baxx"
                        :value="$this->statistics['total_spent_baxx']"
                        icon="o-currency-dollar"
                        class="shadow"
                    />
                    <x-stat
                        title="Aktive Belohnungen"
                        :value="$this->statistics['rewards_stats']->count()"
                        icon="o-gift"
                        class="shadow"
                    />
                    <x-stat
                        title="Nie freigeschaltet"
                        :value="$this->statistics['never_purchased_rewards']->count()"
                        icon="o-exclamation-triangle"
                        class="shadow"
                        color="text-warning"
                    />
                </div>

                {{-- Pro-Feature Statistiken --}}
                <h3 class="text-lg font-bold text-primary mb-4">Belohnungen nach Popularität</h3>
                <x-table :headers="[
                    ['key' => 'title', 'label' => 'Belohnung'],
                    ['key' => 'category', 'label' => 'Kategorie'],
                    ['key' => 'cost_baxx', 'label' => 'Preis'],
                    ['key' => 'purchase_count', 'label' => 'Käufe'],
                    ['key' => 'total_baxx_earned', 'label' => 'Einnahmen (Baxx)'],
                ]" :rows="$this->statistics['rewards_stats']" striped>

                    @scope('cell_purchase_count', $reward)
                        @if($reward->purchase_count > 0)
                            <x-badge :value="$reward->purchase_count" class="badge-success" icon="o-shopping-cart" />
                        @else
                            <x-badge value="0" class="badge-ghost" icon="o-shopping-cart" />
                        @endif
                    @endscope

                    @scope('cell_total_baxx_earned', $reward)
                        {{ $reward->total_baxx_earned ?? 0 }}
                    @endscope
                </x-table>

                @if($this->statistics['never_purchased_rewards']->isNotEmpty())
                    <h3 class="text-lg font-bold text-warning mt-8 mb-4">Noch nie freigeschaltete Belohnungen</h3>
                    <div class="space-y-2">
                        @foreach($this->statistics['never_purchased_rewards'] as $reward)
                            <x-ui.panel class="opacity-75">
                                <div class="flex items-center justify-between">
                                    <span>{{ $reward->title }}</span>
                                    <x-badge :value="$reward->cost_baxx . ' Baxx'" class="badge-ghost" icon="o-currency-dollar" />
                                </div>
                            </x-ui.panel>
                        @endforeach
                    </div>
                @endif
                @else
                    <p role="status">Wird geladen …</p>
                @endif
            </x-tab>

            <x-tab name="downloads" label="Downloads" icon="o-arrow-down-tray" :badge="$tabBadges['downloads']" badge-class="badge-warning">
                @if ($activeTab === 'downloads')

                <div class="flex justify-end mb-4">
                    <x-button label="Neuer Download" icon="o-plus" class="btn-primary" wire:click="openCreateDownload" />
                </div>

                <x-table :headers="[
                    ['key' => 'sort_order', 'label' => '#'],
                    ['key' => 'title', 'label' => 'Titel'],
                    ['key' => 'category', 'label' => 'Kategorie'],
                    ['key' => 'original_filename', 'label' => 'Datei', 'sortable' => false],
                    ['key' => 'formatted_file_size', 'label' => 'Größe', 'sortable' => false],
                    ['key' => 'is_active', 'label' => 'Status'],
                    ['key' => 'linked_reward', 'label' => 'Verknüpfte Belohnung', 'sortable' => false],
                    ['key' => 'actions', 'label' => 'Aktionen', 'sortable' => false],
                ]" :rows="$this->downloads" :sort-by="$downloadSortBy" sort-by-property="downloadSortBy" striped>

                    @scope('cell_is_active', $download)
                        @if($download->is_active)
                            <x-badge value="Aktiv" class="badge-success" icon="o-check" />
                        @else
                            <x-badge value="Inaktiv" class="badge-ghost" icon="o-x-mark" />
                        @endif
                    @endscope

                    @scope('cell_linked_reward', $download)
                        @if($download->reward)
                            <x-badge :value="$download->reward->title" class="badge-info badge-sm" icon="o-gift" />
                        @else
                            <span class="text-base-content/75 text-sm">Keine</span>
                        @endif
                    @endscope

                    @scope('cell_actions', $download)
                        <div class="flex gap-2">
                            <x-ui.icon-action icon="o-pencil" class="btn-ghost btn-xs" wire:click="openEditDownload({{ $download->id }})" tooltip="Bearbeiten" tooltip-align="end" />
                            <x-ui.icon-action
                                icon="{{ $download->is_active ? 'o-eye-slash' : 'o-eye' }}"
                                class="btn-ghost btn-xs"
                                wire:click="toggleDownloadActive({{ $download->id }})"
                                tooltip="{{ $download->is_active ? 'Deaktivieren' : 'Aktivieren' }}"
                                tooltip-align="end"
                            />
                            <x-ui.icon-action
                                icon="o-trash"
                                class="btn-ghost btn-xs text-error"
                                wire:click="deleteDownload({{ $download->id }})"
                                wire:confirm="Download '{{ $download->title }}' wirklich löschen? Die Datei wird ebenfalls entfernt."
                                tooltip="Löschen"
                                tooltip-align="end"
                            />
                        </div>
                    @endscope
                </x-table>
                @else
                    <p role="status">Wird geladen …</p>
                @endif
            </x-tab>
        </x-tabs>

        {{-- Modal: Belohnung bearbeiten/erstellen --}}
        <x-modal wire:model="showRewardModal" title="{{ $editingRewardId ? 'Belohnung bearbeiten' : 'Neue Belohnung' }}">
            <div class="space-y-4">
                <x-input wire:model="rewardTitle" label="Titel" placeholder="Name der Belohnung" />
                <x-textarea wire:model="rewardDescription" label="Beschreibung" placeholder="Was wird freigeschaltet?" />
                <x-input wire:model="rewardCategory" label="Kategorie" placeholder="z.B. Statistiken, Downloads" />
                <x-input wire:model="rewardCostBaxx" label="Preis (Baxx)" type="number" min="1" />
                <x-input wire:model="rewardSortOrder" label="Sortierung" type="number" min="0" />
                <x-toggle wire:model="rewardIsActive" label="Aktiv" />

                <x-select
                    wire:model="rewardDownloadId"
                    label="Verknüpfter Download (optional)"
                    placeholder="Keinen Download verknüpfen"
                    :options="$this->availableDownloadsForReward->map(fn($d) => ['id' => $d->id, 'name' => $d->title . ' (' . $d->category . ')'])->toArray()"
                    option-value="id"
                    option-label="name"
                    placeholder-value=""
                />
            </div>

            <x-slot:actions>
                <x-button label="Abbrechen" wire:click="$set('showRewardModal', false)" />
                <x-button label="Speichern" class="btn-primary" wire:click="saveReward" />
            </x-slot:actions>
        </x-modal>

        {{-- Modal: Vergaberegel bearbeiten --}}
        <x-modal wire:model="showRuleModal" title="Vergaberegel bearbeiten">
            <div class="space-y-4">
                <x-input wire:model="ruleLabel" label="Bezeichnung" />
                <x-textarea wire:model="ruleDescription" label="Beschreibung" />
                <x-input wire:model="rulePoints" label="Baxx-Betrag" type="number" min="0" />
                <x-input wire:model="ruleEveryCount" label="Pro Anzahl Auslöser" type="number" min="1" />
                <x-toggle wire:model="ruleIsActive" label="Aktiv" />
            </div>

            <x-slot:actions>
                <x-button label="Abbrechen" wire:click="$set('showRuleModal', false)" />
                <x-button label="Speichern" class="btn-primary" wire:click="saveRule" />
            </x-slot:actions>
        </x-modal>

        <x-modal wire:model="showReviewSpecialOfferModal" title="{{ $editingReviewSpecialOfferId ? 'Review-Sonderaktion bearbeiten' : 'Neue Review-Sonderaktion' }}">
            <div class="space-y-4">
                <x-input wire:model="reviewSpecialOfferPoints" label="Baxx" type="number" min="1" />
                <x-input wire:model="reviewSpecialOfferEveryCount" label="Pro Anzahl Rezensionen" type="number" min="1" />
                <x-input wire:model="reviewSpecialOfferEndsAt" label="Endet am" type="datetime-local" />
                <x-toggle wire:model="reviewSpecialOfferIsActive" label="Aktiv" />
            </div>

            <x-slot:actions>
                <x-button label="Abbrechen" wire:click="$set('showReviewSpecialOfferModal', false)" />
                <x-button label="Speichern" class="btn-primary" wire:click="saveReviewSpecialOffer" />
            </x-slot:actions>
        </x-modal>

        <x-modal wire:model="showMaddraxiversumSpecialOfferModal" title="{{ $editingMaddraxiversumSpecialOfferId ? 'Maddraxiversum-Sonderaktion bearbeiten' : 'Neue Maddraxiversum-Sonderaktion' }}">
            <div class="space-y-4">
                <x-input wire:model="maddraxiversumSpecialOfferPoints" label="Baxx" type="number" min="1" />
                <x-input wire:model="maddraxiversumSpecialOfferEveryCount" label="Pro Anzahl Missionen" type="number" min="1" />
                <x-input wire:model="maddraxiversumSpecialOfferEndsAt" label="Endet am" type="datetime-local" />
                <x-toggle wire:model="maddraxiversumSpecialOfferIsActive" label="Aktiv" />
            </div>

            <x-slot:actions>
                <x-button label="Abbrechen" wire:click="$set('showMaddraxiversumSpecialOfferModal', false)" />
                <x-button label="Speichern" class="btn-primary" wire:click="saveMaddraxiversumSpecialOffer" />
            </x-slot:actions>
        </x-modal>

        <x-modal wire:model="showRomantauschSpecialOfferModal" title="{{ $editingRomantauschSpecialOfferId ? 'Romantausch-Sonderaktion bearbeiten' : 'Neue Romantausch-Sonderaktion' }}">
            <div class="space-y-4">
                <x-select
                    wire:model="romantauschSpecialOfferActionKey"
                    label="Aktion"
                    :options="$this->romantauschSpecialOfferActionOptions"
                    option-value="id"
                    option-label="name"
                />
                <x-input wire:model="romantauschSpecialOfferPoints" label="Baxx" type="number" min="1" />
                <x-input wire:model="romantauschSpecialOfferEveryCount" label="Pro Anzahl Auslöser" type="number" min="1" />
                <x-input wire:model="romantauschSpecialOfferEndsAt" label="Endet am" type="datetime-local" />
                <x-toggle wire:model="romantauschSpecialOfferIsActive" label="Aktiv" />
            </div>

            <x-slot:actions>
                <x-button label="Abbrechen" wire:click="$set('showRomantauschSpecialOfferModal', false)" />
                <x-button label="Speichern" class="btn-primary" wire:click="saveRomantauschSpecialOffer" />
            </x-slot:actions>
        </x-modal>

        {{-- Modal: Download bearbeiten/erstellen --}}
        <x-modal wire:model="showDownloadModal" title="{{ $editingDownloadId ? 'Download bearbeiten' : 'Neuer Download' }}">
            <div class="space-y-4">
                <x-input wire:model="downloadTitle" label="Titel" placeholder="Name des Downloads" />
                <x-textarea wire:model="downloadDescription" label="Beschreibung (optional)" placeholder="Beschreibung des Downloads" />
                <x-input wire:model="downloadCategory" label="Kategorie" placeholder="z.B. Klemmbaustein-Anleitungen, Fanstories" />
                <x-input wire:model="downloadSortOrder" label="Sortierung" type="number" min="0" />
                <x-toggle wire:model="downloadIsActive" label="Aktiv" />

                <div>
                    <label class="label">
                        <span class="label-text font-semibold">Datei{{ $editingDownloadId ? ' (optional – ersetzt bestehende)' : '' }}</span>
                    </label>
                    <input type="file" wire:model="downloadFile" accept=".pdf,.zip,.epub" class="file-input file-input-bordered w-full" />
                    @error('downloadFile') <span class="text-error text-sm">{{ $message }}</span> @enderror

                    <div wire:loading wire:target="downloadFile" class="text-sm text-info mt-1">
                        Datei wird hochgeladen...
                    </div>
                </div>
            </div>

            <x-slot:actions>
                <x-button label="Abbrechen" wire:click="$set('showDownloadModal', false)" />
                <x-button label="Speichern" class="btn-primary" wire:click="saveDownload" />
            </x-slot:actions>
        </x-modal>
    </x-member-page>
</div>
