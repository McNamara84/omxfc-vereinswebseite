<x-member-layout>
    <x-member-page class="mx-statistics space-y-6">
        <x-ui.page-header
            title="Verwaltungsstatistik"
            eyebrow="Admin-Statistiken"
            description="Seitenaufrufe, aktive Mitglieder und verwendete Geräte."
        />

        <nav class="mx-jumps" aria-label="In der Statistik">
            <a href="#aktivitaet">Aktivität</a>
            <a href="#aufrufe">Seitenaufrufe</a>
            <a href="#browser">Browser und Geräte</a>
            <a href="#nutzung">Nach Mitglied</a>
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

            {{-- Daily Active Users --}}
            @php($trendPositive = $dailyActiveUsers['trend'] > 0)
            @php($trendNegative = $dailyActiveUsers['trend'] < 0)
            <x-stat
                title="Daily Active Users"
                :value="number_format($dailyActiveUsers['today'], 0, ',', '.')"
                description="Aktive Mitglieder heute"
                icon="o-users"
                :color="$trendPositive ? 'text-success' : ($trendNegative ? 'text-error' : '')"
            >
                <x-slot:actions>
                    @if($trendPositive)
                        <x-badge value="+{{ abs($dailyActiveUsers['trend']) }}" class="badge-success badge-sm" icon="o-arrow-trending-up" />
                    @elseif($trendNegative)
                        <x-badge value="-{{ abs($dailyActiveUsers['trend']) }}" class="badge-error badge-sm" icon="o-arrow-trending-down" />
                    @else
                        <x-badge value="±0" class="badge-ghost badge-sm" icon="o-minus" />
                    @endif
                </x-slot:actions>
            </x-stat>

            {{-- 7-Tage-Durchschnitt --}}
            <x-stat
                title="7-Tage-Schnitt"
                :value="number_format($dailyActiveUsers['seven_day_average'], 1, ',', '.')"
                description="Durchschnitt aktiver Mitglieder"
                icon="o-chart-bar"
            />

            {{-- Gestern --}}
            <x-stat
                title="Gestern"
                :value="number_format($dailyActiveUsers['yesterday'], 0, ',', '.')"
                description="Aktive Mitglieder gestern"
                icon="o-calendar"
            />
        </div>
        </x-ui.panel>

        {{-- DAU Sparkline --}}
        @php($dailyActiveSeries = collect($dailyActiveUsers['series']))
        @php($recentDailyActiveSeries = $dailyActiveSeries->slice(-7)->values())
        @php($recentDailyActiveMax = max($recentDailyActiveSeries->max('total') ?? 0, 1))
        <x-ui.panel id="aktivitaet" title="Aktive Mitglieder (letzte 7 Tage)" description="Kompakter Verlauf der letzten sieben Tage, um Ausschläge und schwächere Tage sofort zu erkennen.">
            @if($recentDailyActiveSeries->isEmpty())
                <x-slot:empty>
                    <x-icon name="o-chart-bar" class="w-12 h-12 opacity-30 mx-auto" />
                    <p class="mt-2">Noch keine Login-Daten vorhanden.</p>
                </x-slot:empty>
            @else
                <div class="flex items-end justify-between gap-1 h-32">
                    @foreach ($recentDailyActiveSeries as $entry)
                        @php($barHeight = $recentDailyActiveMax > 0 ? (int) round(($entry['total'] / $recentDailyActiveMax) * 100) : 0)
                        @php($dayLabel = \Carbon\Carbon::parse($entry['date'])->translatedFormat('D'))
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
            @endif
        </x-ui.panel>

        {{-- Seitenaufrufe nach Route --}}
        @php($hasRouteData = $visitData->isNotEmpty())
        <section id="aufrufe" aria-labelledby="route-visits-heading">
        <x-ui.panel class="mb-8">
            <x-slot:header>
                <div class="space-y-2">
                    <h2 id="route-visits-heading" class="font-display text-2xl font-semibold tracking-tight text-base-content">Seitenaufrufe nach Route</h2>
                    <p class="max-w-3xl text-sm leading-relaxed text-base-content/72">Die Startseite wird separat angezeigt.</p>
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
                    aria-label="Balkendiagramm der Seitenaufrufe nach Route"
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

        {{-- Browser-Nutzung --}}
        @php($hasBrowserUsageByBrowser = $browserUsageByBrowser->isNotEmpty())
        @php($hasBrowserUsageByFamily = $browserUsageByFamily->isNotEmpty())
        @php($hasDeviceUsage = $deviceUsage->isNotEmpty())
        <x-ui.panel id="browser" title="Browsernutzung unserer Mitglieder" description="Basierend auf den letzten 30 Tagen aktiver Mitglieder." class="mb-8">
            <div class="grid grid-cols-1 gap-10 xl:grid-cols-3">
                {{-- Beliebteste Browser --}}
                <div class="flex flex-col items-center">
                    <h3 class="text-lg font-semibold mb-4">Beliebteste Browser</h3>
                    <div data-chart-wrapper class="w-full max-w-xl">
                        <canvas
                            id="browserUsageChart"
                            class="h-72 w-full {{ $hasBrowserUsageByBrowser ? '' : 'opacity-50' }}"
                            role="img"
                            aria-label="Kreisdiagramm der beliebtesten Browser"
                        ></canvas>
                    </div>
                    @if ($hasBrowserUsageByBrowser)
                        @php($totalBrowserSessions = max($browserUsageByBrowser->sum('value'), 1))
                        <div class="mt-4 w-full space-y-2">
                            @foreach ($browserUsageByBrowser as $entry)
                                @php($percentage = round(($entry['value'] / $totalBrowserSessions) * 100))
                                <div class="flex items-center justify-between gap-2 rounded-lg bg-base-200 px-3 py-2">
                                    <span class="font-medium">{{ $entry['label'] }}</span>
                                    <div class="flex items-baseline gap-1">
                                        <span class="font-semibold">{{ $entry['value'] }}</span>
                                        <x-badge :value="$percentage . '%'" class="badge-ghost badge-sm" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-4 text-sm opacity-60 text-center">Noch keine Login-Daten vorhanden.</p>
                    @endif
                </div>

                {{-- Browser-Familien --}}
                <div class="flex flex-col items-center">
                    <h3 class="text-lg font-semibold mb-4">Browser-Familien</h3>
                    <div data-chart-wrapper class="w-full max-w-xl">
                        <canvas
                            id="browserFamilyChart"
                            class="h-72 w-full {{ $hasBrowserUsageByFamily ? '' : 'opacity-50' }}"
                            role="img"
                            aria-label="Kreisdiagramm der Browser-Familien"
                        ></canvas>
                    </div>
                    @if ($hasBrowserUsageByFamily)
                        @php($totalBrowserFamilies = max($browserUsageByFamily->sum('value'), 1))
                        <div class="mt-4 w-full space-y-2">
                            @foreach ($browserUsageByFamily as $entry)
                                @php($percentage = round(($entry['value'] / $totalBrowserFamilies) * 100))
                                <div class="flex items-center justify-between gap-2 rounded-lg bg-base-200 px-3 py-2">
                                    <span class="font-medium">{{ $entry['label'] }}</span>
                                    <div class="flex items-baseline gap-1">
                                        <span class="font-semibold">{{ $entry['value'] }}</span>
                                        <x-badge :value="$percentage . '%'" class="badge-ghost badge-sm" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-4 text-sm opacity-60 text-center">Noch keine Login-Daten vorhanden.</p>
                    @endif
                </div>

                {{-- Endgeräte --}}
                <div class="flex flex-col items-center">
                    <h3 class="text-lg font-semibold mb-4">Endgeräte unserer Mitglieder</h3>
                    <p class="text-sm opacity-60 text-center mb-4">Vergleicht Mobil- und Festgeräte.</p>
                    <div data-chart-wrapper class="w-full max-w-xl">
                        <canvas
                            id="deviceUsageChart"
                            class="h-72 w-full {{ $hasDeviceUsage ? '' : 'opacity-50' }}"
                            role="img"
                            aria-label="Kreisdiagramm der Endgeräte"
                        ></canvas>
                    </div>
                    @if ($hasDeviceUsage)
                        @php($totalDeviceUsage = max($deviceUsage->sum('value'), 1))
                        <div class="mt-4 w-full space-y-2">
                            @foreach ($deviceUsage as $entry)
                                @php($percentage = round(($entry['value'] / $totalDeviceUsage) * 100))
                                <div class="flex items-center justify-between gap-2 rounded-lg bg-base-200 px-3 py-2">
                                    <span class="font-medium">{{ $entry['label'] }}</span>
                                    <div class="flex items-baseline gap-1">
                                        <span class="font-semibold">{{ $entry['value'] }}</span>
                                        <x-badge :value="$percentage . '%'" class="badge-ghost badge-sm" />
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-4 text-sm opacity-60 text-center">Noch keine Login-Daten vorhanden.</p>
                    @endif
                </div>
            </div>
        </x-ui.panel>

        {{-- Seitenaufrufe nach Nutzer:in --}}
        @php($hasUserVisitData = $userVisitData->isNotEmpty())
        <x-ui.panel id="nutzung" title="Seitenaufrufe nach Nutzer:in" description="Aggregiert nach der jeweiligen Hauptroute." class="mb-8">
            <div class="mb-4">
                <label for="userSelect" class="sr-only">Nutzer:in auswählen</label>
                <select
                    id="userSelect"
                    class="select select-bordered w-full max-w-xs"
                    aria-describedby="userVisitsEmptyMessage"
                ></select>
            </div>
            <p
                id="userVisitsEmptyMessage"
                class="text-sm opacity-60 {{ $hasUserVisitData ? 'hidden' : '' }}"
            >
                Noch keine Daten für Unterseiten verfügbar.
            </p>
            <div data-chart-wrapper>
                <canvas
                    id="userVisitsChart"
                    class="h-80 w-full {{ $hasUserVisitData ? '' : 'opacity-50' }}"
                    role="img"
                    aria-label="Balkendiagramm der Seitenaufrufe nach Nutzer:in"
                    aria-hidden="{{ $hasUserVisitData ? 'false' : 'true' }}"
                ></canvas>
            </div>
        </x-ui.panel>

        {{-- Aktive Mitglieder nach Uhrzeit --}}
        <x-ui.panel id="zeiten" title="Aktive Mitglieder nach Uhrzeit" description="Durchschnittliche Anzahl aktiver Mitglieder pro Stunde." class="mb-8">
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
                    id="activeUsersChart"
                    class="h-80 w-full"
                    role="img"
                    aria-label="Liniendiagramm der aktiven Mitglieder nach Uhrzeit"
                ></canvas>
            </div>
        </x-ui.panel>

        {{-- Aktive Mitglieder nach Wochentag --}}
        <x-ui.panel title="Aktive Mitglieder nach Wochentag" description="Verlauf aktiver Mitglieder je Stunde, gruppiert nach Wochentag.">
            <div data-chart-wrapper aria-describedby="active-users-weekday-description">
                <p id="active-users-weekday-description" class="sr-only">
                    Zeigt den Verlauf aktiver Mitglieder je Stunde, gruppiert nach Wochentag.
                </p>
                <canvas
                    id="activeUsersWeekdayChart"
                    class="h-80 w-full"
                    role="img"
                    aria-label="Liniendiagramm der aktiven Mitglieder nach Wochentag und Uhrzeit"
                ></canvas>
            </div>
        </x-ui.panel>
    </x-member-page>

    {{-- Daten für Chart.js als data-Attribute --}}
    <div id="admin-charts-config"
        class="hidden"
        data-visit-data="{{ $visitData->toJson() }}"
        data-user-visit-data="{{ $userVisitData->toJson() }}"
        data-activity-data="{{ json_encode($activityData) }}"
        data-activity-timeline="{{ json_encode($activityTimeline) }}"
        data-browser-usage-by-browser="{{ $browserUsageByBrowser->toJson() }}"
        data-browser-usage-by-family="{{ $browserUsageByFamily->toJson() }}"
        data-device-usage="{{ $deviceUsage->toJson() }}"
    ></div>
</x-member-layout>
