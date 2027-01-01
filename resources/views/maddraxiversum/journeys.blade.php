@php
    $icons = asset('images/maddraxiversum');
    $transport = [
        'foot' => 'Zu Fuß', 'ride' => 'Reittier', 'land' => 'Landfahrzeug',
        'rail' => 'Schienenfahrzeug', 'sea' => 'Wasserfahrzeug', 'sub' => 'Unter Wasser', 'air' => 'Flug',
    ];
@endphp

<div data-map-controls role="group" aria-label="Kartenebenen" class="journey-panel journey-controls" data-icons="{{ $icons }}">
    <button type="button" class="map-controls-toggle" aria-expanded="true" aria-controls="map-settings">
        <img src="{{ $icons }}/map.svg" alt="" width="21" height="21">
        Kartensteuerung
        <img src="{{ $icons }}/down.svg" alt="" width="19" height="19">
    </button>
    <p data-places-status role="status" aria-atomic="true"></p>
    <div id="map-settings">
        <div class="place-switches">
            <label><input type="checkbox" class="toggle" data-maddraxiversum-labels checked autocomplete="off">Beschriftungen</label>
            <label><input type="checkbox" class="toggle" data-maddraxiversum-cities checked autocomplete="off"><span aria-hidden="true" class="place-symbol place-city"></span>Städte</label>
            @if ($canRevealWorld && $review === null)
                <label><input type="checkbox" class="toggle" data-maddraxiversum-fog checked autocomplete="off">Kartennebel</label>
            @endif
            @can('view-maddraxiversum-wiki-cities')
                <label title="Alte Stadtmarker aus dem Maddraxikon">
                    <input type="checkbox" class="toggle" data-maddraxiversum-wiki-cities autocomplete="off"
                           data-wiki-cities-url="{{ url('maddraxikon-staedte').$reviewQuery }}">Wiki-Städte
                </label>
            @endcan
        </div>
        @include('maddraxiversum.places')
        <div class="journey-regions" role="group" aria-label="Regionen erkunden">
            <button type="button" class="journey-link" data-open-guide hidden>Kratersee erkunden</button>
            <button type="button" class="journey-link" data-open-region="magadan" data-start="z5" aria-haspopup="dialog" hidden>Magadan erkunden</button>
            <button type="button" class="journey-link" data-open-region="tjumen" data-start="z4" aria-haspopup="dialog" hidden>Tjumen erkunden</button>
            <button type="button" class="journey-link" data-open-region="komi" data-start="z4" aria-haspopup="dialog" hidden>Komi erkunden</button>
        </div>
        <div class="journey-row journey-main">
            <label><input type="checkbox" class="toggle" data-maddraxiversum-journeys checked autocomplete="off">Reiserouten</label>
            <button type="button" class="journey-fold" aria-label="Routenfilter" aria-expanded="false" aria-controls="journey-filters">
                <img src="{{ $icons }}/down.svg" alt="" width="19" height="19">
            </button>
        </div>
        <p data-journey-status role="status" aria-atomic="true"></p>
        <div id="journey-filters" hidden>
            <fieldset>
                <legend>Figuren</legend>
                <div class="journey-figures">
                    @foreach (['both' => 'Beide', 'matt' => 'Matt', 'aruula' => 'Aruula'] as $value => $figure)
                        <label>
                            <input type="radio" class="sr-only" name="journey-figure" value="{{ $value }}" @checked($value === 'both') autocomplete="off">
                            <span>{{ $figure }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="journey-key">
                    @foreach (['both' => 'Zusammen', 'matt' => 'Matt', 'aruula' => 'Aruula'] as $value => $figure)
                        <span><img src="{{ $icons }}/{{ $value }}.svg" width="17" height="12" alt="">{{ $figure }}</span>
                    @endforeach
                </div>
            </fieldset>
            <div class="journey-row journey-transport">
                <label><input type="checkbox" class="toggle" data-journey-transport checked autocomplete="off">Transportmittel anzeigen</label>
                <button type="button" class="journey-fold" aria-label="Legende der Transportmittel" aria-expanded="true" aria-controls="journey-legend">
                    <img src="{{ $icons }}/fold.svg" alt="" width="18" height="18">
                </button>
            </div>
            <ul id="journey-legend">
                @foreach ($transport as $type => $name)
                    <li data-mode="{{ $type }}">
                        <img src="{{ $icons }}/{{ $type }}.svg" alt="" width="18" height="18">
                        {{ $name }}
                        <img src="{{ $icons }}/{{ $type }}-line.svg" alt="" width="75" height="17">
                    </li>
                @endforeach
            </ul>
            <div class="journey-row">
                <h3>Zyklen</h3>
                <button type="button" class="journey-link" data-journey-choose aria-haspopup="dialog">
                    Alle Zyklen <img src="{{ $icons }}/more.svg" alt="" width="15" height="15">
                </button>
            </div>
            <div data-journey-cycles style="--journey-tick: url('{{ $icons }}/tick.svg')"></div>
            <div class="journey-lists">
                <button type="button" class="journey-link" data-journey-list aria-controls="journey-list" aria-expanded="false">
                    <img src="{{ $icons }}/list.svg" alt="" width="20" height="20">Romanliste
                </button>
                <button type="button" class="journey-link" data-journey-stages aria-controls="journey-list" aria-expanded="false">
                    Etappen<img src="{{ $icons }}/next.svg" alt="" width="17" height="17">
                </button>
            </div>
        </div>
    </div>
    <aside class="kratersee-card" data-guide-card aria-labelledby="guide-title" hidden>
        <header>
            <small></small>
            <h2 tabindex="-1" id="guide-title"></h2>
        </header>
        <p></p>
        <a target="_blank" rel="noopener noreferrer">Maddraxikon ↗</a>
        <button class="btn btn-primary" type="button" data-guide-next></button>
    </aside>
    @include('maddraxiversum.place-card')
</div>

<aside class="journey-panel journey-overlay journey-card" data-journey-card aria-labelledby="journey-title" hidden>
    <header>
        <img src="{{ $icons }}/book.svg" width="19" height="19" alt=""><span data-field="tag"></span>
        <button type="button" aria-label="Details schließen" data-journey-close><img src="{{ $icons }}/close.svg" width="19" height="19" alt=""></button>
    </header>
    <h2 id="journey-title" data-field="title" tabindex="-1"></h2>
    <div class="journey-place">
        <span><img src="{{ $icons }}/pin.svg" alt="" width="20" height="20"></span>
        <div><strong data-field="place"></strong><small data-field="sub"></small></div>
    </div>
    <p data-field="body"></p>
    <footer><span data-field="who"></span><strong data-field="via"></strong></footer>
</aside>

<aside class="journey-panel journey-overlay" id="journey-list" aria-labelledby="journey-list-title" hidden>
    <header>
        <img src="{{ $icons }}/book-list.svg" width="22" height="22" alt="">
        <h2 id="journey-list-title">Romanliste</h2>
        <button type="button" data-journey-close aria-label="Liste schließen"><img src="{{ $icons }}/close.svg" width="19" height="19" alt=""></button>
    </header>
    <div data-journey-books></div>
</aside>

<dialog id="journey-chooser" class="journey-panel" aria-label="Zyklen">
    <header>
        <img src="{{ $icons }}/map.svg" width="21" height="21" alt="">Zyklen
        <button type="button" data-journey-close aria-label="Zyklen schließen"><img src="{{ $icons }}/close.svg" width="19" height="19" alt=""></button>
    </header>
    <div class="journey-row">
        <h3>Mit Reiseroute</h3>
        <button type="button" class="journey-link" data-journey-all>Alle</button>
        <button type="button" class="journey-link" data-journey-none>Keine</button>
    </div>
    <div data-journey-cycles style="--journey-tick: url('{{ $icons }}/tick.svg')"></div>
    <h3>Noch ohne Route</h3>
    <p>Sobald die Wege erfasst sind, kannst du auch diese Zyklen auswählen.</p>
    <div data-journey-pending></div>
    <button class="journey-done" type="button" data-journey-close>
        <img src="{{ $icons }}/ok.svg" width="18" height="18" alt="">Fertig
    </button>
</dialog>
