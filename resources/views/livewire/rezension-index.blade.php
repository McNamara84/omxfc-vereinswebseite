<x-member-page>
    @if($this->reviewRewardConfiguration['prominent_special_offer'])
        <x-review-baxx-special-offer :offer="$this->reviewRewardConfiguration['prominent_special_offer']" />
    @endif

    <x-ui.page-header
        eyebrow="Mitgliederbereich"
        title="Rezensionen"
        description="Lies die Meinungen anderer Mitglieder und teile deine eigene."
    />

    <div class="mx-columns-internal mx-library">
        <div>
            <div x-data="{ open: @js($this->filtersApplied) }" class="mb-6">
                <x-ui.panel title="Suche und Filter" description="Grenze die Übersicht gezielt nach Heftnummer, Titel, Autor oder Rezensionsstatus ein.">
                    <x-slot:actions>
                        <x-button
                            @click="open = !open"
                            class="btn-ghost"
                            x-bind:label="open ? 'Filter ausblenden' : 'Filter anzeigen'"
                        >
                            <span class="flex items-center gap-2">
                                <span x-text="open ? 'Filter ausblenden' : 'Filter anzeigen'"></span>
                                <x-icon name="o-chevron-down" class="w-5 h-5 transform transition-transform" x-bind:class="{ 'rotate-180': open }" />
                            </span>
                        </x-button>
                    </x-slot:actions>

                    <div x-show="open" x-transition>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <x-input wire:model.live.debounce.400ms="roman_number" label="Nr." type="number" />
                            <x-input wire:model.live.debounce.400ms="title_filter" label="Titel" />
                            <x-input wire:model.live.debounce.400ms="author" label="Autor" />
                            @php
                                $reviewStatusOptions = [
                                    ['id' => '', 'name' => 'Alle'],
                                    ['id' => 'with', 'name' => 'Mit Rezension'],
                                    ['id' => 'without', 'name' => 'Ohne Rezension'],
                                ];
                            @endphp
                            <x-select
                                wire:model.live="review_status"
                                label="Rezensionsstatus"
                                :options="$reviewStatusOptions"
                                placeholder=""
                            />
                        </div>
                        <div class="mt-4 flex flex-col sm:flex-row sm:items-center gap-2">
                            <x-button label="Zurücksetzen" wire:click="resetFilters" class="btn-ghost" />
                        </div>
                    </div>
                </x-ui.panel>
            </div>
            @if ($shelf->isNotEmpty())
                <section class="mx-sheet">
                    <h2>Aus dem Regal</h2>
                    <div class="mx-shelf">
                        @foreach ($shelf as $entry)
                            <a href="{{ route('reviews.show', $entry['book']) }}" wire:navigate>
                                <img src="{{ route('cover-ratings.image', [$entry['cover'], 'small']) }}" width="200" height="300" alt="">
                                <span>MX {{ $entry['book']->roman_number }}</span>
                                <strong>{{ $entry['book']->title }}</strong>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
        <aside class="mx-stack-internal" aria-label="Rund ums Lesen">
            <x-ui.panel title="Baxx für Rezensionen">
                @if($this->reviewRewardConfiguration['effective_rule']['is_active'])
                    <p class="text-base text-base-content">
                        Aktuell erhältst du automatisch <strong>{{ $this->reviewRewardConfiguration['effective_rule']['rule_label'] }}</strong>.
                    </p>
                @else
                    <p class="text-base text-base-content">
                        Aktuell gibt es keine Baxx für neue Rezensionen.
                    </p>
                @endif
            </x-ui.panel>
            <section class="mx-sheet">
                <h2>Weiterstöbern</h2>
                <a class="mx-row-link" href="{{ route('fanfiction.index') }}" wire:navigate>Fanfiction</a>
                @if ($canRateCovers)
                    <a class="mx-row-link" href="{{ route('cover-ratings.index') }}" wire:navigate>Cover bewerten</a>
                @endif
            </section>
        </aside>
    </div>

    <div id="accordion" wire:loading.class="opacity-50" wire:target="roman_number, title_filter, author, review_status">
        @foreach ($sections as $section)
            @include('reviews.partials.series-accordion', [...$section, 'loaded' => in_array($section['id'], $loadedSections, true)])
        @endforeach
    </div>
</x-member-page>
