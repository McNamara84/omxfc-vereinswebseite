<section class="toris" data-plan-profile hidden aria-label="Querschnitt durch den Ok’cho’bee-See">
    <p>Tor’is &nbsp; / &nbsp; MX 295 &nbsp; · &nbsp; Schema ohne Maßstab</p>
    <h3>Vom Ufer in die Tiefe</h3>
    <p>Wähle eine der vier Ebenen, um die zugehörige Stelle im Ortsblatt zu lesen.</p>
    <div class="toris-layers">
        <div class="toris-section">
            <span class="toris-water" aria-hidden="true"></span>
            <span class="toris-bed" aria-hidden="true"></span>
            <span class="toris-cave" aria-hidden="true"></span>
            <span class="toris-shaft" aria-hidden="true"></span>
            <span class="toris-shaft" aria-hidden="true"></span>
            <span class="toris-name">Ok’cho’bee-See · über 50 km</span>
            @foreach ($profile['points'] as $point)
                <button type="button" class="toris-number" data-site="{{ $point['site'] }}"
                        aria-label="{{ $point['number'] }} · {{ $plan['sites'][$point['site']]['name'] }}"
                        aria-description="{{ $point['direction'] }}">{{ $point['number'] }}</button>
            @endforeach
            <button type="button" class="toris-city" data-site="tor-is" aria-label="Tor’is">
                <span class="place-symbol place-hydrit" aria-hidden="true"></span>
                <span class="toris-name">Tor’is</span>
            </button>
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
    <p>Die Tiefenfolge ist belegt. Zahl und Anordnung der Zugänge sowie die Wassertiefe sind offen.</p>
    <p>26,94945° N &nbsp; / &nbsp; 80,78872° W &nbsp; · &nbsp; Bezugspunkt der Stadt</p>
</section>
