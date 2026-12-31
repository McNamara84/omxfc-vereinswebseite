@php
    $base = $this->mapBase;
    $extensions = $this->matches->where('section', 'maddraxiversum')->where('map_order', '>', 0)->sortBy('map_order');
    $groups = $extensions->groupBy(fn ($item) => match (true) {
        $item['slug'] === \App\Services\MaddraxiversumAccess::slug(\App\Services\MaddraxiversumAccess::SEARCH) => 'Ortssuche',
        str_starts_with($item['slug'], 'maddraxiversum-reiserouten-') => 'Reiserouten',
        default => 'Länder',
    });
@endphp
<section class="rewards-base rewards-box" id="grundzugang" tabindex="-1">
    <div>
        @if ($base && $base['purchased'])
            <h2 class="rewards-state is-open">
                <img alt="" src="{{ asset('images/belohnungen/haken.svg') }}">
                {{ $base['honorary'] ? 'Grundzugang als Ehrenmitglied' : 'Grundzugang freigeschaltet' }}
            </h2>
        @else
            <h2>Grundzugang{{ $base ? '' : ' derzeit nicht verfügbar' }}</h2>
        @endif
        <p>Ittalya, Meere und die Reiserouten in Euree sind enthalten.</p>
    </div>
    <button class="rewards-link" type="button" aria-haspopup="dialog" x-on:click="$refs.included.showModal()">
        Was ist dabei? <img src="{{ asset('images/belohnungen/weiter.svg') }}" alt="">
    </button>
    @if ($base && $base['purchased'])
        <a class="rewards-button is-secondary" href="{{ $base['feature_url'] }}">Zur Karte</a>
    @elseif ($base)
        <div class="rewards-actions">
            @include('livewire.rewards.actions', ['offer' => $base])
        </div>
    @endif
</section>
@if ($filters)
    <a class="rewards-link rewards-accent" href="{{ route('rewards.index', ['bereich' => 'maddraxiversum']) }}" wire:navigate>Alle Erweiterungen anzeigen</a>
@endif
@if ($groups->isNotEmpty())
    <section class="rewards-map" aria-label="Maddraxiversum · Länder, Reiserouten und Suche"
        x-data="{ tab: @js($groups->keys()->first()) }">
        <div class="rewards-tabs" role="group" aria-label="Erweiterungen">
            @foreach ($groups as $label => $items)
                <button type="button" value="{{ $label }}" x-on:click="tab = $el.value"
                    x-bind:aria-pressed="tab === $el.value" aria-controls="rewards-group-{{ $loop->index }}">{{ $label }}</button>
            @endforeach
        </div>
        @foreach ($groups as $label => $items)
            <div class="rewards-list" id="rewards-group-{{ $loop->index }}" x-show="tab === @js($label)" @if (! $loop->first) x-cloak @endif>
                <h2 class="sr-only">{{ $label }}</h2>
                @foreach ($items as $offer)
                    @include('livewire.rewards.item', ['row' => true])
                @endforeach
            </div>
        @endforeach
    </section>
@else
    <p>Keine passenden Erweiterungen gefunden.</p>
@endif

<x-rewards.dialog name="included" kicker="Maddraxiversum" title="Dein Grundzugang">
    <div class="rewards-guide">
        <section>
            <img src="{{ asset('images/belohnungen/karte.svg') }}" alt="">
            <h3>Karte und Gewässer</h3>
            <p>Ittalya und Unterwasserorte sowie Kratersee, Alanta-See, Nordmeer, Pazifa-See, Midaa-See und Südpolarmeer sind enthalten.</p>
        </section>
        <section>
            <img src="{{ asset('images/belohnungen/ort.svg') }}" alt="">
            <h3>Reiserouten in Euree</h3>
            <p>Matt und Aruula kannst du im ersten Zyklus bereits folgen.</p>
        </section>
        <section>
            <img src="{{ asset('images/belohnungen/ortssuche.svg') }}" alt="">
            <h3>Erweiterungen</h3>
            <p>Weitere Länder, Routen und die Ortssuche schaltest du einzeln frei. Auf gekauften Routen bleibt der Kartennebel bestehen.</p>
        </section>
    </div>
    <button class="rewards-button" type="button" x-on:click="$refs.included.close()">Zurück zur Auswahl</button>
</x-rewards.dialog>
