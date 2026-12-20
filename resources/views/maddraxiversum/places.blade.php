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
    <div class="hydritenorte" data-hydritenorte hidden>
        <details>
            <summary>Hydritenorte<span aria-hidden="true"></span></summary>
            @foreach (['hydrit' => 'Städte', 'abandoned' => 'Verlassene Städte', 'station' => 'Stationen'] as $type => $name)
                <label class="place-switch">
                    <span aria-hidden="true" class="place-symbol place-{{ $type }}"></span>{{ $name }}
                    <input type="checkbox" class="toggle" data-place-filter="{{ $type }}"
                           aria-label="{{ $name }} der Hydriten" checked autocomplete="off">
                </label>
            @endforeach
        </details>
        <label class="hydritenorte-switch">
            <span class="sr-only">Alle Hydritenorte</span>
            <input type="checkbox" class="toggle" data-place-filter="hydritenorte" checked autocomplete="off">
        </label>
    </div>
</div>
