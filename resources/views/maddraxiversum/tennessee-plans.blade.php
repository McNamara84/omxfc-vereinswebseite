{{-- Die Zeichnungen bleiben zusammen mit dem Ortsatlas in der privaten Kartenantwort. --}}
@php
    $drawing = static fn (string $file): string => 'data:image/svg+xml;base64,'.base64_encode(
        file_get_contents(resource_path("maps/maddraxiversum/tennessee/{$file}.svg"))
    );
@endphp
<div data-plan-profile hidden class="tn-plans"
     style="--tn-pin: url('{{ $drawing('nummer') }}'); --tn-history: url('{{ $drawing('nummer-alt') }}')">
    @foreach ($plan['sections'] as $key => $sheet)
        @continue(!isset($sheet['drawing']))
        <section data-plan-diagram="{{ $key }}" hidden aria-label="{{ $sheet['drawing']['title'] }}">
            <div class="tn-drawing-title">
                <p>{{ $sheet['group'] }} &nbsp; / &nbsp; {{ $sheet['year'] ?? '2556' }}</p>
                <h3>{{ $sheet['drawing']['title'] }}</h3>
                <span>Schematisch · Ohne Maßstab</span>
            </div>
            <div class="tn-sketch">
                <div class="tn-art" aria-hidden="true">
                    @foreach ($sheet['drawing']['layers'] as $layer)
                        <img src="{{ $drawing($layer) }}" alt="">
                    @endforeach
                    @if ($key === 'bruecken')
                        {{-- Drei Hüttenringe mit vier freien Zugängen zum Kirchplatz im Jahr 2517. --}}
                        @foreach ([192 => 8, 220 => 10, 246 => 12] as $radius => $count)
                            @for ($quarter = 0; $quarter < 4; $quarter++)
                                @for ($i = 0; $i < $count; $i++)
                                    @php
                                        $angle = M_PI_4 + $quarter * M_PI_2 + .065 + ($i + .5) / $count * (M_PI_2 - .13);
                                        $distance = $radius + sin($i * 3.6 + $quarter) * 2;
                                        $left = 557 + cos($angle) * $distance;
                                        $top = 404 + sin($angle) * $distance;
                                    @endphp
                                    <i class="tn-hut tn-hut-{{ $i % 3 }}" style="left: {{ $left / 11.52 }}%; top: {{ $top / 11.52 }}cqw; height: {{ ($i % 2 ? 12 : 14) / 11.52 }}cqw"></i>
                                @endfor
                            @endfor
                        @endforeach
                    @endif
                    @foreach ($sheet['labels'] as $label)
                        <span style="left: {{ $label['x'] / 11.52 }}%; top: {{ $label['y'] / 11.52 }}cqw; rotate: {{ $label['angle'] ?? 0 }}deg">{{ $label['name'] }}</span>
                    @endforeach
                </div>
                @foreach ($sheet['points'] as $point)
                    @php($site = $plan['sites'][$point['site']])
                    <button type="button" data-site="{{ $point['site'] }}"
                            @class(['tn-stop', 'tn-history' => isset($point['historical'])])
                            aria-label="{{ $point['number'] }} · {{ $site['title'] }}"
                            aria-description="{{ $point['direction'] }}">
                        <span class="tn-number" style="left: {{ $point['x'] / 11.52 }}%; top: {{ $point['y'] / 11.52 }}cqw">{{ $point['number'] }}</span>
                        <strong><b>{{ $point['number'] }}</b>{{ $site['title'] }}</strong>
                        <span>{{ $site['description'] }}</span>
                    </button>
                @endforeach
            </div>
            <p class="tn-reference">{{ $sheet['note'] }} &nbsp; / &nbsp; Wähle eine Nummer, um das Ortsblatt zu öffnen.</p>
        </section>
    @endforeach
</div>
