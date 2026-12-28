<div data-plan-profile hidden class="nm-profile">
    @foreach ($plan['sections'] as $id => $section)
        @continue(!isset($section['diagram']))
        @php($diagram = $section['diagram'])
        <section data-plan-diagram="{{ $id }}" aria-label="{{ $diagram['title'] }}" hidden
                 class="{{ $id === 'felsplan' ? 'nm-sipapu' : 'nm-eden' }}">
            <div class="nm-title">
                <p>{{ $diagram['eyebrow'] }} / Schematische Ansicht</p>
                <h3>{{ $diagram['title'] }}</h3>
                <span>{{ $diagram['context'] }}</span>
            </div>
            <ol>
                @foreach ($diagram['rows'] as $row)
                    <li class="nm-level">
                        <h4>
                            <span aria-hidden="true">0{{ $loop->iteration }}</span>
                            @isset($row['section'])
                                <button type="button" data-section="{{ $row['section'] }}">{{ $row['name'] }}</button>
                            @else
                                {{ $row['name'] }}
                            @endisset
                        </h4>
                        <ul>
                            @foreach ($row['cells'] as $cell)
                                <li>
                                    @isset($cell['section'])
                                        <button type="button" data-section="{{ $cell['section'] }}">
                                            {{ $cell['title'] }}<small>{{ $cell['caption'] }}</small>
                                        </button>
                                    @else
                                        <span>{{ $cell['title'] }}<small>{{ $cell['caption'] }}</small></span>
                                    @endisset
                                </li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ol>
            <p class="nm-legend">{{ $diagram['legend'] }}</p>
        </section>
    @endforeach
</div>
