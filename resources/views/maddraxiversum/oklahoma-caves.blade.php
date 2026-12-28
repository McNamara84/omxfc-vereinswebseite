<div data-plan-profile hidden class="oklahoma-caves">
    <div class="oklahoma-shore">
        <img data-plan-surface="hoehlen" width="1152" height="812" alt="">
        <button type="button" data-section="hoehlen" aria-label="Zum Hang der Höhlen am Quellsee">
            <span class="place-symbol place-site" aria-hidden="true"></span>
            <span class="plan-name">Höhlen am Hang</span>
        </button>
        <span class="plan-name">Quellsee</span>
        <div>
            <strong>Zur Orientierung</strong>
            <p>Der Punkt am Nordwestufer markiert den Hang. Die Lage der Räume im Fels ist nicht überliefert.</p>
            <small>Mapzen Terrain · TIGERweb · OpenFreeMap ·
                <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">© OpenStreetMap-Mitwirkende</a>
            </small>
        </div>
    </div>
    <section data-plan-chapters aria-label="Überlieferung der Ohiyesa">
        <strong>Tal der Nebel　/　MX 665</strong>
        <h3>Im warmen Fels</h3>
        <p>Wähle einen Bereich der Überlieferung.</p>
        @foreach ($plan['chapters'] as $key => $chapter)
            <button type="button" data-section="{{ $key }}">
                <span aria-hidden="true">0{{ $loop->iteration }}</span>
                <span>
                    <b>{{ $chapter['name'] }}</b>
                    <strong>{{ $chapter['title'] }}</strong>
                    {{ $chapter['text'] }}
                </span>
            </button>
        @endforeach
    </section>
</div>
