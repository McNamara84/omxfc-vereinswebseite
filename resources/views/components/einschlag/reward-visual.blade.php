@props(['name', 'detailed' => false, 'timeline' => null])
<div class="mx-preview mx-preview--{{ $name }}" aria-hidden="true">
    @switch($name)
        @case('world')
            <img alt="" loading="lazy" src="{{ asset($detailed ? 'images/einschlag/mapdrax.webp' : 'images/einschlag/vorschau/euree.webp') }}">
            @break
        @case('timeline')
            @php($event = array_last($timeline['teasers']))
            <div class="mx-time-card">
                <div>
                    <span>{{ $event['label'] ?? 'Maddraxiversum' }}</span>
                    <span>{{ $event['sources'][0] ?? '' }}</span>
                </div>
                <strong>{{ $event['title'] ?? 'Wann geschah was?' }}</strong>
            </div>
            <div class="mx-time-axis"><i></i><i></i><i></i><i></i><i></i></div>
            <div class="mx-time-years">
                <span>Vorzeit</span><strong>{{ $event['year'] ?? 'Zeitreise' }}</strong><span>{{ $timeline['throughYear'] ?? 'Zukunft' }}</span>
            </div>
            @break
        @case('archive')
            <img alt="" loading="lazy" src="{{ asset('images/einschlag/mx-700.webp') }}">
            <div><strong>800<small>+</small></strong> Veröffentlichungen
                <span><img src="{{ asset('images/einschlag/icons/search.svg') }}" alt=""> Waashton</span>
            </div>
            @break
        @case('covers')
            @foreach([699, 700, 701] as $number)
                <img alt="" loading="lazy" src="{{ asset("images/einschlag/mx-{$number}.webp") }}">
            @endforeach
            @break
        @case('chart')
            <p class="mx-label">Figurenauftritte</p>
            @foreach(['Matt', 'Aruula', 'Aiko'] as $name)
                <span>{{ $name }} <i></i></span>
            @endforeach
            @break
        @case('models')
            <img alt="" loading="lazy" src="{{ asset('images/einschlag/vorschau/modelle.webp') }}">
            @break
    @endswitch
</div>
