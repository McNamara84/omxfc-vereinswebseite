<x-member-layout>
    <x-member-page class="mx-statistics space-y-6">
        <x-ui.page-header
            title="Verwaltungsstatistik"
            eyebrow="Admin-Statistiken"
            description="Aufrufe angemeldeter Personen nach Seitenbereich, Zeit und Gerät. Mehrere Besuche zählen mehrfach."
        />

        <nav class="mx-jumps" aria-label="In der Statistik">
            <a href="#aktivitaet">Aktivität</a>
            <a href="#aufrufe">Seitenaufrufe</a>
            <a href="#browser">Browser und Geräte</a>
            <a href="#zeiten">Uhrzeit und Wochentag</a>
        </nav>

        <x-ui.panel title="Überblick">
        <div class="mx-stat-summary">
            {{-- Startseiten-Aufrufe --}}
            <section aria-labelledby="homepage-visits-heading">
                <x-stat
                    title="Aufrufe der Startseite"
                    :value="number_format($homepageVisits, 0, ',', '.')"
                    description="Gesamtzugriffe auf /"
                    icon="o-home"
                >
                    <x-slot:title>
                        <span id="homepage-visits-heading">Aufrufe der Startseite</span>
                    </x-slot:title>
                </x-stat>
            </section>

            {{-- Aufrufe heute --}}
            @php($trendPositive = $dailyVisits['trend'] > 0)
            @php($trendNegative = $dailyVisits['trend'] < 0)
            <x-stat
                title="Aufrufe heute"
                :value="number_format($dailyVisits['today'], 0, ',', '.')"
                description="Seitenaufrufe heute"
                icon="o-eye"
                :color="$trendPositive ? 'text-success' : ($trendNegative ? 'text-error' : '')"
            >
                <x-slot:actions>
                    @if($trendPositive)
                        <x-badge value="+{{ abs($dailyVisits['trend']) }}" class="badge-success badge-sm" icon="o-arrow-trending-up" />
                    @elseif($trendNegative)
                        <x-badge value="-{{ abs($dailyVisits['trend']) }}" class="badge-error badge-sm" icon="o-arrow-trending-down" />
                    @else
                        <x-badge value="±0" class="badge-ghost badge-sm" icon="o-minus" />
                    @endif
                </x-slot:actions>
            </x-stat>

            {{-- 7-Tage-Durchschnitt --}}
            <x-stat
                title="7-Tage-Schnitt"
                :value="number_format($dailyVisits['seven_day_average'], 1, ',', '.')"
                description="Aufrufe pro Tag"
                icon="o-chart-bar"
            />

            {{-- Gestern --}}
            <x-stat
                title="Gestern"
                :value="number_format($dailyVisits['yesterday'], 0, ',', '.')"
                description="Seitenaufrufe gestern"
                icon="o-calendar"
            />
        </div>
        </x-ui.panel>

        @php($recentDailyVisits = $dailyVisits['series'])
        @php($recentDailyMax = max($recentDailyVisits->max('total'), 1))
        <x-ui.panel id="aktivitaet" title="Seitenaufrufe in den letzten sieben Tagen">
            <div class="flex items-end justify-between gap-1 h-32">
                @foreach ($recentDailyVisits as $entry)
                    @php($barHeight = $recentDailyMax > 0 ? (int) round(($entry['total'] / $recentDailyMax) * 100) : 0)
                    @php($dayLabel = \Carbon\Carbon::parse($entry['date'])->locale('de')->translatedFormat('D'))
                    <div class="flex h-full flex-1 flex-col items-center text-xs">
                        <span class="sr-only">{{ \Carbon\Carbon::parse($entry['date'])->format('d.m.Y') }}</span>
                        <strong>{{ $entry['total'] }}</strong>
                        <span class="flex h-full w-full items-end">
                            <span
                                class="w-full rounded-t-md {{ $entry['total'] === 0 ? 'bg-base-300' : 'bg-primary' }}"
                                style="height: {{ $entry['total'] === 0 ? '4px' : max($barHeight, 12) . '%' }}"
                            ></span>
                        </span>
                        <span aria-hidden="true" class="mt-1 block text-xs uppercase tracking-wide">{{ $dayLabel }}</span>
                    </div>
                @endforeach
            </div>
        </x-ui.panel>

        {{-- Seitenaufrufe nach Seitenbereich --}}
        @php($hasRouteData = $visitData->isNotEmpty())
        <section id="aufrufe" aria-labelledby="route-visits-heading">
        <x-ui.panel class="mb-8">
            <x-slot:header>
                <div class="space-y-2">
                    <h2 id="route-visits-heading" class="font-display text-2xl font-semibold tracking-tight text-base-content">Seitenaufrufe nach Seitenbereich</h2>
                    <p class="max-w-3xl text-sm leading-relaxed text-base-content/72">Die Startseite wird separat angezeigt. Frühere Zähler umfassen auch technische Anfragen. Seit der Umstellung zählen nur erfolgreiche HTML-Seitenaufrufe.</p>
                </div>
            </x-slot:header>
            @if(! $hasRouteData)
                <x-alert icon="o-information-circle" class="alert-info mb-4">
                    Noch keine Seitenaufrufe außerhalb der Startseite erfasst.
                </x-alert>
            @endif
            <div data-chart-wrapper>
                <canvas
                    id="visitsChart"
                    class="h-80 w-full {{ $hasRouteData ? '' : 'opacity-50' }}"
                    role="img"
                    aria-label="Balkendiagramm der Seitenaufrufe nach Seitenbereich"
                    aria-hidden="{{ $hasRouteData ? 'false' : 'true' }}"
                ></canvas>
            </div>
            @if ($hasRouteData)
                <details class="mt-4">
                    <summary class="cursor-pointer font-semibold text-primary">Seitenaufrufe als Liste</summary>
                    <dl class="mt-2 divide-y divide-base-300">
                        @foreach ($visitData as $row)
                            <div class="flex justify-between gap-3 py-2">
                                <dt>{{ $row['path'] }}</dt>
                                <dd>{{ number_format($row['total'], 0, ',', '.') }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </details>
            @endif
        </x-ui.panel>
        </section>

        <x-ui.panel id="browser" title="Browser und Geräte" description="Seitenaufrufe seit der Umstellung auf zusammengefasste Zähler." class="mb-8">
            <div class="grid grid-cols-1 gap-10 xl:grid-cols-3">
                @foreach ([
                    ['browserUsageChart', 'Browser', $browserUsageByBrowser],
                    ['browserFamilyChart', 'Browser-Familien', $browserUsageByFamily],
                    ['deviceUsageChart', 'Geräteklassen', $deviceUsage],
                ] as [$chartId, $title, $entries])
                    <div class="flex flex-col items-center">
                        <h3 class="text-lg font-semibold mb-4">{{ $title }}</h3>
                        @if ($entries->isNotEmpty())
                            <div data-chart-wrapper class="w-full max-w-xl">
                                <canvas id="{{ $chartId }}" class="h-72 w-full" role="img" aria-label="Seitenaufrufe nach {{ $title }}"></canvas>
                            </div>
                            @php($total = $entries->sum('value'))
                            <dl class="mt-4 w-full space-y-2">
                                @foreach ($entries as $entry)
                                    <div class="flex items-center justify-between gap-2 rounded-lg bg-base-200 px-3 py-2">
                                        <dt>{{ $entry['label'] }}</dt>
                                        <dd>{{ number_format($entry['value'], 0, ',', '.') }}
                                            <span class="badge badge-ghost badge-sm">{{ round($entry['value'] * 100 / $total) }} %</span>
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        @else
                            <p>Noch keine Aufrufe erfasst.</p>
                        @endif
                    </div>
                @endforeach
            </div>
            @if ($legacyUsage->isNotEmpty())
                <details class="mt-6">
                    <summary class="cursor-pointer font-semibold text-primary">Browser und Geräte vor der Umstellung</summary>
                    <p class="my-3">Die alten Summen zählen gespeicherte Browserkennungen pro Konto. Sie sind mit den heutigen Aufrufzahlen nicht vergleichbar.</p>
                    <div class="grid gap-4 md:grid-cols-3">
                        @foreach (['legacy_browser' => 'Browser', 'legacy_family' => 'Browser-Familien', 'legacy_device' => 'Geräteklassen'] as $metric => $label)
                            <div>
                                <h3 class="font-semibold">{{ $label }}</h3>
                                <dl>
                                    @foreach ($legacyUsage[$metric] ?? [] as $category => $count)
                                        <div class="flex justify-between gap-3"><dt>{{ $category }}</dt><dd>{{ number_format($count, 0, ',', '.') }}</dd></div>
                                    @endforeach
                                </dl>
                            </div>
                        @endforeach
                    </div>
                </details>
            @endif
        </x-ui.panel>

        {{-- Seitenaufrufe nach Uhrzeit --}}
        <x-ui.panel id="zeiten" title="Seitenaufrufe nach Uhrzeit" description="Summe aller Aufrufe pro Stunde für den gewählten Wochentag." class="mb-8">
            <div class="mb-4">
                <label for="weekdaySelect" class="sr-only">Wochentag auswählen</label>
                <select
                    id="weekdaySelect"
                    class="select select-bordered w-full max-w-xs"
                    aria-label="Wochentag auswählen"
                ></select>
            </div>
            <div data-chart-wrapper>
                <canvas
                    id="hourlyVisitsChart"
                    class="h-80 w-full"
                    role="img"
                    aria-label="Liniendiagramm der Seitenaufrufe nach Uhrzeit"
                ></canvas>
            </div>
        </x-ui.panel>

        {{-- Seitenaufrufe nach Wochentag --}}
        <x-ui.panel title="Seitenaufrufe nach Wochentag" description="Verlauf der Seitenaufrufe je Stunde, gruppiert nach Wochentag.">
            <div data-chart-wrapper aria-describedby="hourly-visits-weekday-description">
                <p id="hourly-visits-weekday-description" class="sr-only">
                    Zeigt den Verlauf der Seitenaufrufe je Stunde, gruppiert nach Wochentag.
                </p>
                <canvas
                    id="hourlyVisitsWeekdayChart"
                    class="h-80 w-full"
                    role="img"
                    aria-label="Liniendiagramm der Seitenaufrufe nach Wochentag und Uhrzeit"
                ></canvas>
            </div>
        </x-ui.panel>
    </x-member-page>

    {{-- Daten für Chart.js als data-Attribute --}}
    <div id="admin-charts-config"
        class="hidden"
        data-visit-data="{{ $visitData->toJson() }}"
        data-activity-data="{{ json_encode($activityData) }}"
        data-activity-timeline="{{ json_encode($activityTimeline) }}"
        data-browser-usage-by-browser="{{ $browserUsageByBrowser->toJson() }}"
        data-browser-usage-by-family="{{ $browserUsageByFamily->toJson() }}"
        data-device-usage="{{ $deviceUsage->toJson() }}"
    ></div>
</x-member-layout>
