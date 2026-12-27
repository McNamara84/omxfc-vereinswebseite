@if ($review === null)
<div class="map-feedback" data-map-feedback>
    <button type="button" class="map-feedback-trigger" aria-label="Feedback zur Karte geben" hidden>
        <x-mary-icon name="o-chat-bubble-left-ellipsis" class="h-[18px] w-[18px]" aria-hidden="true" />
        Feedback
    </button>

    <div class="journey-panel map-feedback-hint" data-pick-position hidden>
        <x-mary-icon name="o-map-pin" class="h-6 w-6" aria-hidden="true" />
        <div>
            <strong>Position markieren</strong>
            <p id="map-position-help">Wähle eine Stelle auf der Karte. Mit Enter wählst du die Kartenmitte.</p>
        </div>
        <button type="button" data-cancel-position aria-label="Ortswahl abbrechen">
            <x-mary-icon name="o-x-mark" />
        </button>
    </div>

    <form class="journey-panel map-feedback-form" action="{{ route('maddraxiversum.feedback') }}" method="post"
          aria-labelledby="map-feedback-title" hidden>
        <header>
            <h2 id="map-feedback-title">Kartenfeedback</h2>
            <button type="button" data-cancel-feedback aria-label="Kartenfeedback schließen">
                <x-mary-icon name="o-x-mark" />
            </button>
        </header>
        <div class="map-feedback-position">
            <x-mary-icon name="o-map-pin" aria-hidden="true" />
            <output data-coordinates></output>
            <button type="button" data-change-position>Ändern</button>
        </div>
        <label for="map-feedback-message">Dein Vorschlag</label>
        <textarea id="map-feedback-message" name="message" rows="4" required
                  minlength="{{ config('feedback.message_min_length') }}" maxlength="{{ config('feedback.message_max_length') }}"
                  placeholder="Was können wir hier verbessern?" aria-describedby="map-feedback-help"></textarea>
        <p id="map-feedback-help">Dein Vorschlag geht mit Position und Zoomstufe anonym an Admins und Vorstand.</p>
        <p role="alert" hidden></p>
        <footer>
            <button type="button" data-cancel-feedback>Abbrechen</button>
            <button type="submit" disabled>
                Vorschlag senden
                <x-mary-icon name="o-paper-airplane" class="h-[18px] w-[18px]" aria-hidden="true" />
            </button>
        </footer>
    </form>

    <div role="status" aria-live="polite">
        <div class="journey-panel map-feedback-hint" data-feedback-success hidden>
            <x-mary-icon name="o-check-circle" class="h-7 w-7" aria-hidden="true" />
            <div><strong>Vielen Dank!</strong><p>Dein Vorschlag wurde gesendet.</p></div>
            <button type="button" aria-label="Bestätigung schließen"><x-mary-icon name="o-x-mark" /></button>
        </div>
    </div>
</div>
@endif

<template data-feedback-pin>
    <x-mary-icon name="s-map-pin" class="h-12 w-12" aria-hidden="true" />
</template>

<dialog class="journey-panel map-sources" aria-labelledby="map-sources-title">
    <form method="dialog">
        <header>
            <h2 id="map-sources-title">Kartenquellen</h2>
            <button aria-label="Kartenquellen schließen"><x-mary-icon name="o-x-mark" /></button>
        </header>
        <h3>Karte und Inhalte</h3>
        @if ($inseln)
            <p>Dreizehn Inseln · KI-gestützte Illustration nach MX 24, 273, 275, 367, 645, 656, 657 und HC 24.
                Umrisse, Stollen und Einstiege sind angenähert. Für Ende 2556 nehmen wir an, dass Owaana weiter regiert,
                die Burg unbeschädigt ist, alle dreizehn Inseln bewohnt sind, das Wasser hoch geblieben ist und
                der Gletscher sowie eine erneuerte Hängebrücke den Weg nach Waarli prägen.</p>
        @endif
        @if ($parii)
            <p>Parii aus der Taratzen-Welt · KI-gestützte Rekonstruktion für Ende 2556 nach MX 518, 528 und 546.
                Der Dornenwall liegt 25 km vom Eiffelturm entfernt. Bewuchs, Lage der Durchbrüche,
                Kanalverlauf und Gebäudeschnitte sind zeichnerisch ergänzt.</p>
        @endif
        @if ($landan)
            <p>Landán und die Tamms · KI-gestützte Rekonstruktion für Ende 2556 nach MX 17, 250, 283, 425 und 450.
                Die Wasserlinie und der Durchbruch am Kratersee sind angenähert. Der Schnitt unter Westminster
                und die Übersicht des Umlands sind schematisch.</p>
        @endif
        @if ($bryssels)
            <p>Bryssels und Beljeq · KI-gestützte Rekonstruktion nach MX 15, MX 284 und HC 8.
                Die Zeichnungen zeigen eine mögliche Entwicklung bis Ende 2556. Dorf und Wahrzeichen sind
                vergrößert, die Fernziele schematisch. Der Vergleich am Atomium zeigt 2516 vor dem Brand.</p>
        @endif
        @if ($zueri)
            <p>Züri und Zürisee · KI-gestützte Rekonstruktion für Ende 2556. Die Wege und der Schnitt durch
                die Goldene Gruft zeigen die Ereignisse aus MX 8 im Mai 2516. Die heutige Besiedlung ist offen.</p>
        @endif
        <p>Millan, Sansiiro und Umland · Illustrierte Rekonstruktion nach MX 5, MX 112 und HC 18.
            Die KI-gestützten Illustrationen zeigen einen möglichen Zustand Ende 2556. Wege und Entfernungen sind angenähert.</p>
        <p><a href="https://leafletjs.com/">Leaflet</a> | © <a href="https://de.maddraxikon.com/">Maddraxikon</a> | OMXFC e. V.</p>
        <h3>Relief und Geodaten</h3>
        <p><a href="https://www.ncei.noaa.gov/products/etopo-global-relief-model">NOAA ETOPO 2022</a> |
            <a href="https://www.naturalearthdata.com/">Natural Earth</a><br>
            <a href="https://github.com/tilezen/joerd/blob/master/docs/attribution.md">Mapzen Terrain Tiles</a> |
            <a href="https://www.usgs.gov/3d-elevation-program">USGS 3DEP</a> |
            <a href="https://tigerweb.geo.census.gov/tigerweb/">U.S. Census Bureau · TIGERweb</a>
        </p>
        <p><a href="https://openfreemap.org/">OpenFreeMap</a> © <a href="https://openmaptiles.org/">OpenMapTiles</a><br>
            © <a href="https://www.openstreetmap.org/copyright">OpenStreetMap-Mitwirkende</a>
        </p>
        <h3>Weitere Quellenhinweise</h3>
        <p>Contains OS data © Crown Copyright and database rights 2026.</p>
        <p>produced using Copernicus WorldDEM-30 © DLR e.V. 2010-2014 and © Airbus Defence and Space GmbH 2014-2018 provided under COPERNICUS by the European Union and ESA; all rights reserved.</p>
        <button class="map-sources-close">Zurück zur Karte</button>
    </form>
</dialog>
