<x-app-layout title="Termine – Offizieller MADDRAX Fanclub e. V." description="Der öffentliche Kalender des Offiziellen MADDRAX Fanclub e. V.">
    <x-einschlag.banner title="Termine" art="termine">
        Vom Online-Stammtisch bis zum Fantreffen. Hier findest du die Termine der Arbeitsgruppen und alle öffentlichen Veranstaltungen des Vereins.
    </x-einschlag.banner>
    <section class="mx-frame mx-story mx-calendar">
        <div class="mx-heading">
            <h2 class="mx-title">Vereinskalender</h2>
            <a class="mx-cta" href="{{ $calendarLink }}" target="_blank" rel="noopener noreferrer">
                In Google Kalender öffnen <img alt="" src="{{ asset('images/einschlag/icons/external.svg') }}">
            </a>
        </div>
        <p class="mb-6 max-w-3xl leading-relaxed">
            Die nächsten sechs Monate in Berliner Zeit. Erst wenn du den externen Link öffnest, verbindet sich dein Browser mit Google.
            <a class="link link-primary" href="{{ route('datenschutz') }}#termine">Mehr zum Datenschutz</a>
        </p>

        @if (! $updated)
            <p class="border-l-4 border-primary pl-4">Die Terminliste ist derzeit nicht verfügbar. Über „In Google Kalender öffnen“ kannst du die Termine direkt bei Google ansehen.</p>
        @else
            <p class="mb-4 text-sm {{ $stale ? 'text-warning' : 'text-base-content/75' }}">
                @if ($stale) Die Liste ist möglicherweise veraltet. @endif
                Zuletzt aktualisiert am <time datetime="{{ $updated->toAtomString() }}">{{ $updated->format('d.m.Y') }} um {{ $updated->format('H:i') }} Uhr</time>.
            </p>
            @forelse ($months as $month => $events)
                <details class="mx-agenda" @if ($loop->first) open @endif>
                    <summary>{{ $month }} <span>{{ $events->count() }} {{ $events->count() === 1 ? 'Termin' : 'Termine' }}</span></summary>
                    <ol>
                        @foreach ($events as $event)
                            @php($start = $event['start'])
                            @php($end = $event['end'])
                            <li>
                                <div>
                                    <time datetime="{{ $event['allDay'] ? $start->toDateString() : $start->toAtomString() }}">{{ $start->translatedFormat('l, d.m.Y') }}</time>
                                    @if ($event['allDay'])
                                        @if (! $start->isSameDay($end))
                                            bis <time datetime="{{ $end->toDateString() }}">{{ $end->format('d.m.Y') }}</time>
                                        @endif
                                        <span class="block">Ganztägig</span>
                                    @else
                                        <span class="block">
                                            {{ $start->format('H:i') }}
                                            @if ($end->greaterThan($start))
                                                bis <time datetime="{{ $end->toAtomString() }}">{{ $end->format($start->isSameDay($end) ? 'H:i' : 'd.m.Y, H:i') }}</time>
                                            @endif
                                            Uhr
                                        </span>
                                    @endif
                                </div>
                                <div>
                                    <h3>{{ $event['title'] }}</h3>
                                    @if ($event['location'] !== '')
                                        <p>{{ $event['location'] }}</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </details>
            @empty
                <p>Für die nächsten sechs Monate sind aktuell keine öffentlichen Termine eingetragen.</p>
            @endforelse
        @endif
    </section>
    <x-einschlag.more />
</x-app-layout>
