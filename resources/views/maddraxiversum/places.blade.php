<div data-place-controls hidden>
    @foreach (['bunker' => 'Bunker', 'tech' => 'Techno-Gemeinschaften'] as $type => $name)
        <label class="place-switch">
            <span aria-hidden="true" class="place-symbol place-{{ $type }}"></span>{{ $name }}
            <input type="checkbox" class="toggle" data-place-filter="{{ $type }}" checked autocomplete="off">
        </label>
    @endforeach
    <details>
        <summary>Ortsarten<span aria-hidden="true"></span></summary>
        <div class="place-types">
            @foreach (['city' => 'Stadt', 'ruin' => 'Ruinenstadt', 'water' => 'Wasserstadt', 'history' => 'Früherer Ort'] as $type => $name)
                <label class="place-switch">
                    <span aria-hidden="true" class="place-symbol place-{{ $type }}"></span>{{ $name }}
                    <input type="checkbox" class="toggle" data-place-filter="{{ $type }}" checked autocomplete="off">
                </label>
            @endforeach
        </div>
    </details>
</div>

<aside class="place-card" id="place-card" aria-labelledby="place-title" data-place-card hidden>
    <header>
        <div>
            <p data-place-field="category"></p>
            <h2 id="place-title" tabindex="-1">
                <span aria-hidden="true" class="place-symbol"></span>
                <span data-place-field="name"></span>
            </h2>
        </div>
        <button type="button" aria-label="Ortsblatt schließen" data-place-close>
            <img src="{{ $icons }}/close.svg" width="19" height="19" alt="">
        </button>
    </header>
    <div class="place-body">
        <div role="group" aria-label="Zeitstand des Ortsblatts" data-place-years hidden>
            @foreach ([2516, 2549, 2556] as $year)
                <button type="button" data-place-year="{{ $year }}">{{ $year }}</button>
            @endforeach
        </div>
        <div aria-live="polite">
            <strong data-place-field="heading"></strong>
            <p data-place-field="description"></p>
            <p data-place-field="note"></p>
        </div>
        <button type="button" class="journey-link" data-place-zoom hidden>Triest und Umgebung · Z12</button>
        <footer>
            <a target="_blank" rel="noopener noreferrer">Maddraxikon</a>
            <span data-place-field="source"></span>
        </footer>
    </div>
</aside>
