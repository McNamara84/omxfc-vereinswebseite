<div>
    <x-member-page class="space-y-6">
        {{-- Header --}}
        <x-ui.page-header
            eyebrow="Adminbereich"
            title="Kompendium-Administration"
            description="Verwalte Romantexte, Uploads und den Indexierungsstatus der Kompendium-Volltextsuche zentral an einem Ort."
            data-testid="page-header"
        >
            <x-slot:actions>
                <x-button label="Zurück zum Kompendium" link="{{ route('kompendium.index') }}" wire:navigate icon="o-arrow-left" class="btn-ghost" />
                <x-admin-export :action="route('kompendium.admin.romane.download-all')" class="btn-secondary"
                    label="Alle Romane als ZIP" submit="ZIP herunterladen"
                    description="Das Archiv enthält alle Romane unabhängig von den aktuellen Filtern. Die Erstellung kann einige Sekunden dauern."
                    data-testid="download-all-novels" />
                <x-button label="Suchstatistik" link="{{ route('kompendium.admin.search-statistics') }}" wire:navigate icon="o-chart-bar-square" class="btn-primary" />
            </x-slot:actions>
        </x-ui.page-header>

        {{-- Flash Messages --}}
        @if ($errors->has('password') || request()->query('export') === 'passwort')
            <x-alert icon="o-exclamation-triangle" class="alert-error mb-4" role="alert">
                {{ $errors->first('password') ?: 'Das eingegebene Passwort ist falsch.' }}
            </x-alert>
        @endif
        @if (session('success'))
            <x-alert icon="o-check-circle" class="alert-success mb-4" dismissible>
                {{ session('success') }}
            </x-alert>
        @endif
        @if (session('error'))
            <x-alert icon="o-exclamation-triangle" class="alert-error mb-4" dismissible>
                <span class="whitespace-pre-line">{{ session('error') }}</span>
            </x-alert>
        @endif
        @if (session('info'))
            <x-alert icon="o-information-circle" class="alert-info mb-4" dismissible>
                {{ session('info') }}
            </x-alert>
        @endif
        @if (session('warning'))
            <x-alert icon="o-exclamation-triangle" class="alert-warning mb-4" dismissible>
                {{ session('warning') }}
            </x-alert>
        @endif

        <nav class="mx-jumps" aria-label="Romane verwalten">
            <a href="#romanliste">Romanliste</a>
            <a href="#filter">Suche und Filter</a>
            <a href="#upload">Romane hochladen</a>
            <a href="#indexierung">Indexierung</a>
        </nav>
        <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6" wire:poll.5s data-testid="stats-section">
            <x-stat title="Gesamt" :value="$this->statistiken['gesamt']" icon="o-document-text" />
            <x-stat title="Indexiert" :value="$this->statistiken['indexiert']" icon="o-check-circle" color="text-success" />
            <x-stat title="Hochgeladen" :value="$this->statistiken['hochgeladen']" icon="o-cloud-arrow-up" color="text-info" />
            <x-stat title="In Bearbeitung" :value="$this->statistiken['in_bearbeitung']" icon="o-arrow-path" color="text-warning" />
            <x-stat title="Fehler" :value="$this->statistiken['fehler']" icon="o-x-circle" color="text-error" />
        </div>

        {{-- Fortschritts-Dashboard --}}
        <x-ui.panel id="indexierung" title="Indexierungs-Fortschritt" description="Der Fortschritt je Zyklus zeigt, wie viele Romane bereits indexiert sind und wo noch Lücken bestehen." class="mb-6" data-testid="progress-section">
            <div class="space-y-2">
                @forelse($this->zyklenFortschritt as $eintrag)
                    <div class="flex items-center gap-3">
                        <span class="w-28 text-sm truncate font-medium" title="{{ $eintrag['zyklus'] }}">
                            {{ $eintrag['zyklus'] }}
                        </span>
                        <div class="flex-1 bg-base-200 rounded-full h-4 overflow-hidden"
                            role="progressbar"
                            aria-valuenow="{{ $eintrag['prozent'] }}"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-label="{{ $eintrag['zyklus'] }}: {{ $eintrag['ist'] }} von {{ $eintrag['soll'] }} indexiert ({{ $eintrag['prozent'] }}%)">
                            <div
                                @class([
                                    'h-4 rounded-full transition-all duration-500',
                                    'bg-success' => $eintrag['status'] === 'vollstaendig',
                                    'bg-warning' => $eintrag['status'] === 'teilweise',
                                    'bg-base-300' => $eintrag['status'] === 'leer',
                                ])
                                style="width: {{ min((float) $eintrag['prozent'], 100) }}%">
                            </div>
                        </div>
                        <span class="w-16 text-xs text-right tabular-nums">
                            {{ $eintrag['ist'] }}/{{ $eintrag['soll'] }}
                        </span>
                        <span class="w-12 text-xs text-right tabular-nums text-base-content/75">
                            {{ $eintrag['prozent'] }}%
                        </span>
                    </div>
                @empty
                    <p class="text-base-content/75 text-sm text-center py-4">
                        Noch keine Seriendaten verfügbar. Bitte Romane hochladen.
                    </p>
                @endforelse
            </div>
        </x-ui.panel>

        {{-- Upload-Bereich --}}
        <x-ui.panel id="upload" title="Romane hochladen" description="Lade TXT-Dateien hoch, ordne sie einer Serie zu und prüfe die erkannte Vorschau direkt vor dem Import." class="mb-6" data-testid="upload-card">
            <form wire:submit="hochladen">
                <div class="grid md:grid-cols-2 gap-4 mb-4">
                    {{-- Serien-Auswahl --}}
                    @php
                        $serienOptions = collect($this->serien)->map(fn($name, $key) => ['id' => $key, 'name' => $name])->values()->toArray();
                    @endphp
                    <x-select
                        label="Serie (falls nicht automatisch erkannt)"
                        :options="$serienOptions"
                        wire:model="ausgewaehlteSerie"
                        hint="Die Serie wird automatisch erkannt. Fuzzy-Match gleicht auch abweichende Titel ab." />

                    {{-- Drag & Drop Upload-Zone --}}
                    <div
                        x-data="{ dragging: false }"
                        x-on:dragover.prevent="dragging = true"
                        x-on:dragleave.prevent="dragging = false"
                        x-on:drop.prevent="
                            dragging = false;
                            const files = $event.dataTransfer.files;
                            @this.uploadMultiple('uploads', files);
                        "
                        :class="{ 'border-primary bg-primary/5': dragging, 'border-base-300': !dragging }"
                        class="border-2 border-dashed rounded-lg p-6 text-center transition-colors"
                        data-testid="drop-zone">
                        <x-icon name="o-cloud-arrow-up" class="w-8 h-8 mx-auto mb-2 opacity-50" />
                        <p class="text-sm text-base-content/70 mb-2">TXT-Dateien hierher ziehen</p>
                        <x-file
                            label=""
                            wire:model="uploads"
                            multiple
                            accept=".txt"
                            hint="Format: 001 - Der Gott aus dem Eis.txt" />
                        @error('uploads.*') <span class="text-error text-xs">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- Upload-Preview --}}
                @if(count($uploads) > 0)
                    <x-alert icon="o-document-text" class="alert-info mb-4">
                        <div>
                            <p class="font-medium mb-2">{{ count($uploads) }} Datei(en) ausgewählt:</p>
                            <ul class="text-sm space-y-1">
                                @foreach($uploads as $upload)
                                    <li class="flex items-center">
                                        <x-icon name="o-document" class="w-4 h-4 mr-2" />
                                        {{ $upload->getClientOriginalName() }}
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </x-alert>
                @endif

                <x-button
                    label="Hochladen"
                    type="submit"
                    icon="o-cloud-arrow-up"
                    class="btn-primary"
                    spinner="hochladen"
                    :disabled="count($uploads) === 0" />
            </form>
                </x-ui.panel>

        {{-- Serien-Tabs --}}
        <div class="flex flex-wrap gap-1 mb-4" role="tablist" data-testid="series-tabs">
            @foreach($this->serien as $key => $name)
                <button
                    wire:click="$set('filterSerie', '{{ $key }}')"
                    role="tab"
                    aria-selected="{{ $filterSerie === $key ? 'true' : 'false' }}"
                    @class([
                        'btn btn-sm',
                        'btn-primary' => $filterSerie === $key,
                        'btn-ghost' => $filterSerie !== $key,
                    ])
                    data-testid="tab-{{ $key }}">
                    {{ $name }}
                    @if(isset($this->romanZahlenProSerie[$key]))
                        <x-badge :value="$this->romanZahlenProSerie[$key]" class="badge-sm ml-1" icon="o-book-open" />
                    @endif
                </button>
            @endforeach
        </div>

        {{-- Filter & Aktionen --}}
        <x-ui.panel id="filter" title="Filter & Aktionen" description="Suche nach Romanen, filtere den Indexstatus und starte Massenaktionen für die aktuelle Serienauswahl." class="mb-6" data-testid="filter-section">
            <div class="flex flex-wrap items-end gap-4">
                {{-- Suche --}}
                <div class="flex-1 min-w-[200px]">
                    <x-input
                        label="Suche"
                        wire:model.live.debounce.300ms="suchbegriff"
                        placeholder="Titel oder Nummer..."
                        icon="o-magnifying-glass"
                        data-testid="search-input" />
                </div>

                {{-- Status-Filter --}}
                @php
                    $statusOptions = [
                        ['id' => '', 'name' => 'Alle Status'],
                        ['id' => 'hochgeladen', 'name' => 'Hochgeladen'],
                        ['id' => 'indexiert', 'name' => 'Indexiert'],
                        ['id' => 'indexierung_laeuft', 'name' => 'In Bearbeitung'],
                        ['id' => 'fehler', 'name' => 'Fehler'],
                    ];
                @endphp
                <div class="min-w-[150px]">
                    <x-select
                        label="Status"
                        :options="$statusOptions"
                        wire:model.live="filterStatus"
                        data-testid="status-filter" />
                </div>

                {{-- Massen-Aktionen --}}
                <div class="flex gap-2">
                    <x-button
                        label="Alle indexieren"
                        wire:click="alleIndexieren"
                        wire:confirm="Alle nicht-indexierten Romane indexieren?"
                        class="btn-success btn-sm" />
                    <x-button
                        label="Alle de-indexieren"
                        wire:click="alleDeIndexieren"
                        wire:confirm="Alle indexierten Romane de-indexieren?"
                        class="btn-warning btn-sm" />
                </div>
            </div>
        </x-ui.panel>

        {{-- Romanliste --}}
        <x-ui.panel id="romanliste" title="Romanliste" description="Bearbeite Metadaten, starte Indexierung oder bereinige Einträge direkt aus der tabellarischen Übersicht." data-testid="novels-table-card" wire:poll.5s>
            {{-- Skeleton Loading State --}}
            <div wire:loading.delay wire:target="bearbeiten, indexieren, deIndexieren, retryFehler, loeschen, alleIndexieren, alleDeIndexieren, filterStatus, suchbegriff">
                <x-skeleton-table :columns="7" :rows="10" />
            </div>
            <div wire:loading.remove wire:target="bearbeiten, indexieren, deIndexieren, retryFehler, loeschen, alleIndexieren, alleDeIndexieren, filterStatus, suchbegriff">
            <div class="overflow-x-auto">
                <table class="table" data-testid="novels-table">
                    <thead>
                        <tr>
                            <th>Nr.</th>
                            <th>Titel</th>
                            <th>Zyklus</th>
                            <th>Erstveroeffentlicht</th>
                            <th>Status</th>
                            <th>Hochgeladen</th>
                            <th class="text-right">Aktionen</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($this->romane as $roman)
                            <tr class="hover">
                                <td class="font-mono">
                                    {{ str_pad($roman->roman_nr, 3, '0', STR_PAD_LEFT) }}
                                </td>
                                <td>
                                    {{ $roman->titel }}
                                    @if($roman->fehler_nachricht)
                                        <span class="block text-xs text-error mt-1" title="{{ $roman->fehler_nachricht }}">
                                            ⚠️ {{ \Illuminate\Support\Str::limit($roman->fehler_nachricht, 50) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="text-base-content">
                                    {{ $roman->zyklus ?? '-' }}
                                </td>
                                <td class="text-base-content">
                                    {{ $roman->erstveroeffentlicht_am?->format('d.m.Y') ?? '-' }}
                                </td>
                                <td>
                                    @switch($roman->status)
                                        @case('indexiert')
                                            <span data-testid="roman-status-indexiert">
                                                <x-badge value="Indexiert" class="badge-success" icon="o-check-circle" />
                                            </span>
                                            @break
                                        @case('hochgeladen')
                                            <span data-testid="roman-status-hochgeladen">
                                                <x-badge value="Hochgeladen" class="badge-info" icon="o-cloud-arrow-up" />
                                            </span>
                                            @break
                                        @case('indexierung_laeuft')
                                            <span data-testid="roman-status-indexierung-laeuft">
                                                <x-badge value="Läuft..." class="badge-warning animate-pulse" icon="o-arrow-path" />
                                            </span>
                                            @break
                                        @case('fehler')
                                            <span data-testid="roman-status-fehler">
                                                <x-badge value="Fehler" class="badge-error" icon="o-x-circle" />
                                            </span>
                                            @break
                                    @endswitch
                                </td>
                                <td class="text-base-content">
                                    {{ $roman->hochgeladen_am->format('d.m.Y H:i') }}
                                </td>
                                <td class="text-right space-x-1">
                                    <x-button
                                        link="{{ route('kompendium.admin.romane.download', $roman) }}"
                                        :no-wire-navigate="true"
                                        icon="o-arrow-down-tray"
                                        class="btn-ghost btn-xs"
                                        title="Herunterladen"
                                        aria-label="{{ $roman->titel }} herunterladen"
                                        data-testid="download-btn-{{ $roman->id }}" />

                                    {{-- Bearbeiten (immer außer bei laufender Indexierung) --}}
                                    @if($roman->status !== 'indexierung_laeuft')
                                        <x-button
                                            wire:click="bearbeiten({{ $roman->id }})"
                                            icon="o-pencil-square"
                                            class="btn-ghost btn-xs text-info"
                                            title="Bearbeiten"
                                            data-testid="edit-btn-{{ $roman->id }}" />
                                    @endif

                                    @if($roman->status === 'hochgeladen')
                                        <x-button
                                            wire:click="indexieren({{ $roman->id }})"
                                            icon="o-check-circle"
                                            class="btn-ghost btn-xs text-success"
                                            title="Indexieren" />
                                    @elseif($roman->status === 'indexiert')
                                        <x-button
                                            wire:click="deIndexieren({{ $roman->id }})"
                                            icon="o-x-circle"
                                            class="btn-ghost btn-xs text-warning"
                                            title="De-Indexieren" />
                                    @elseif($roman->status === 'fehler')
                                        <x-button
                                            wire:click="retryFehler({{ $roman->id }})"
                                            icon="o-arrow-path"
                                            class="btn-ghost btn-xs text-info"
                                            title="Erneut versuchen" />
                                    @endif

                                    @if($roman->status !== 'indexierung_laeuft')
                                        <x-button
                                            wire:click="loeschen({{ $roman->id }})"
                                            wire:confirm="Roman '{{ $roman->titel }}' wirklich löschen? Die Datei wird ebenfalls entfernt."
                                            icon="o-trash"
                                            class="btn-ghost btn-xs text-error"
                                            title="Löschen" />
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-8 text-base-content">
                                    @if($filterStatus || $suchbegriff)
                                        <x-icon name="o-funnel" class="w-12 h-12 mx-auto mb-2 opacity-30" />
                                        Keine Romane gefunden, die den Filterkriterien entsprechen.
                                    @else
                                        <x-icon name="o-document-plus" class="w-12 h-12 mx-auto mb-2 opacity-30" />
                                        Noch keine Romane in dieser Serie hochgeladen. Nutze das Upload-Formular oben, um TXT-Dateien hinzuzufügen.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            </div>{{-- wire:loading.remove --}}

            {{-- Pagination --}}
            @if($this->romane->hasPages())
                <div class="mt-4 pt-4 border-t border-base-200">
                    {{ $this->romane->links() }}
                </div>
            @endif
        </x-ui.panel>

        {{-- Hinweis zur Verarbeitung --}}
        @if($this->statistiken['in_bearbeitung'] > 0)
            <x-alert icon="o-arrow-path" class="alert-info mt-4">
                <strong>{{ $this->statistiken['in_bearbeitung'] }}</strong> Roman(e) werden gerade indexiert.
                Diese Seite aktualisiert sich automatisch alle 5 Sekunden.
            </x-alert>
        @endif

        {{-- Edit-Modal --}}
        <x-modal wire:model="showEditModal" title="Roman bearbeiten" separator data-testid="edit-modal">
            <div class="space-y-4">
                @php
                    $editSerienOptions = collect($this->serien)->map(fn($name, $key) => ['id' => $key, 'name' => $name])->values()->toArray();
                @endphp
                <x-select
                    label="Serie"
                    :options="$editSerienOptions"
                    wire:model="editSerie"
                    data-testid="edit-serie" />

                <x-input
                    label="Zyklus"
                    wire:model="editZyklus"
                    placeholder="z.B. Euree, Meeraka..."
                    hint="Leer lassen falls Miniserie ohne Zyklen"
                    data-testid="edit-zyklus"
                    title="Der Handlungszyklus, dem dieser Roman zugeordnet ist. Bei Miniserien ohne Zyklen leer lassen." />

                <x-input
                    label="Roman-Nummer"
                    type="number"
                    wire:model="editNummer"
                    min="1"
                    data-testid="edit-nummer" />

                <x-input
                    label="Titel"
                    wire:model="editTitel"
                    data-testid="edit-titel" />

                <x-input
                    label="Erstveroeffentlicht am"
                    type="date"
                    wire:model="editErstveroeffentlichtAm"
                    hint="Leer lassen, um das Datum aus den Serien-Metadaten zu uebernehmen, falls vorhanden."
                    data-testid="edit-erstveroeffentlicht-am" />

                @error('editTitel')
                    <span class="text-error text-sm">{{ $message }}</span>
                @enderror

                @error('editErstveroeffentlichtAm')
                    <span class="text-error text-sm">{{ $message }}</span>
                @enderror
            </div>

            <x-slot:actions>
                <x-button label="Abbrechen" @click="$wire.showEditModal = false" />
                <x-button label="Speichern" wire:click="speichern" class="btn-primary" spinner="speichern" data-testid="edit-save" />
            </x-slot:actions>
        </x-modal>
    </x-member-page>
</div>
