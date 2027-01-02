<div class="millan-status" role="status" hidden>
    <span></span>
    <button type="button" hidden>Erneut versuchen</button>
</div>

<div data-millan hidden>
    <nav class="millan-nav" aria-label="Millan 2557">
        <h2><span>Millan</span> <small>2557</small></h2>
        <button type="button" data-millan-back>Zur Weltkarte</button>
    </nav>
    <button type="button" class="bryssels-compass" hidden aria-label="N Pol · Norden oben · Neuer Nordpol im heutigen Nordwesten">
        <b>N</b> <span>Pol</span><em>Norden oben · Neuer Nordpol im heutigen Nordwesten</em>
    </button>
    <div class="millan-zoom" role="group" aria-label="Vergrößerung">
        <button type="button" data-step="-1" aria-label="Verkleinern">−</button>
        @for ($level = 11; $level <= 18; $level++)
            <button type="button" data-level="{{ $level }}" title="Zoomstufe {{ $level }}"><span>Z</span>{{ $level }}</button>
        @endfor
        <button type="button" data-step="1" aria-label="Vergrößern">+</button>
        <span class="millan-hint">Ausschnitt verschieben · bis zum Kartenrand</span>
        <div data-millan-scale></div>
    </div>
    <aside class="millan-side" aria-label="Ortsinformationen">
        <div class="atlas-scroll">
            <div class="millan-layers">
                <h3>Kartenebenen</h3>
                <label><span data-label-title>Beschriftungen</span> <input type="checkbox" data-layer="labels" autocomplete="off"></label>
                <label><span data-history-title>Historische Spuren</span> <input type="checkbox" data-layer="history" autocomplete="off"></label>
                <label><span data-sewer-title>Kanalisation</span> <input type="checkbox" data-layer="sewer" autocomplete="off"></label>
                @if ($canRevealWorld && $review === null)
                    <label>Kartennebel <input type="checkbox" data-layer="fog" autocomplete="off"></label>
                @endif
                <div class="millan-legend" data-history-key hidden>
                    <span>Motorrad der Nosfera · 2516</span>
                    <span>Angriff der Kriegstatter · 2520</span>
                    <span>Petroleum aus Montsaa</span>
                    Wege und Zugrichtungen sind angenähert.
                </div>
                <div class="atlas-routes" data-routes hidden></div>
                <button type="button" class="atlas-feature" data-distant hidden>
                    <img alt="" hidden>
                    <span data-distant-name>Fernziele in Beljeq</span> <span data-distant-range>32 – 37</span>
                </button>
                <div class="millan-legend" data-sewer-key hidden>
                    <span>Kanäle und Snäkken · Verlauf ergänzt</span>
                    <button type="button" data-locate="09">Zur Einsturzgrube im Stadtkern →</button>
                </div>
                <div class="coellen-controls" hidden>
                    <button type="button" class="atlas-feature" data-hall>Kronleuchtersaal im Schnitt</button>
                    <div class="coellen-years" role="group" aria-label="Chronik">
                        <strong>Chronik</strong>
                        <button type="button" data-year="2549">2549</button>
                        <button type="button" data-year="2550">2550</button>
                        <button type="button" data-year="2551">2551</button>
                        <button type="button" data-year="2556">2556</button>
                        <button type="button" data-year="2557">2557</button>
                    </div>
                    <button type="button" data-ring hidden>35 · Dornenhecke im Überblick</button>
                    <small>2549 zeigt die einstige Dornenhecke. Die Grundkarte bleibt auf dem Stand von 2557.</small>
                </div>
            </div>
            <div class="millan-band">
                <span data-millan-category></span>
                <span data-millan-level></span>
                <button type="button" data-millan-close hidden>Schließen</button>
            </div>
            <article class="millan-story">
                <h3 tabindex="-1"></h3>
                <p data-millan-body></p>
                <p data-atlas-date hidden>MX 8 · Mai 2516</p>
                <p data-millan-note></p>
                <p data-millan-source></p>
                <button type="button" data-coellen-action hidden></button>
                <button type="button" class="atlas-feature" data-feature hidden></button>
                <div data-millan-related></div>
                <button type="button" data-millan-sewer hidden>Kanalisation zeigen</button>
                <p data-millan-dogs hidden>Beim Angriff von 2520 stürzten Kriegshunde durch den Einbruch zu den Snäkken in die Kanalisation.</p>
            </article>
        </div>
        <footer>
            <div class="parii-cuts" hidden>
                <button type="button" data-cut="turmschnitt" aria-haspopup="dialog">
                    <img alt="" loading="lazy">Turmschnitt
                </button>
                <button type="button" data-cut="palastschnitt" aria-haspopup="dialog">
                    <img alt="" loading="lazy">Palastschnitt
                </button>
            </div>
            <button type="button" data-distant hidden>Fernziele</button>
            <button type="button" class="coellen-cutaway" data-mobile-hall>Schnitt öffnen</button>
            <button type="button" data-millan-directory aria-expanded="false" aria-controls="millan-index">Alle 36 Schauplätze</button>
        </footer>
    </aside>
    <section id="millan-index" aria-label="Schauplätze" hidden>
        <header><h2 tabindex="-1">Schauplätze</h2><small>36 Orte · 2557</small></header>
        <input type="search" data-inseln-search aria-label="Orte suchen" placeholder="Nummer, Name oder früherer Name" autocomplete="off" hidden>
        <div></div>
    </section>
    <dialog class="atlas-plate" aria-labelledby="atlas-plate-title">
        <header>
            <div>
                <small></small>
                <h2 id="atlas-plate-title"></h2>
            </div>
            <button type="button" data-plate-labels hidden aria-pressed="true">Ortsnamen</button>
            <button type="button" data-plate-close aria-label="Schließen" autofocus>×</button>
        </header>
        <div class="atlas-drawing"><img alt=""><div></div></div>
        <button type="button" data-compare hidden>Vor dem Brand · 2516</button>
        <div class="atlas-choices"></div>
        <div class="atlas-description" aria-live="polite">
            <h3></h3>
            <p></p>
            <small data-plate-source hidden></small>
        </div>
        <button type="button" data-plate-close>Zurück zur Karte</button>
    </dialog>
    <button type="button" class="millan-mini" aria-label="Übersicht · Zum Umland"><span></span></button>
</div>
