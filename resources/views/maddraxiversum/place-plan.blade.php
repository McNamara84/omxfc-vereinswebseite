<dialog class="place-plan" data-place-plan="{{ $place['name'] }}" aria-label="Ortsplan von {{ $place['name'] }}">
    <header>
        <div>
            <p>{{ $place['name'] }} · {{ $place['source'] }}</p>
            <h2>{{ $place['plan']['title'] }}</h2>
        </div>
        <form method="dialog"><button type="submit" aria-label="Ortsplan schließen" autofocus>×</button></form>
    </header>
    <figure>
        <div class="place-plan-map">
            <img alt="">
            <svg viewBox="0 0 256 172" aria-hidden="true">
                @foreach ($place['plan']['landmarks'] as [$name, $x, $y, $tx, $ty])
                    <line x1="{{ $x }}" y1="{{ $y }}" x2="{{ $tx }}" y2="{{ $ty }}" />
                    <circle cx="{{ $x }}" cy="{{ $y }}" r="1.1" />
                    <text x="{{ $tx }}" y="{{ $ty }}">{{ $loop->iteration }}</text>
                @endforeach
            </svg>
        </div>
        <ol>
            @foreach ($place['plan']['landmarks'] as [$name, $x, $y, $tx, $ty])
                <li style="left: {{ $tx / 256 * 100 }}%; top: {{ $ty / 172 * 100 }}%" @class(['from-left' => $tx < $x])>{{ $name }}</li>
            @endforeach
        </ol>
        <figcaption>Die Lage der Bauwerke ist angenähert. Die drei runden Zeichen öffnen die Ortsblätter.</figcaption>
    </figure>
</dialog>
