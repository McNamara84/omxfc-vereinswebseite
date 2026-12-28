@foreach ($plan['sections'] as $id => $section)
    @isset($section['openSchema'])
        <button type="button" class="ca-open" data-plan-for="{{ $id }}" data-section="{{ $section['openSchema'] }}" hidden>
            Detailplan öffnen
        </button>
    @endisset
    @isset($section['schema'])
        @php($schema = $section['schema'])
        <section class="ca-schema" data-plan-for="{{ $id }}" aria-label="{{ $schema['title'] }}" hidden>
            <div class="ca-panel">
                <div class="ca-heading">
                    <div>
                        <p>{{ $schema['label'] }} &nbsp; / &nbsp; SCHEMA</p>
                        <h3>{{ $schema['title'] }}</h3>
                    </div>
                    <button type="button" data-section="{{ $schema['back'] }}" aria-label="Detailplan {{ $schema['title'] }} schließen">Plan schließen</button>
                </div>
                @foreach ($schema['rows'] as $row)
                    <div class="ca-row">
                        <h4><span>{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }} &nbsp; /</span>{{ $row['name'] }}</h4>
                        @foreach ($row['entries'] as $entry)
                            @isset($entry['section'])
                                <button type="button" data-section="{{ $entry['section'] }}">
                                    <strong>{{ $entry['title'] }}</strong>{{ $entry['description'] }}
                                </button>
                            @else
                                <a href="{{ $entry['url'] }}" target="_blank" rel="noopener">
                                    <strong>{{ $entry['title'] }}</strong>{{ $entry['description'] }}
                                </a>
                            @endisset
                        @endforeach
                    </div>
                @endforeach
                <p>Schematische Anordnung ohne Maßstab. Wähle einen Eintrag für die zugehörige Ansicht oder Wiki-Quelle.</p>
            </div>
        </section>
    @endisset
@endforeach
