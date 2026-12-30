<x-member-layout title="Zeitleiste prüfen">
    <section class="zt zt-review">
        <p class="zt-kicker">AG Maddraxikon · Stand bis Band 703</p>
        <h1>Zeitleiste prüfen</h1>
        @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
        @if(session('timeline'))<p role="status">{{ session('timeline') }}</p>@endif
        <p>Ausgabe {{ $edition->id }} vom {{ \Illuminate\Support\Carbon::parse($edition->created_at)->format('d.m.Y, H:i') }} Uhr · {{ count($draft['pages']) }} Artikel · {{ count($draft['events']) }} Ereignisse</p>
        <details>
            <summary>{{ count($gaps) }} Zeitartikel ohne Inhalt im Import</summary>
            <ul>@foreach($gaps as $gap)<li>{{ $gap }}</li>@endforeach</ul>
        </details>
        @if($edition->status === 'pending')
            <p>{{ count($changes) }} neue oder geänderte Einträge · {{ count($removed) }} entfallen. Geänderte Quelltexte erscheinen als Entfernung und neuer Vorschlag. Prüfe beides vor der Freigabe.</p>
            <div class="zt-actions">
                <a class="zt-btn zt-primary" href="{{ route('zeitleiste.index', ['entwurf' => 1]) }}">Entwurf öffnen</a>
                <a class="zt-btn" href="{{ route('verwaltung.zeitleiste', ['changes' => (int) !request()->boolean('changes')]) }}">{{ request()->boolean('changes') ? 'Alle anzeigen' : 'Nur Änderungen' }}</a>
                @if($withoutIssue)
                    <a class="zt-btn" href="{{ route('verwaltung.zeitleiste', ['ohne_heft' => (int) !request()->boolean('ohne_heft')]) }}">{{ request()->boolean('ohne_heft') ? 'Alle anzeigen' : count($withoutIssue).' ohne Heftangabe' }}</a>
                @endif
            </div>
            @if($removed)
                <details>
                    <summary>Entfallene Einträge prüfen</summary>
                    @foreach($removed as $item)
                        <p><b>{{ $item['label'] }} · {{ $item['title'] }}</b><br>{{ $item['text'] }} · {{ implode(', ', $item['sources']) }}</p>
                    @endforeach
                </details>
            @endif
            @foreach($rows as $id => $item)
                <details id="review-{{ $id }}" @if(request('item') === $id) open @endif>
                    <summary>{{ $item['label'] }} · {{ $item['title'] }} {{ isset($changes[$id]) ? ' · neu/geändert' : '' }}{{ $item['preview'] ? ' · öffentlich' : '' }}{{ $item['level'] === 1 ? ' · Meilenstein' : '' }}</summary>
                    @if(isset($current['events'][$id]) && isset($changes[$id]))
                        @php($old = $current['events'][$id])
                        <p>Bislang {{ $old['label'] }} · {{ $old['title'] }} · Stufe {{ $old['level'] }} · {{ implode(', ', $old['sources']) }} · {{ $old['preview'] ? 'mit Vorschau' : 'intern' }}</p>
                    @endif
                    @if($item['world'])<b>Alternative Zeitlinie · {{ $item['world'] }}</b>@endif
                    @if(isset($item['region']))<b>{{ $item['region'] }}</b>@endif
                    <p>{{ $item['text'] }}</p>
                    <p>{{ implode(', ', $item['sources']) }} · <a target="_blank" rel="noopener" href="https://de.maddraxikon.com/index.php?oldid={{ $draft['pages'][$item['page']]['revision'] }}">Quellfassung ↗</a></p>
                    <form method="post" action="{{ route('verwaltung.zeitleiste.decide', ['item' => $id] + request()->only('page', 'changes', 'ohne_heft')) }}">
                        @csrf
                        <input type="hidden" name="edition" value="{{ $edition->id }}">
                        <input type="hidden" name="version" value="{{ $edition->version }}">
                        <input type="hidden" name="event" value="{{ $id }}">
                        <label>Kartentitel <input name="title" value="{{ $item['title'] }}" required maxlength="85"></label>
                        <label>Sichtbar ab
                            <select name="level">
                                @foreach([1 => 'Epochen', 2 => 'Jahrhunderte', 3 => 'Jahre', 4 => 'Monate'] as $key => $label)
                                    <option value="{{ $key }}" @selected($item['level'] === $key) @disabled(($key === 3 && !$item['year']) || ($key === 4 && !$item['day']))>{{ $label }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label><input type="checkbox" name="preview" value="1" @checked($item['preview'])> Als öffentliche Vorschau zeigen</label>
                        <button class="zt-btn" name="action" value="edit">Karte speichern</button>
                    </form>
                </details>
            @endforeach
            <nav class="zt-actions" aria-label="Prüfliste">
                @if($page > 1)<a class="zt-btn" href="{{ request()->fullUrlWithQuery(['page' => $page - 1]) }}">Zurück</a>@endif
                <span>Seite {{ $page }} von {{ max(1, $lastPage) }}</span>
                @if($page < $lastPage)<a class="zt-btn" href="{{ request()->fullUrlWithQuery(['page' => $page + 1]) }}">Weiter</a>@endif
            </nav>
            <form method="post" class="zt-box" action="{{ route('verwaltung.zeitleiste.decide') }}">
                @csrf
                <input type="hidden" name="edition" value="{{ $edition->id }}">
                <input type="hidden" name="version" value="{{ $edition->version }}">
                <h2>Gesamte Ausgabe entscheiden</h2>
                <p>{{ count(array_filter($draft['events'], fn ($row) => $row['level'] === 1)) }} von 10 Meilensteinen · {{ count(array_filter($draft['events'], fn ($row) => $row['preview'])) }} von höchstens 3 öffentlichen Vorschaukarten</p>
                <label>Interne Anmerkung, bei Ablehnung erforderlich<textarea name="reason" maxlength="1000"></textarea></label>
                @if($removed)<label><input type="checkbox" name="removals" value="1"> Ich bestätige die {{ count($removed) }} Entfernungen.</label>@endif
                <label><input type="checkbox" value="1" name="approve"> Ich habe alle Seiten und die öffentliche Vorschau geprüft.</label>
                <div class="zt-actions">
                    <button class="zt-btn zt-primary" name="action" value="publish">Ausgabe veröffentlichen</button>
                    <button class="zt-btn" name="action" value="reject">Ablehnen</button>
                </div>
            </form>
        @else
            <p>{{ $edition->status === 'published' ? 'Freigegeben' : 'Abgelehnt' }} am {{ $edition->reviewed_at }}. {{ $edition->reason }}</p>
            <a class="zt-btn" href="{{ route('zeitleiste.index') }}">Zur Zeitleiste</a>
        @endif
    </section>
</x-member-layout>
