<div class="millan-status" role="status" hidden>
    <span></span>
    <button type="button" hidden>Erneut versuchen</button>
</div>

<div data-millan hidden>
    <nav class="millan-nav" aria-label="Millan 2556">
        <h2>Millan <small>2556</small></h2>
        <button type="button" data-region="umland">Umland</button>
        <button type="button" data-region="millan">Stadtkern</button>
        <button type="button" data-region="sansiiro">Sansiiro</button>
        <button type="button" data-millan-back>Zur Weltkarte</button>
    </nav>
    <div class="millan-zoom" role="group" aria-label="Vergrößerung">
        <button type="button" data-step="-1" aria-label="Verkleinern">−</button>
        @for ($level = 11; $level <= 18; $level++)
            <button type="button" data-level="{{ $level }}" aria-label="Zoomstufe {{ $level }}"><span>Z</span>{{ $level }}</button>
        @endfor
        <button type="button" data-step="1" aria-label="Vergrößern">+</button>
        <span class="millan-hint">Ausschnitt verschieben · bis zum Kartenrand</span>
        <div data-millan-scale></div>
    </div>
    <aside class="millan-side" aria-label="Ortsinformationen">
        <div class="millan-layers">
            <h3>Kartenebenen</h3>
            <label>Beschriftungen <input type="checkbox" data-layer="labels" autocomplete="off"></label>
            <label>Historische Spuren <input type="checkbox" data-layer="history" autocomplete="off"></label>
            <label>Kanalisation <input type="checkbox" data-layer="sewer" autocomplete="off"></label>
            @if ($canRevealWorld && $review === null)
                <label>Kartennebel <input type="checkbox" data-layer="fog" autocomplete="off"></label>
            @endif
            <div class="millan-legend" data-history-key hidden>
                <span>Motorrad der Nosfera · 2516</span>
                <span>Angriff der Kriegstatter · 2520</span>
                <span>Petroleum aus Montsaa</span>
                Wege und Zugrichtungen sind angenähert.
            </div>
            <div class="millan-legend" data-sewer-key hidden>
                <span>Kanäle und Snäkken · Verlauf ergänzt</span>
                <button type="button" data-locate="09">Zur Einsturzgrube im Stadtkern →</button>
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
            <p data-millan-note></p>
            <p data-millan-source></p>
            <div data-millan-related></div>
            <button type="button" data-millan-sewer hidden>Kanalisation zeigen</button>
            <p data-millan-dogs hidden>Beim Angriff von 2520 stürzten Kriegshunde durch den Einbruch zu den Snäkken in die Kanalisation.</p>
        </article>
        <footer>
            <button type="button" data-millan-directory aria-expanded="false" aria-controls="millan-index">Alle 36 Schauplätze</button>
        </footer>
    </aside>
    <section id="millan-index" aria-label="Schauplätze" hidden>
        <header><h2 tabindex="-1">Schauplätze</h2><small>36 Orte · 2556</small></header>
        <div>
            <section><h3>Stadtkern und Olanya</h3></section>
            <section><h3>Wald und Umland</h3></section>
            <section><h3>Gebäude und Wege</h3></section>
        </div>
    </section>
    <button type="button" class="millan-mini" aria-label="Übersicht · Zum Umland"><span></span></button>
</div>
