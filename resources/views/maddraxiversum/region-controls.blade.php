@foreach (['cities' => 'Städte', 'bunker' => 'Bunker', 'tech' => 'Techno-Gemeinschaften'] as $type => $name)
    <label>
        <span aria-hidden="true" class="place-symbol place-{{ $type === 'cities' ? 'city' : $type }}"></span>
        {{ $name }}
        <input type="checkbox" class="toggle" data-plan-filter="{{ $type }}" checked autocomplete="off">
    </label>
@endforeach
<details open>
    <summary>Ortsarten</summary>
    <div class="place-types">
        @foreach (['city' => 'Stadt', 'ruin' => 'Ruinenstadt', 'water' => 'Wasserstadt', 'history' => 'Früherer Ort'] as $type => $name)
            <label>
                <span aria-hidden="true" class="place-symbol place-{{ $type }}"></span>
                {{ $name }}
                <input type="checkbox" class="toggle" data-plan-filter="{{ $type }}" checked autocomplete="off">
            </label>
        @endforeach
    </div>
</details>
