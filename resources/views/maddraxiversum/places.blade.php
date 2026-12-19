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
