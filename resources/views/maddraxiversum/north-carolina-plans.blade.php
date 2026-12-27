{{-- Die Pläne sind nur Teil der autorisierten Kartenantwort. --}}
<div data-plan-profile hidden class="nc-plans">
    @foreach ($plan['sections'] as $key => $sheet)
        @continue(!isset($sheet['drawing']))
        @php
            $drawing = $sheet['drawing'];
            $artwork = base64_encode(file_get_contents(resource_path("maps/maddraxiversum/north-carolina/{$key}.svg")));
        @endphp
        <section data-plan-diagram="{{ $key }}" hidden aria-label="{{ $drawing['title'] }}">
            <div class="nc-title">
                <div>
                    <p>{{ $sheet['group'] }} &nbsp; / &nbsp; {{ $sheet['year'] ?? '2556' }}</p>
                    <h3>{{ $drawing['title'] }}</h3>
                </div>
                <span>Schema &nbsp; / &nbsp; Ohne Maßstab</span>
            </div>
            <div class="nc-schematic">
                <div class="nc-figure" aria-hidden="true">
                    <img alt="" src="data:image/svg+xml;base64,{{ $artwork }}"
                         style="width: {{ $drawing['width'] / 11.52 }}cqw; height: {{ $drawing['height'] / 11.52 }}cqw">
                    @foreach ($sheet['labels'] ?? [] as $label)
                        <span class="nc-{{ $label['kind'] }}"
                              style="left: {{ ($label['x'] + 36) / 11.52 }}%; top: {{ $label['y'] / 11.52 }}cqw; font-size: {{ $label['size'] / 11.52 }}cqw">{{ $label['name'] }}</span>
                    @endforeach
                </div>
                <div class="nc-legend">
                    @foreach ($sheet['points'] as $point)
                        @php($site = $plan['sites'][$point['site']])
                        <button type="button" data-site="{{ $point['site'] }}" aria-description="{{ $point['direction'] }}"
                                aria-label="{{ $point['number'] }} · {{ $site['title'] }}">
                            <span class="nc-pin" style="left: {{ ($point['x'] + (1152 - $drawing['width']) / 2) / 11.52 }}%; top: {{ ($point['y'] + (535 - $drawing['height']) / 2) / 11.52 }}cqw">{{ $point['number'] }}</span>
                            <b>{{ $point['number'] }}</b>{{ $site['title'] }}
                        </button>
                    @endforeach
                </div>
            </div>
            <div class="nc-detail">
                <button type="button" data-plan-reset>Übersicht</button>
                <p data-plan-caption>{{ $drawing['hint'] }}</p>
            </div>
        </section>
    @endforeach
</div>
