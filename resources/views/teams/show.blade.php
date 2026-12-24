<x-member-layout>
    <x-member-page>
        <div class="space-y-6">
            <x-ui.page-header
                eyebrow="Mitgliederbereich"
                title="Arbeitsgruppe verwalten"
                description="Teamname, Einladungen und Zuständigkeiten deiner Arbeitsgruppe."
            />

            <div class="mx-columns-internal">
                <x-ui.panel title="Teamname">
                    @livewire('teams.update-team-name-form', ['team' => $team])
                </x-ui.panel>
                <aside class="mx-sheet">
                    <h2>Verwaltung</h2>
                    @can('addTeamMember', $team)
                        <a class="mx-row-link" href="#einladen">Mitglied hinzufügen</a>
                    @endcan
                    <a class="mx-row-link" href="#mitwirkende">Mitwirkende und Rollen</a>
                    @if (Gate::check('delete', $team) && ! $team->personal_team)
                        <a class="mx-row-link" href="#team-loeschen">Arbeitsgruppe löschen</a>
                    @endif
                    <a class="mx-row-link" href="{{ route('bereiche') }}" wire:navigate>Alle Bereiche</a>
                </aside>
            </div>

            @livewire('teams.team-member-manager', ['team' => $team])

            @if (Gate::check('delete', $team) && ! $team->personal_team)
                <x-ui.panel id="team-loeschen" title="Arbeitsgruppe löschen" description="Entferne die Arbeitsgruppe dauerhaft, wenn sie nicht mehr benötigt wird.">
                    @livewire('teams.delete-team-form', ['team' => $team])
                </x-ui.panel>
            @endif
        </div>
    </x-member-page>
</x-member-layout>
