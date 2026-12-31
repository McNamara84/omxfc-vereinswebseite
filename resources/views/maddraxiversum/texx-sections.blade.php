<div data-plan-profile hidden class="texx-sections">
    @foreach ($plan['sections'] as $key => $sheet)
        @continue(!isset($sheet['drawing']))
        @php($drawing = $sheet['drawing'])
        <section data-plan-diagram="{{ $key }}" hidden aria-label="{{ $drawing['title'] }}">
            <div class="texx-heading">
                <p>{{ $sheet['group'] }} &nbsp; / &nbsp; {{ $sheet['year'] }}</p>
                <h3>{{ $drawing['title'] }}</h3>
            </div>
            <div class="texx-cutaway">
                <img alt="" width="460" height="513" loading="lazy"
                     src="{{ route('maddraxiversum.region-plan-drawing', [$atlas, $key]).$reviewQuery }}">
                <div class="texx-levels">
                    @foreach ($sheet['points'] as $point)
                        @php($site = $plan['sites'][$point['site']])
                        <button type="button" data-site="{{ $point['site'] }}">
                            <span>{{ $point['number'] }}</span>
                            <strong>{{ $site['title'] }}</strong>
                            {{ $site['description'] }}
                        </button>
                    @endforeach
                </div>
            </div>
            <div class="texx-caption">
                <button type="button" data-plan-reset>Übersicht</button>
                <p data-plan-caption>{{ $drawing['hint'] }}</p>
            </div>
        </section>
    @endforeach
</div>
