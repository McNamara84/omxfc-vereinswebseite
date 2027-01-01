@php($ruland = in_array($atlas, ['magadan', 'tjumen', 'komi'], true))
<dialog class="city-plan{{ $ruland ? ' ruland-plan' : '' }}" aria-label="{{ $title }}" data-atlas="{{ $atlas }}"
        data-city-plan="{{ json_encode($plan, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
        data-image-url="{{ route('maddraxiversum.'.$atlas, ['ittalya', '__section__']).$reviewQuery }}"
        @if ($canRevealWorld)
            data-world-image-url="{{ route('maddraxiversum.'.$atlas, ['welt', '__section__']).$reviewQuery }}"
        @endif>
    <header>
        <h2>{{ $name }} <span data-plan-year>2556</span></h2>
        <button type="button" data-plan-map>Zur Karte</button>
        <nav aria-label="Bereiche des Plans" data-plan-groups></nav>
        <form method="dialog"><button aria-label="Plan schließen" autofocus>×</button></form>
    </header>
    <nav aria-label="Ausschnitte des Plans" data-plan-sections></nav>
    <div class="city-plan-body">
        <div class="city-plan-scroll">
            @if ($atlas === 'floydaa')
                @include('maddraxiversum.toris-profile', ['profile' => $plan['sections']['seeschnitt']])
            @elseif ($atlas === 'virginia')
                @include('maddraxiversum.armystan-profile', ['profile' => $plan['sections']['grotte']])
            @elseif ($atlas === 'tennessee')
                @include('maddraxiversum.tennessee-plans')
            @elseif ($atlas === 'north-carolina')
                @include('maddraxiversum.north-carolina-plans')
            @elseif ($atlas === 'texx')
                @include('maddraxiversum.texx-sections')
            @elseif ($atlas === 'arkansas')
                @include('maddraxiversum.arkansas-profile')
            @elseif ($atlas === 'new-mexico')
                @include('maddraxiversum.new-mexico-sections')
            @elseif ($atlas === 'oklahoma')
                @include('maddraxiversum.oklahoma-caves')
            @endif
            <div class="city-plan-map place-marker place-z12 place-compact">
                <img alt="" width="1152" height="812">
                <svg viewBox="0 0 1152 812" aria-hidden="true">
                    @if ($atlas === 'magadan')
                        <g data-plan-art="fort">
                            <image href="{{ route('maddraxiversum.region-plan-drawing', [$atlas, 'hohlweg-kontur']).$reviewQuery }}"
                                   x="400.1" y="363.8" width="162.002" height="38.9009"/>
                            <image href="{{ route('maddraxiversum.region-plan-drawing', [$atlas, 'hohlweg']).$reviewQuery }}"
                                   x="402.1" y="365.8" width="158.001" height="34.9004"/>
                        </g>
                    @elseif ($atlas === 'tjumen')
                        @foreach (['z4', 'z5', 'z6', 's6', 's7', 'j6', 'j7', 'n6', 'arrival', 'trip', 'train', 'west', 'route'] as $art)
                            <image data-plan-art="{{ $art === 'train' ? 'train timetable' : $art }}"
                                   href="{{ route('maddraxiversum.region-plan-drawing', [$atlas, $art]).$reviewQuery }}"
                                   width="1152" height="812"/>
                        @endforeach
                    @elseif ($atlas === 'georgia')
                        @include('maddraxiversum.georgia-plans')
                    @elseif ($atlas === 'texx')
                        @include('maddraxiversum.texx-plans')
                    @elseif ($atlas === 'arkansas')
                        @include('maddraxiversum.arkansas-plans')
                    @endif
                    <g data-plan-lines></g>
                </svg>
                <div data-plan-points role="group" aria-label="Schauplätze"></div>
                @if ($atlas === 'calfoonien')
                    @include('maddraxiversum.calfoonien-plans')
                @elseif ($ruland)
                    <span data-plan-stamp></span>
                @endif
                @if ($atlas === 'magadan')
                    <section class="magadan-house" data-plan-for="plan" aria-label="Stapletons Haus" hidden>
                        <h3>Stapletons Haus</h3>
                        <button type="button" data-section="p10">Labor über der Zelle</button>
                        <button type="button" data-section="p9">3. Stock · Zelle</button>
                        <button type="button" data-section="p8">2. Stock · Arbeitszimmer</button>
                        <button type="button" data-section="p7">Eingang am Platz</button>
                    </section>
                @endif
                <span data-plan-scale></span>
                <small>Maddraxikon ·
                    @if (in_array($atlas, ['south-carolina', 'georgia', 'texx', 'arkansas'], true)) USGS 3DEP · @endif
                    {{ $atlas === 'waashton' ? 'Copernicus DEM · NOAA' : 'Mapzen Terrain' }} · {{ $ruland || in_array($atlas, ['yukon', 'alaska', 'tschukotka', 'nordwest-territorien'], true) ? 'Natural Earth' : 'TIGERweb' }} · OpenFreeMap ·
                    <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">© OpenStreetMap-Mitwirkende</a>
                </small>
            </div>
            <p data-plan-error role="alert" hidden>Der Kartenausschnitt konnte nicht geladen werden.
                <button type="button">Erneut versuchen</button>
            </p>
        </div>
        <aside>
            <div @class(['city-plan-controls', 'place-switches' => $ruland])>
                <label>Beschriftungen <input type="checkbox" class="toggle" data-plan-labels></label>
                @if ($ruland)
                    <details data-plan-filters open>
                        <summary>Kartenebenen</summary>
                        @include('maddraxiversum.region-controls')
                    </details>
                @endif
                @if ($canRevealWorld && $review === null)
                    <label>Kartennebel <input type="checkbox" class="toggle" data-plan-fog></label>
                @endif
            </div>
            @if (in_array($atlas, ['oregon', 'washington', 'britisch-kolumbien', 'yukon', 'alaska', 'tschukotka', 'nordwest-territorien'], true))
                <div data-plan-landmarks role="group" aria-label="Schauplätze im historischen Plan" hidden></div>
            @endif
            <article aria-live="polite" aria-atomic="true">
                <div class="city-plan-heading">
                    <p data-plan-zoom></p>
                    <h3 data-plan-title></h3>
                    <p data-plan-kind></p>
                </div>
                <p data-plan-description></p>
                <p data-plan-note></p>
            </article>
            <details>
                <summary>Weitere Schauplätze und Geschichte</summary>
                <dl></dl>
            </details>
            <footer>
                <a target="_blank" rel="noopener">Im Maddraxikon lesen</a>
                <button type="button" data-plan-next></button>
                <button type="button" data-plan-back></button>
            </footer>
        </aside>
    </div>
</dialog>
