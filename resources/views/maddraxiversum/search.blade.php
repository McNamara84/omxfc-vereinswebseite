<form id="map-search" class="journey-panel map-search" role="search" aria-label="Orte auf der Karte suchen" hidden>
    <header>
        <label for="map-search-input">Ort oder Landschaft suchen</label>
        <button type="button" data-map-search-close aria-label="Suche schließen"><img src="/images/maddraxiversum/close.svg" width="19" height="19" alt=""></button>
    </header>
    <input id="map-search-input" type="text" role="combobox" aria-expanded="false" aria-controls="map-search-results"
           aria-autocomplete="list" aria-describedby="map-search-status" autocomplete="off" autocapitalize="off"
           spellcheck="false" enterkeyhint="search" maxlength="60" placeholder="z. B. Rooma oder Rom">
    <ul id="map-search-results" role="listbox" aria-label="Treffer" hidden></ul>
    <p id="map-search-status" role="status"></p>
</form>
<p class="sr-only" role="status" data-map-search-note></p>
