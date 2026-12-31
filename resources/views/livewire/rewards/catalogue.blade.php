<div class="rewards-toolbar">
    <div class="rewards-tabs" role="group" aria-label="Status">
        @foreach (['alle' => 'Alle', 'einloesbar' => 'Einlösbar', 'nicht_freigeschaltet' => 'Noch offen', 'freigeschaltet' => 'Freigeschaltet'] as $value => $label)
            <button type="button" wire:click="$set('filter', '{{ $value }}')"
                aria-pressed="{{ $filter === $value ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
    </div>
    <div class="rewards-fields">
        <button type="button" class="rewards-field" aria-haspopup="dialog"
            x-on:click="$refs.term.value = $wire.search; $refs.search.showModal()" aria-label="Belohnung suchen{{ $search !== '' ? ' · '.$search : '' }}">
            <picture>
                <source media="(max-width: 600px)" srcset="{{ asset('images/belohnungen/suche-mobil.svg') }}">
                <img src="{{ asset('images/belohnungen/suche.svg') }}" alt="">
            </picture>
            <span>{{ trim($search) !== '' ? $search : 'Belohnung suchen' }}</span>
        </button>
        <button type="button" class="rewards-field" aria-haspopup="dialog"
            x-on:click="$refs.categories.showModal()" aria-label="Kategorie wählen · {{ $categoryFilter === 'alle' ? 'Alle Kategorien' : $categoryFilter }}">
            <span>{{ $categoryFilter === 'alle' ? 'Alle Kategorien' : $categoryFilter }}</span>
            <img src="{{ asset('images/belohnungen/kategorie.svg') }}" alt="">
        </button>
    </div>
</div>

@if ($filters && $this->matches->isNotEmpty())
    <div class="rewards-results">
        <span role="status">{{ trans_choice(':count Belohnung|:count Belohnungen', $this->matches->count()) }}</span>
        <button type="button" class="rewards-link rewards-accent" wire:click="resetFilters">Filter zurücksetzen</button>
    </div>
@endif

<h2 class="sr-only">Belohnungskatalog</h2>
<div class="rewards-grid" wire:loading.attr="aria-busy">
    @forelse ($this->catalogue as $offer)
        @include('livewire.rewards.item', ['row' => false])
    @empty
        <section class="rewards-box rewards-empty" role="status">
            <h2>Keine passenden Belohnungen</h2>
            <p>Ändere deine Suche oder wähle einen anderen Status oder eine andere Kategorie.</p>
            <button class="rewards-button" type="button" wire:click="resetFilters">Filter zurücksetzen</button>
        </section>
    @endforelse
</div>

<x-rewards.dialog name="categories" kicker="Katalog" title="Kategorie wählen">
    <div class="rewards-choices" role="group" aria-label="Kategorie">
        @foreach (['alle', ...$this->categories] as $choice)
            <button type="button" value="{{ $choice }}" aria-pressed="{{ $categoryFilter === $choice ? 'true' : 'false' }}"
                x-on:click="$wire.set('categoryFilter', $el.value); $refs.categories.close()">
                {{ $choice === 'alle' ? 'Alle Kategorien' : $choice }}
                <img src="{{ asset('images/belohnungen/pfeil-auswahl.svg') }}" alt="">
            </button>
        @endforeach
    </div>
</x-rewards.dialog>

<x-rewards.dialog name="search" kicker="Katalog" title="Belohnung suchen">
    <form class="rewards-search" x-on:submit.prevent="$wire.set('search', $refs.term.value.trim()); $refs.search.close()">
        <p>Gib einen Suchbegriff ein oder wähle einen Vorschlag. Die übrigen Filter bleiben aktiv.</p>
        <div>
            <input x-ref="term" type="search" aria-label="Suchbegriff" value="{{ $search }}" maxlength="100"
                placeholder="Titel, Ort oder Thema" x-on:keydown.escape.prevent="$refs.search.close()" autofocus>
            <button type="submit" class="rewards-button">Suchen</button>
        </div>
        <div class="rewards-choices">
            @foreach (['Kompendium' => 'Kompendium', 'Maddraxiversum' => 'Weltkarte', 'Zeitleiste' => 'Zeitleiste', 'Downloads' => 'Kurzgeschichte', 'Bildersuche' => 'Titelbilder', 'Statistiken' => 'Statistiken'] as $category => $suggestion)
                @if (in_array($category, $this->categories, true))
                    <button type="button" value="{{ $suggestion }}" x-on:click="$refs.term.value = $el.value; $el.form.requestSubmit()">
                        <img src="{{ asset('images/belohnungen/suche-auswahl.svg') }}" alt="">
                        {{ $suggestion }}
                        <img src="{{ asset('images/belohnungen/pfeil-auswahl.svg') }}" alt="">
                    </button>
                @endif
            @endforeach
        </div>
        <button type="button" class="rewards-button is-secondary" x-on:click="$refs.term.value = ''; $el.form.requestSubmit()">Suche löschen</button>
    </form>
</x-rewards.dialog>
