<article class="rewards-item {{ $row ? 'rewards-row' : 'rewards-card' }}" wire:key="offer-{{ $offer['group'] ?? $offer['id'] }}">
    <div class="rewards-art" aria-hidden="true">
        @if ($offer['slug'] === 'bildersuche')
            <div class="rewards-covers">
                @foreach ([699, 700, 701] as $number)
                    <img alt="" src="{{ asset("images/einschlag/mx-$number.webp") }}" loading="lazy">
                @endforeach
            </div>
        @elseif (($offer['group'] ?? null) === 'statistiken')
            <div class="rewards-chart">
                <b>Figurenauftritte</b>
                <span>Matt</span><i></i><span>Aruula</span><i></i><span>Aiko</span><i></i>
            </div>
        @else
            <img class="rewards-photo" src="{{ asset('images/'.$offer['image'].'.webp') }}" alt="" loading="lazy">
        @endif
    </div>
    <div class="rewards-copy">
        <h3>{{ $offer['label'] }}</h3>
        <p>{{ $offer['summary'] }}</p>
    </div>
    <div @class(['rewards-actions', 'is-stacked' => ($offer['card'] ?? null) && $offer['purchased'] && ! $offer['card']['free']])>
        @if (isset($offer['group']))
            @php($isMap = $offer['group'] === 'maddraxiversum')
            @if ($isMap && ($this->mapBase['purchased'] ?? false))
                <span class="rewards-state is-open">
                    <img src="{{ asset('images/belohnungen/haken.svg') }}" alt="">
                    {{ $this->mapBase['honorary'] ? 'Grundzugang als Ehrenmitglied' : 'Grundzugang' }}
                </span>
            @elseif (! $isMap && $offer['owned'])
                <span class="rewards-state is-open">
                    <img src="{{ asset('images/belohnungen/haken.svg') }}" alt="">
                    {{ $offer['owned'] }} freigeschaltet
                </span>
            @elseif ($offer['price'] !== null)
                <span class="rewards-price">
                    <img src="{{ asset('images/belohnungen/baxx.svg') }}" alt="">
                    {{ $isMap ? '' : 'ab ' }}{{ $offer['price'] }} Baxx
                </span>
            @else
                <span class="rewards-state">Grundzugang fehlt</span>
            @endif
            <a class="rewards-button is-secondary" href="{{ route('rewards.index', ['bereich' => $offer['group']] + $filters) }}" wire:navigate>
                {{ $isMap ? (($this->mapBase['purchased'] ?? false) ? 'Erweiterungen' : 'Zur Auswahl') : 'Alle ansehen' }}
            </a>
        @else
            @include($offer['card'] ? 'livewire.rewards.card-actions' : 'livewire.rewards.actions')
        @endif
    </div>
</article>
