<section class="toris armystan" data-plan-profile hidden aria-label="Bunkerschnitt durch Armystan">
    <p>Armystan &nbsp; / &nbsp; MX 39 &nbsp; / &nbsp; Schnitt</p>
    <h3>Vom Nebelreich in die Grotte</h3>
    <p>Wähle eine Ebene, um das Ortsblatt zu öffnen.</p>
    <div class="toris-layers">
        <div class="toris-section">
            <img data-plan-surface="armystan" alt="">
            <div class="armystan-rooms" aria-hidden="true">
                <span>Roter Salon</span><span>Rechner</span>
            </div>
            <div class="armystan-cavern" aria-hidden="true">
                <span>gut 30 m</span><span>Gras und Bäume</span><span>Teich</span>
            </div>
            <div class="armystan-shaft" aria-hidden="true"><span>Flaschenzug</span></div>
            @foreach ($profile['points'] as $point)
                <button type="button" class="toris-number" data-site="{{ $point['site'] }}"
                        aria-label="{{ $point['number'] }} · {{ $plan['sites'][$point['site']]['name'] }}"
                        aria-description="{{ $point['direction'] }}">{{ $point['number'] }}</button>
            @endforeach
        </div>
        <div class="toris-key">
            @foreach ($profile['points'] as $point)
                <button type="button" data-site="{{ $point['site'] }}" aria-description="{{ $point['direction'] }}">
                    <span>{{ $point['number'] }}</span>
                    <strong>{{ $plan['sites'][$point['site']]['name'] }}</strong>
                    <small>{{ $point['subtitle'] }}</small>
                </button>
            @endforeach
        </div>
    </div>
    <p>Die Höhenangabe gilt für die Grotte. Die Lage der Räume zueinander ist schematisch.</p>
</section>
