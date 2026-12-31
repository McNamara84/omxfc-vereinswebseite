<x-member-layout title="Zeitleiste">
    @php
        $steps = array_keys($levels);
        $position = array_search($level, $steps, true);
        $persistent = array_intersect_key($params, ['entwurf' => 1, 'liste' => 1]);
        $entry = fn (array $values) => route('zeitleiste.index', $values + $persistent);
        $inMonth = $level === 'monat';
    @endphp
    <section class="zt" aria-label="Zeitleiste des Maddraxiversums"
        x-data="{ step(d) { const links = this.$root.querySelectorAll('[data-step=' + d + ']'); Array.from(links).find(a => a.offsetWidth)?.click() } }">
        <header class="zt-hero">
            <div>
                <p class="zt-kicker">Lesen &amp; Entdecken{{ $draft ? ' · Unveröffentlichter Entwurf' : '' }}</p>
                <h1>Zeitleiste</h1>
            </div>
            <div class="zt-actions">
                <button class="zt-btn" @click="$refs.search.showModal()"><x-mary-icon name="o-magnifying-glass" />Ereignis suchen</button>
                <button class="zt-btn" @click="$refs.period.showModal()"><x-mary-icon name="o-calendar-days" />Zeitraum wählen</button>
            </div>
        </header>
        @if($errors->any())<p class="zt-note" role="alert">{{ $errors->first() }}</p>@endif

        @if($query !== '')
            <div class="zt-toolbar">
                <h2>{{ $total }} Treffer für „{{ $query }}“</h2>
                <a class="zt-btn" href="{{ $entry($params) }}" wire:navigate>Suche schließen <x-mary-icon name="o-x-mark" /></a>
            </div>
        @else
            <div class="zt-toolbar" @keydown.left.prevent="step('prev')" @keydown.right.prevent="step('next')">
                <div class="zt-period">
                    @include('timeline.arrow', ['direction' => 'prev'])
                    <div class="zt-title" role="status" aria-live="polite">
                        <h2>{{ $heading }}</h2>
                        <span>{{ $range }}</span>
                        @if($level === 'epoche')<b>{{ $index + 1 }} / {{ $total }}</b>@endif
                    </div>
                    @include('timeline.arrow', ['direction' => 'next'])
                </div>
                <nav class="zt-zoom" aria-label="Zoomstufe">
                    @if($position > 0)
                        <a class="zt-btn" aria-label="Herauszoomen" href="{{ $entry($zoom[$steps[$position - 1]]) }}" wire:navigate><x-mary-icon name="o-minus" /></a>
                    @else
                        <button class="zt-btn" disabled aria-label="Herauszoomen"><x-mary-icon name="o-minus" /></button>
                    @endif
                    <div class="zt-tabs">
                        @foreach($levels as $key => $name)
                            <a class="zt-btn" @if($level === $key) aria-current="step" @endif href="{{ $entry($zoom[$key]) }}" wire:navigate>{{ $name }}</a>
                        @endforeach
                    </div>
                    <button class="zt-btn zt-compact" @click="$refs.period.showModal()" aria-label="Zeitraum wählen, Stufe {{ $levels[$level] }}">{{ $levels[$level] }} <x-mary-icon name="o-chevron-down" /></button>
                    @if($position < 3)
                        <a class="zt-btn zt-primary" aria-label="Hineinzoomen" href="{{ $entry($zoom[$steps[$position + 1]]) }}" wire:navigate><x-mary-icon name="o-plus" /></a>
                    @else
                        <button class="zt-btn" disabled aria-label="Hineinzoomen"><x-mary-icon name="o-plus" /></button>
                    @endif
                </nav>
            </div>
        @endif

        <div @class(['zt-stage', 'zt-list' => $list])
            @keydown.left.prevent="step('prev')" @keydown.right.prevent="step('next')"
            @keydown.enter.self.prevent="$refs.current?.click()" tabindex="0" role="region" aria-label="Ereignisse">
            <div class="zt-caption">
                <span>{{ $query !== '' ? 'Suche in allen Zeiträumen' : ($level === 'epoche' ? 'Anfang  /  Vorzeit' : $levels[$level]) }}</span>
                <span>{{ $level === 'epoche' && $query === '' ? 'Ende  /  '.$endLabel : $total.' Treffer' }}</span>
            </div>
            @if(!$list)
                @include('timeline.arrow', ['direction' => 'prev'])
                @include('timeline.arrow', ['direction' => 'next'])
            @endif
            @if(count($cards))
                <ol class="zt-track">
                    @foreach($cards as $id => $card)
                        @php($active = $id === $selected)
                        <li @class(['zt-item', 'zt-active' => $active]) id="karte-{{ $id }}"
                            @if($active && request('auswahl') && !$detail && $level === 'epoche' && $query === '')
                                x-init="$nextTick(() => requestAnimationFrame(() => $el.scrollIntoView({block:'nearest'})))"
                            @endif>
                            <a class="zt-paper" href="{{ $entry(['ereignis' => $id, 'auswahl' => $id] + $state) }}"
                                @if($active) x-ref="current" aria-current="true" @endif
                                @keydown.space.prevent="$el.click()">
                                <small>{{ $card['label'] }}<x-mary-icon name="o-arrow-up-right" /></small>
                                <strong>{{ $card['title'] }}</strong>
                                @if($card['world'])<em>{{ $card['world'] }}</em>@endif
                                <span><span>{{ $card['sources'][0] }}{{ count($card['sources']) > 1 ? ' +'.(count($card['sources']) - 1) : '' }}</span> <b>Details</b></span>
                            </a>
                            <span class="zt-pin" aria-hidden="true"></span>
                            <span class="zt-tick" aria-hidden="true">{{ $inMonth ? $card['day'].'.' : ($card['year'] === null ? abs($card['century']).'. Jh.' : ($card['year'] < -999999 ? str_replace([' Jahre v. Chr.', ' v. Chr.'], '', $card['label']) : abs($card['year']))) }}</span>
                        </li>
                    @endforeach
                </ol>
            @else
                <div class="zt-empty">
                    <h2>{{ $query !== '' ? 'Kein Treffer für deine Suche' : ($inMonth ? 'Für diesen Monat ist kein genaues Tagesdatum belegt' : 'Für diesen Zeitraum liegen noch keine Einträge vor') }}</h2>
                    @if($query !== '')
                        <button class="zt-btn" @click="$refs.search.showModal()">Suche ändern</button>
                    @else
                        @if($inMonth)<a class="zt-btn" href="{{ $entry($zoom['jahr']) }}" wire:navigate>Zum Jahr</a>@endif
                        <a class="zt-btn" href="{{ $entry(['stufe' => 'epoche']) }}" wire:navigate>Alle Epochen</a>
                    @endif
                </div>
            @endif
            <div class="zt-footnote">
                <span><b>//</b> Zeitabstände verkürzt · Stand bis {{ $throughYear ?? 'zum 10. Jahrhundert' }}</span>
                <a target="_blank" rel="noopener" href="https://de.maddraxikon.com/index.php?title=Maddraxikon:Jahreskalender">Maddraxikon ↗</a>
            </div>
        </div>

        @if($lastPage > 1)
            <nav class="zt-pagination" aria-label="Weitere Ereignisse">
                @if($page > 1)<a class="zt-btn" href="{{ $entry(['seite' => $page - 1] + $state) }}" wire:navigate>Vorige 10</a>@endif
                <span>Seite {{ $page }} von {{ $lastPage }}</span>
                @if($page < $lastPage)<a class="zt-btn" href="{{ $entry(['seite' => $page + 1] + $state) }}" wire:navigate>Weitere Ereignisse</a>@endif
            </nav>
        @endif
        <nav class="zt-jumps" aria-label="Direkt zu">
            <span>Direkt zu</span>
            @foreach([-3500000000 => 'Vorzeit', -3114 => 'Atlassa', 539 => 'Camlann', 901 => '10. Jahrhundert'] as $target => $label)
                <a class="zt-btn" href="{{ $entry(['stufe' => $target === 901 ? 'jahrhundert' : 'jahr', 'jahr' => $target]) }}" wire:navigate>{{ $label }}</a>
            @endforeach
            @if($throughYear >= 2012)
                <a class="zt-btn" href="{{ $entry(['stufe' => 'jahr', 'jahr' => 2012, 'auswahl' => $impact]) }}{{ $impact ? '#karte-'.$impact : '' }}" wire:navigate>{{ $impact ? 'Einschlag · 2012' : '2012' }}</a>
            @endif
            @if($throughYear >= 2516)
                <a class="zt-btn" href="{{ $entry(['stufe' => 'jahr', 'jahr' => 2516, 'auswahl' => $landing]) }}{{ $landing ? '#karte-'.$landing : '' }}" wire:navigate>{{ $landing ? 'Matt · 2516' : '2516' }}</a>
            @endif
            @if($throughYear >= 2556)
                <a class="zt-btn" href="{{ $entry(['stufe' => 'jahr', 'jahr' => 2556, 'auswahl' => $blackout]) }}{{ $blackout ? '#karte-'.$blackout : '' }}" wire:navigate>{{ $blackout ? 'Blackout · 2556' : '2556' }}</a>
            @endif
            @if($throughYear >= 2557)
                <a class="zt-btn" href="{{ $entry(['stufe' => 'jahr', 'jahr' => 2557]) }}" wire:navigate>2557</a>
            @endif
            @if($query === '')
                <a class="zt-btn" href="{{ $entry(['liste' => (int) !$list] + $state) }}" wire:navigate><x-mary-icon :name="$list ? 'o-clock' : 'o-list-bullet'" />{{ $list ? 'Zeitstrahl' : 'Als Liste öffnen' }}</a>
            @endif
            @if($editor)<a class="zt-btn" href="{{ route('verwaltung.zeitleiste') }}">AG-Prüfung</a>@endif
        </nav>

        <dialog class="zt-dialog" x-ref="search" aria-label="Ereignis suchen">
            <form method="get" action="{{ route('zeitleiste.index') }}">
                <h2>Ereignis suchen</h2>
                @foreach($params as $field => $value)<input type="hidden" name="{{ $field }}" value="{{ $value }}">@endforeach
                <label>Titel, Figur, Ort oder Heft in allen Zeiträumen
                    <input type="search" name="q" value="{{ $query }}" placeholder="z. B. Gilam’esh oder MX 178" required maxlength="120" autofocus>
                </label>
                <div class="zt-actions">
                    <button class="zt-btn zt-primary">Suchen</button>
                    <button type="button" class="zt-btn" @click="$refs.search.close()">Abbrechen</button>
                </div>
            </form>
        </dialog>
        <dialog class="zt-dialog" x-ref="period" aria-label="Zeitraum wählen">
            <form method="get" action="{{ route('zeitleiste.index') }}" x-data="{ stufe: '{{ $level === 'epoche' ? 'jahrhundert' : $level }}' }">
                <h2>Zeitraum wählen</h2>
                @foreach($persistent as $field => $value)<input type="hidden" name="{{ $field }}" value="{{ $value }}">@endforeach
                <label>Jahr von −3500000000 bis {{ $lastYear }}
                    <input type="number" name="jahr" min="-3500000000" max="{{ $lastYear }}" required value="{{ min($params['jahr'], $lastYear) }}" autofocus>
                </label>
                <p>Für Jahre vor Christus ein Minus voranstellen. Ein Jahr null gibt es nicht.</p>
                <label>Zoomstufe
                    <select name="stufe" x-model="stufe">
                        @foreach(array_slice($levels, 1) as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                    </select>
                </label>
                <label x-show="stufe === 'monat'">Monat
                    <select name="monat" :disabled="stufe !== 'monat'">
                        @foreach($months as $key => $label)<option value="{{ $key }}" @selected($month === $key)>{{ $label }}</option>@endforeach
                    </select>
                </label>
                <div class="zt-actions">
                    <button class="zt-btn zt-primary">Zeitraum öffnen</button>
                    <button type="button" class="zt-btn" @click="$refs.period.close()">Abbrechen</button>
                </div>
            </form>
        </dialog>
        @if($event)
            @php($returnUrl = $entry($state).'#karte-'.$detail)
            <dialog class="zt-dialog zt-detail" aria-labelledby="zt-detail-title" x-init="$el.showModal()" @cancel.prevent="window.location.replace(@js($returnUrl))">
                <a class="zt-btn" href="{{ $returnUrl }}" autofocus><x-mary-icon name="o-x-mark" /> Schließen</a>
                <p class="zt-kicker">{{ $event['label'] }}</p>
                <h2 id="zt-detail-title">{{ $event['title'] }}</h2>
                @if($event['world'])<b>Alternative Zeitlinie · {{ $event['world'] }}</b>@endif
                @if(isset($event['region']))<h3>{{ $event['region'] }}</h3>@endif
                @if($event['section'] && !str_contains($event['label'], $event['section']) && !$event['day'])<h3>{{ $event['section'] }}</h3>@endif
                <p>{{ $event['text'] }}</p>
                <p><b>{{ $event['sources'] === ['Maddraxikon'] ? 'Im Maddraxikon ohne Heftangabe' : 'Belegt in '.implode(', ', $event['sources']) }}</b></p>
                <div class="zt-actions">
                    <a class="zt-btn" href="{{ $entry(['stufe' => 'jahrhundert', 'jahr' => \App\Services\Timeline\TimelineWindow::anchor($event), 'auswahl' => $detail]) }}">Zum Jahrhundert</a>
                    @if($event['year'])<a class="zt-btn" href="{{ $entry(['stufe' => 'jahr', 'jahr' => $event['year'], 'auswahl' => $detail]) }}">Zum Jahr</a>@endif
                    @if($event['day'])<a class="zt-btn" href="{{ $entry(['stufe' => 'monat', 'jahr' => $event['year'], 'monat' => $event['month'], 'auswahl' => $detail]) }}">Zum Monat</a>@endif
                </div>
                <p class="zt-muted">Maddraxikon · <a href="https://de.maddraxikon.com/index.php?oldid={{ $source['revision'] }}" target="_blank" rel="noopener">{{ $source['title'] }} ↗</a>
                    · <a href="https://de.maddraxikon.com/index.php?title={{ rawurlencode($source['title']) }}&amp;action=history" target="_blank" rel="noopener">Mitwirkende</a>
                    · Text redaktionell bearbeitet unter <a href="https://creativecommons.org/licenses/by/4.0/deed.de">CC BY 4.0</a></p>
            </dialog>
        @endif
    </section>
</x-member-layout>
