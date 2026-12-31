<x-slot:head>
    <meta name="robots" content="noindex, nofollow">
</x-slot:head>
<div>
    @can('access-dashboard')
        <x-member-page>
            <x-ui.page-header title="EARDRAX" description="MADDRAX zum Hören. Von Fans gelesen und gemeinsam produziert." />
        </x-member-page>
    @else
        <x-einschlag.banner title="EARDRAX">
            Hörbuchfolgen aus dem Maddraxiversum. Entdecke die Produktionen der AG Fanhörbücher und ihre Besetzung.
        </x-einschlag.banner>
    @endcan
    @guest
        <div class="mx-frame mx-story mx-status-body mx-teasers">
            <section>
                <h2 class="mx-title">Folgen</h2>
                @forelse ($this->episodes as $episode)
                    <a class="mx-episode" href="{{ route('hoerbuecher.show', $episode) }}" wire:navigate>
                        <span class="mx-label">Folge {{ $episode->episode_number }} · {{ $episode->status->value }}</span>
                        <strong>{{ $episode->title }}</strong>
                        <span>{{ $episode->author }}</span>
                    </a>
                @empty
                    <p>Keine Hörbuchfolgen vorhanden.</p>
                @endforelse
            </section>
            <aside>
                <h2 class="mx-title">Mitmachen</h2>
                <p>Du möchtest einer Figur deine Stimme leihen?</p>
                <a href="{{ route('arbeitsgruppen') }}" wire:navigate>Zu den Arbeitsgruppen</a>
            </aside>
        </div>
    @endguest
    <div class="mx-frame mx-story space-y-6">
        @if(session('status'))
            <x-alert icon="o-check-circle" class="alert-success mb-4" dismissible role="alert">
                {{ session('status') }}
            </x-alert>
        @endif
        {{-- session('toast') wird zentral via flash-toast-bridge im Layout in window.toast() umgewandelt --}}
        @auth
            @if(auth()->user()->hasVorstandRole() || auth()->user()->isOwnerOfTeam('AG Fanhörbücher'))
                <x-button label="Neue Folge" link="{{ route('hoerbuecher.create') }}" wire:navigate icon="o-plus" class="btn-primary" />
            @endif
        @endauth
        <details @auth open @endauth>
            <summary class="mx-title cursor-pointer">Produktionsstand und Filter</summary>
            <div
                x-data="{
                    statusFilter: '',
                    typeFilter: '',
                    yearFilter: '',
                    roleNameFilter: '',
                    showFilled: false,
                    showUnfilled: false,
                    hideReleased: true,
                    onlyEpisodeId: null,

                    isVisible(el) {
                        const d = el.dataset;
                        if (this.onlyEpisodeId && d.episodeId !== String(this.onlyEpisodeId)) return false;
                        if (this.statusFilter && d.status !== this.statusFilter) return false;
                        if (this.typeFilter && d.type !== this.typeFilter) return false;
                        if (this.yearFilter && (d.year || '') !== this.yearFilter) return false;
                        if (this.roleNameFilter) {
                            try { if (!JSON.parse(d.roleNames || '[]').includes(this.roleNameFilter)) return false; }
                            catch { return false; }
                        }
                        if (this.showFilled && d.rolesFilled !== '1') return false;
                        if (this.showUnfilled && d.rolesOpen !== '1') return false;
                        if (this.hideReleased && d.released === '1') return false;
                        return true;
                    },

                    filterUnfilled() {
                        this.onlyEpisodeId = null;
                        this.statusFilter = '';
                        this.typeFilter = '';
                        this.yearFilter = '';
                        this.roleNameFilter = '';
                        this.showFilled = false;
                        this.showUnfilled = true;
                        this.hideReleased = true;
                    },

                    filterNextEvent(episodeId) {
                        if (!episodeId) return;
                        this.onlyEpisodeId = episodeId;
                        this.showFilled = false;
                        this.showUnfilled = false;
                        this.statusFilter = '';
                        this.typeFilter = '';
                        this.yearFilter = '';
                        this.roleNameFilter = '';
                    },
                }"
            >
            <x-ui.panel title="Produktionslage" description="Die Kennzahlen reagieren direkt auf die aktuelle Folgenliste und dienen zugleich als Schnellfilter für offene Arbeit.">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <x-stat
                        id="card-unfilled-roles"
                        data-unfilled-roles="{{ $this->totalUnfilledRoles }}"
                        title="Unbesetzte Rollen"
                        :value="$this->totalUnfilledRoles"
                        icon="o-user-minus"
                        class="cursor-pointer hover:bg-base-200"
                        @click="filterUnfilled()"
                    />
                    <div
                        id="card-next-event"
                        data-episode-id="{{ $this->nextEpisode?->id }}"
                        data-days-left="{{ $this->daysUntilNextEvt }}"
                        class="cursor-pointer [&_.truncate_*]:whitespace-normal"
                        @click="filterNextEvent('{{ $this->nextEpisode?->id }}')"
                    >
                        @if($this->nextEpisode && $this->daysUntilNextEvt === null)
                            <x-stat
                                :title="'Geplant für „'.$this->nextEpisode->title.'“'"
                                :value="$this->nextEpisode->plannedReleasePeriodLabel()"
                                icon="o-calendar"
                                class="hover:bg-base-200"
                            />
                        @elseif($this->daysUntilNextEvt === 0)
                            <x-stat
                                :title="$this->nextEpisode->title.' wird veröffentlicht ('.$this->nextEpisode->planned_release_date_parsed->format('d.m.Y').')'"
                                value="Heute"
                                icon="o-calendar"
                                class="hover:bg-base-200"
                            />
                        @elseif($this->nextEpisode)
                            <x-stat
                                :title="'Tage bis '.$this->nextEpisode->title.' veröffentlicht wird ('.$this->nextEpisode->planned_release_date_parsed->format('d.m.Y').')'"
                                :value="$this->daysUntilNextEvt"
                                icon="o-calendar"
                                class="hover:bg-base-200"
                            />
                        @else
                            <x-stat
                                title="Kein Termin"
                                value="–"
                                icon="o-calendar"
                                class="hover:bg-base-200"
                            />
                        @endif
                    </div>
                    <x-stat
                        id="card-open-episodes"
                        data-open-episodes="{{ $this->episodesWithUnassignedRoles }}"
                        title="Folgen mit offenen Rollen"
                        :value="$this->episodesWithUnassignedRoles"
                        icon="o-microphone"
                        class="cursor-pointer hover:bg-base-200"
                        @click="filterUnfilled()"
                    />
                </div>
            </x-ui.panel>
            <x-ui.panel title="Folgenübersicht" description="Filtere nach Status, Typ, Jahr oder Rollen und behalte Fortschritt sowie Besetzung in einer Tabelle im Blick.">
                <div class="mb-4 space-y-4" aria-label="Filter für die Hörbuchfolgen">
                    <div
                        id="episode-select-filters"
                        class="flex flex-wrap gap-4 items-end"
                        role="group"
                        aria-label="Auswahlfilter"
                    >
                        <select id="status-filter" aria-label="Nach Status filtern" x-model="statusFilter" class="select select-bordered select-sm">
                            <option value="">Alle Status</option>
                            @foreach($this->statuses as $status)
                                <option value="{{ $status }}">{{ $status }}</option>
                            @endforeach
                        </select>
                        <select id="type-filter" aria-label="Nach Typ filtern" x-model="typeFilter" class="select select-bordered select-sm">
                            <option value="">Alle Typen</option>
                            <option value="regular">Reguläre Folge</option>
                            <option value="se">Sonderedition</option>
                        </select>
                        <select id="year-filter" aria-label="Nach Jahr filtern" x-model="yearFilter" class="select select-bordered select-sm">
                            <option value="">Alle Jahre</option>
                            @foreach($this->years as $year)
                                <option value="{{ $year }}">{{ $year }}</option>
                            @endforeach
                        </select>
                        <div class="flex flex-col">
                            <label for="role-name-filter" class="sr-only">Nach Rolle filtern</label>
                            <select
                                id="role-name-filter"
                                x-model="roleNameFilter"
                                class="select select-bordered select-sm"
                                aria-label="Hörbuchfolgen nach Rolle filtern"
                            >
                                <option value="">Alle Rollen</option>
                                @foreach($this->roleNames as $roleName)
                                    <option value="{{ $roleName }}">{{ $roleName }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <fieldset
                        id="episode-checkbox-filters"
                        class="flex flex-wrap gap-4 border-0 p-0 m-0"
                        aria-describedby="checkbox-filter-hint"
                    >
                        <legend class="text-sm font-semibold text-base-content w-full mb-2">Checkbox-Filter</legend>
                        <p id="checkbox-filter-hint" class="sr-only">
                            Aktiviere einen oder mehrere Checkbox-Filter, um unveröffentlichte Folgen oder Episoden mit vollständig besetzten Rollen einzublenden.
                        </p>
                        <label class="label cursor-pointer gap-2">
                            <input type="checkbox" x-model="showFilled" x-bind:disabled="showUnfilled" data-filter="roles" class="checkbox checkbox-sm" />
                            <span class="label-text">Besetzt</span>
                        </label>
                        <label class="label cursor-pointer gap-2">
                            <input type="checkbox" x-model="showUnfilled" x-bind:disabled="showFilled" data-filter="roles-unfilled" class="checkbox checkbox-sm" />
                            <span class="label-text">Unbesetzt</span>
                        </label>
                        <label class="label cursor-pointer gap-2">
                            <input
                                type="checkbox"
                                x-model="hideReleased"
                                checked
                                data-filter="hide-released"
                                aria-describedby="hide-released-hint"
                                class="checkbox checkbox-sm"
                            />
                            <span class="label-text">Unveröffentlicht</span>
                        </label>
                    </fieldset>
                    <p id="hide-released-hint" class="sr-only">
                        Unveröffentlichte Folgen werden angezeigt, solange der Filter aktiv ist. Deaktiviere den Filter, um bereits veröffentlichte Folgen einzublenden.
                    </p>
                </div>
                <div class="overflow-x-auto mx-record-list">
                    <table class="table mx-review-table mx-records">
                        <thead>
                            <tr>
                                <th>Folge</th>
                                <th>Titel</th>
                                <th>Ziel-EVT</th>
                                <th>Status & Fortschritt</th>
                                <th>Rollenbesetzung</th>
                                @if(auth()->user()?->hasVorstandRole() || auth()->user()?->isMemberOfTeam('AG Fanhörbücher'))
                                    <th>Bemerkungen</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($this->episodes as $episode)
                                <tr
                                    class="hover:bg-base-200"
                                    data-status="{{ $episode->status->value }}"
                                    data-type="{{ $episode->episode_type }}"
                                    data-roles-filled="{{ $episode->all_roles_filled ? '1' : '0' }}"
                                    data-roles-open="{{ $episode->hasOpenRoles() ? '1' : '0' }}"
                                    data-year="{{ $episode->release_year ?? '' }}"
                                    data-episode-id="{{ $episode->id }}"
                                    data-released="{{ $episode->isReleased() ? '1' : '0' }}"
                                    data-role-names='@json($episode->roles->pluck('name')->filter()->values())'
                                    x-show="isVisible($el)"
                                >
                                    <td data-label="Folge" class="px-4 py-2">
                                        <a href="{{ route('hoerbuecher.show', $episode) }}"
                                           wire:navigate
                                           class="link link-hover font-medium"
                                           aria-label="Hörbuchfolge {{ $episode->episode_number }} – {{ $episode->title }} öffnen">
                                            {{ $episode->episode_number }}
                                        </a>
                                    </td>
                                    <td data-label="Titel" class="px-4 py-2">{{ $episode->title }}</td>
                                    <td data-label="Ziel-EVT" class="px-4 py-2">
                                        {{ $episode->planned_release_date }}
                                        @can('access-dashboard')
                                            @if($episode->isOverdue())
                                                <x-badge value="überfällig" class="badge-warning badge-outline badge-sm" icon="o-clock" data-testid="episode-overdue" />
                                            @endif
                                        @endcan
                                    </td>
                                    <td data-label="Status" class="px-4 py-2">
                                        <x-ui.progress-meter
                                            :label="$episode->status->value"
                                            :value="$episode->progress.' %'"
                                            :percent="$episode->progress"
                                            :hue="$episode->progressHue()"
                                            :description="'Fortschritt der Folge: '.$episode->status->value.', '.$episode->progress.' % abgeschlossen'"
                                        />
                                    </td>
                                    <td data-label="Rollen" class="px-4 py-2">
                                        <x-ui.progress-meter
                                            label="Besetzt"
                                            :value="$episode->roles_filled.'/'.$episode->roles_total"
                                            :percent="$episode->rolesFilledPercent()"
                                            :hue="$episode->rolesHue()"
                                            :description="'Rollenbesetzung: '.$episode->roles_filled.' von '.$episode->roles_total"
                                        />
                                    </td>
                                    @if(auth()->user()?->hasVorstandRole() || auth()->user()?->isMemberOfTeam('AG Fanhörbücher'))
                                        <td data-label="Bemerkungen" class="px-4 py-2">{{ $episode->notes }}</td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ (auth()->user()?->hasVorstandRole() || auth()->user()?->isMemberOfTeam('AG Fanhörbücher')) ? 6 : 5 }}" class="px-4 py-2 text-center text-base-content">Keine Hörbuchfolgen vorhanden.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-ui.panel>
            </div>
        </details>
    </div>
</div>
