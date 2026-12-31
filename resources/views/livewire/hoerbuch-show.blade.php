<x-slot:head>
    <meta name="robots" content="noindex, nofollow">
</x-slot:head>
<div>
    @can('access-dashboard')
        <x-member-page>
            <x-ui.page-header :title="$this->episode->title" description="Folge {{ $this->episode->episode_number }} von {{ $this->episode->author }}">
                <x-slot:actions>
                    <a class="btn btn-outline" href="{{ route('hoerbuecher.index') }}" wire:navigate>Alle Folgen</a>
                </x-slot:actions>
            </x-ui.page-header>
        </x-member-page>
    @else
        <x-einschlag.banner :title="$this->episode->title" back="hoerbuecher.index" label="EARDRAX">
            Folge {{ $this->episode->episode_number }} von {{ $this->episode->author }}
        </x-einschlag.banner>
    @endcan
    <div class="mx-frame mx-story mx-status-body mx-episode-detail">
        <section>

            <x-ui.panel title="Folgendetails" description="Produktionsstand und Besetzung der Hörbuchfolge.">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div><span class="font-medium">Folge:</span> {{ $this->episode->episode_number }}</div>
                    <div><span class="font-medium">Autor:</span> {{ $this->episode->author }}</div>
                    <div>
                        <span class="font-medium">Ziel-EVT:</span> {{ $this->episode->planned_release_date }}
                        @can('access-dashboard')
                            @if($this->episode->isOverdue())
                                <x-badge value="überfällig" class="badge-warning badge-outline badge-sm" icon="o-clock" data-testid="episode-overdue" />
                            @endif
                        @endcan
                    </div>
                    <div><span class="font-medium">Status:</span> {{ $this->episode->status->value }}</div>
                    <x-ui.progress-meter
                        class="md:col-span-2"
                        label="Fortschritt"
                        :value="$this->episode->progress.' %'"
                        :percent="$this->episode->progress"
                        :hue="$this->episode->progressHue()"
                        :description="'Fortschritt der Folge: '.$this->episode->status->value.', '.$this->episode->progress.' % abgeschlossen'"
                    />
                    <x-ui.progress-meter
                        class="md:col-span-2"
                        label="Rollen besetzt"
                        :value="$this->episode->roles_filled.'/'.$this->episode->roles_total"
                        :percent="$this->episode->rolesFilledPercent()"
                        :hue="$this->episode->rolesHue()"
                        :description="'Rollenbesetzung: '.$this->episode->roles_filled.' von '.$this->episode->roles_total"
                    />
                    @if($this->episode->roles->isNotEmpty())
                    <div class="md:col-span-2">
                        <span class="font-medium">Rollen:</span>
                        <div class="mt-1 overflow-x-auto">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Rolle</th>
                                        <th>Beschreibung</th>
                                        <th>Takes</th>
                                        <th>Sprecher</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($this->episode->roles as $role)
                                    @php
                                        $rowClasses = $role->uploaded ? 'bg-success/10' : '';
                                    @endphp
                                    <tr class="{{ $rowClasses }}">
                                        <td class="align-top">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span>{{ $role->name }}</span>
                                                @if($role->uploaded)
                                                    <x-badge value="Upload vorhanden" class="badge-success badge-sm" role="status" aria-label="Aufnahme für diese Rolle wurde hochgeladen" icon="o-check-circle" />
                                                    <span class="sr-only">Für diese Rolle wurde bereits eine Aufnahme hochgeladen.</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td>{{ $role->description }}</td>
                                        <td>{{ $role->takes }}</td>
                                        <td>
                                            <span class="text-base-content">{{ $role->user?->name ?? $role->speaker_name ?? '-' }}</span>
                                            @if(auth()->user()?->hasVorstandRole() || auth()->user()?->isMemberOfTeam('AG Fanhörbücher'))
                                                @php($prev = $this->previousSpeakers[$role->name] ?? null)
                                                @if($prev)
                                                    <div class="text-xs text-base-content">Bisheriger Sprecher: {{ $prev }}</div>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endif
                    @if(auth()->user()?->hasVorstandRole() || auth()->user()?->isMemberOfTeam('AG Fanhörbücher'))
                        <div class="md:col-span-2"><span class="font-medium">Verantwortlich:</span> {{ $this->episode->responsible?->name ?? '-' }}</div>
                        <div class="md:col-span-2">
                            <span class="font-medium">Anmerkungen:</span>
                            <p class="mt-1">{{ $this->episode->notes }}</p>
                        </div>
                    @endif
                </div>

                @if($this->canManage)
                <div class="mt-6 flex justify-end space-x-3">
                    <x-button label="Löschen" wire:click="$set('confirmingDelete', true)" icon="o-trash" class="btn-error btn-sm" />
                </div>

                <x-modal wire:model="confirmingDelete" title="Hörbuchfolge löschen">
                    <p>Möchtest du die Hörbuchfolge <strong>{{ $this->episode->title }}</strong> wirklich löschen?</p>
                    <x-slot:actions>
                        <x-button label="Abbrechen" @click="$wire.confirmingDelete = false" class="btn-ghost" />
                        <x-button label="Löschen" wire:click="deleteEpisode" class="btn-error" wire:loading.attr="disabled" />
                    </x-slot:actions>
                </x-modal>
                @endif
            </x-ui.panel>
        </section>
        <aside>
            <h2 class="mx-title">EARDRAX</h2>
            <a href="{{ route('hoerbuecher.index') }}" wire:navigate>Zurück zur Übersicht</a>
            @if ($this->canManage)
                <a href="{{ route('hoerbuecher.edit', $this->episode) }}" wire:navigate>Bearbeiten</a>
            @endif
        </aside>
    </div>
</div>
