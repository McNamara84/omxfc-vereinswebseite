<div data-testid="kompendium-search-statistics-dashboard">
    <x-member-page class="space-y-6">
        <x-ui.page-header
            eyebrow="Adminbereich"
            title="Kompendium-Suchstatistik"
            description="Tageswerte der Volltextsuche. Die Statistik enthält keine Suchtexte oder Kontodaten."
            data-testid="search-statistics-header"
        >
            <x-slot:actions>
                <div class="flex flex-wrap gap-2">
                    <x-button label="Kompendium verwalten" link="{{ route('kompendium.admin') }}" wire:navigate icon="o-cog-6-tooth" class="btn-ghost" />
                    <x-button label="Zum Kompendium" link="{{ route('kompendium.index') }}" wire:navigate icon="o-arrow-left" class="btn-ghost" />
                </div>
            </x-slot:actions>
        </x-ui.page-header>

        @if (session('success'))
            <x-alert icon="o-check-circle" class="alert-success" dismissible data-testid="search-statistics-success">
                {{ session('success') }}
            </x-alert>
        @endif

        <x-ui.panel title="Filter" data-testid="search-statistics-filters">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-input label="Von" type="date" wire:model.live="from" data-testid="search-statistics-from" />
                <x-input label="Bis" type="date" wire:model.live="to" data-testid="search-statistics-to" />
                <label class="flex flex-col gap-1">
                    <span>Quelle</span>
                    <select class="select w-full" wire:model.live="source" data-testid="search-statistics-source">
                        <option value="">Alle Quellen</option>
                        @foreach ($sources as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-1">
                    <span>Ergebnis</span>
                    <select class="select w-full" wire:model.live="outcome" data-testid="search-statistics-outcome">
                        <option value="">Alle Ergebnisse</option>
                        @foreach ($outcomes as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm leading-relaxed">Voreingestellt sind die letzten 30 Tage. Ohne Startdatum zählen auch Altdaten ohne Datum.</p>
                <x-button label="Filter zurücksetzen" wire:click="resetFilters" icon="o-arrow-path" class="btn-ghost btn-sm" />
            </div>
        </x-ui.panel>

        <x-ui.panel title="Suchanfragen" description="Suchstarts, Filterwechsel und Sortierwechsel zählen jeweils einmal. Weitere Ergebnisseiten werden nicht gezählt.">
            <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" data-testid="search-statistics-kpis" aria-live="polite">
                @foreach (['Gesamt' => $report['total'], 'Ohne Treffer' => $report['outcomes']->get('empty', 0),
                    'Hybride Suche' => $report['hybrid'], 'Ab einer Sekunde' => $report['slow']] as $label => $count)
                    <div class="rounded-xl bg-base-200 p-4">
                        <dt>{{ $label }}</dt>
                        <dd class="text-2xl font-semibold tabular-nums">{{ number_format($count, 0, ',', '.') }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-ui.panel>

        <div class="grid gap-6 xl:grid-cols-2">
            @foreach (['sources' => ['Quellen', $sources], 'outcomes' => ['Ergebnisse', $outcomes]] as $group => [$title, $labels])
                <x-ui.panel :title="$title">
                    <ul class="space-y-4">
                        @foreach ($report[$group] as $key => $count)
                            <li>
                                <div class="flex justify-between gap-3">
                                    <span>{{ $labels[$key] }}</span>
                                    <span class="tabular-nums">{{ number_format($count, 0, ',', '.') }}</span>
                                </div>
                                <div aria-hidden="true" class="mt-1 h-2 overflow-hidden rounded-full bg-base-200">
                                    <div class="h-full bg-primary" style="width: {{ 100 * $count / max($report['total'], 1) }}%"></div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    @if ($report['total'] === 0)
                        <p>Keine Suchanfragen für diese Auswahl.</p>
                    @endif
                </x-ui.panel>
            @endforeach
        </div>

        @if ($report['days']->isNotEmpty())
            <x-ui.panel title="Suchanfragen pro Tag">
                @php($max = max(1, $report['days']->max()))
                <dl class="max-h-96 space-y-3 overflow-y-auto" tabindex="0" aria-label="Tageswerte der Suchanfragen">
                    @foreach ($report['days'] as $day => $count)
                        <div class="flex items-center gap-3 tabular-nums">
                            <dt class="w-24 shrink-0">{{ $day ? \Illuminate\Support\Carbon::parse($day)->format('d.m.Y') : 'Ohne Datum' }}</dt>
                            <dd class="flex flex-1 items-center gap-2">
                                <span aria-hidden="true" class="h-3 flex-1 rounded-full bg-base-200">
                                    <span class="block h-full rounded-full bg-primary" style="width: {{ 100 * $count / $max }}%"></span>
                                </span>
                                {{ number_format($count, 0, ',', '.') }}
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </x-ui.panel>
        @endif

        <x-ui.panel title="Suchstatistik zurücksetzen" description="Das Zurücksetzen löscht alle Tageswerte unabhängig von den gewählten Filtern.">
            <x-button label="Alle Zähler löschen" icon="o-trash" class="btn-error"
                wire:click="resetCounters" wire:confirm="Alle Tageswerte der Kompendium-Suche dauerhaft löschen?"
                data-testid="reset-search-counters-button" />
        </x-ui.panel>
    </x-member-page>
</div>
