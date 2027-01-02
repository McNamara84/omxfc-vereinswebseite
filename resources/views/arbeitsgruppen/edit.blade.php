<x-member-layout>
    <x-member-page class="max-w-3xl">
        @php
            $isAdmin = Auth::user()->hasRole(\App\Enums\Role::Admin);
            $editDescription = $isAdmin
                ? 'Passe Leitung, Name und öffentliche Angaben dieser Arbeitsgruppe an.'
                : 'Pflege die öffentlichen Angaben deiner Arbeitsgruppe und halte Kontaktinformationen aktuell.';
        @endphp

        <div class="space-y-6">
            <x-ui.page-header
                eyebrow="Mitgliederbereich"
                title="Arbeitsgruppe bearbeiten"
                description="{{ $editDescription }}"
            >
                <x-slot:actions>
                    <x-button label="Zurück" icon="o-arrow-left" link="{{ route('arbeitsgruppen.index') }}" wire:navigate class="btn-ghost" />
                </x-slot:actions>
            </x-ui.page-header>

            @if (session('status'))
                <x-alert icon="o-check-circle" class="alert-success" role="status">{{ session('status') }}</x-alert>
            @endif
            @error('team', 'removeTeamMember')
                <x-alert icon="o-exclamation-triangle" class="alert-error" role="alert">{{ $message }}</x-alert>
            @enderror

            <x-ui.panel title="Stammdaten" description="Bearbeite Name, Leitung, Beschreibung, Mailadresse und den wiederkehrenden Termin der AG.">
                <x-form method="POST" action="{{ route('arbeitsgruppen.update', $team) }}" no-separator enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="space-y-4">
                    <x-input
                        name="{{ $isAdmin ? 'name' : '' }}"
                        label="Name der AG"
                        value="{{ old('name', $team->name) }}"
                        required
                        :disabled="!$isAdmin"
                    />
                    @unless($isAdmin)
                        <input type="hidden" name="name" value="{{ old('name', $team->name) }}">
                    @endunless

                    @php
                        $userOptions = $users->map(fn($u) => ['id' => $u->id, 'name' => $u->name])->toArray();
                    @endphp
                    @if($isAdmin)
                        <x-select
                            name="leader_id"
                            label="AG-Leiter"
                            :options="$userOptions"
                            :value="old('leader_id', $team->user_id)"
                            required
                        />
                    @else
                        <div>
                            <label class="fieldset-legend">AG-Leiter</label>
                            <select disabled class="select select-bordered w-full opacity-60">
                                @foreach($users as $member)
                                    <option value="{{ $member->id }}" @selected(old('leader_id', $team->user_id) == $member->id)>{{ $member->name }}</option>
                                @endforeach
                            </select>
                            <input type="hidden" name="leader_id" value="{{ old('leader_id', $team->user_id) }}">
                        </div>
                    @endif

                    <x-textarea
                        name="description"
                        label="Beschreibung"
                        rows="3"
                    >{{ old('description', $team->description) }}</x-textarea>

                    <x-input
                        name="email"
                        label="E-Mail-Adresse"
                        type="email"
                        value="{{ old('email', $team->email) }}"
                    />

                    <x-input
                        name="meeting_schedule"
                        label="Wiederkehrender Termin"
                        value="{{ old('meeting_schedule', $team->meeting_schedule) }}"
                    />

                    <fieldset class="fieldset py-0">
                        <legend class="fieldset-legend mb-0.5">Logo</legend>
                        <input type="file" name="logo" accept="image/*" class="file-input file-input-bordered w-full" />
                        @error('logo')
                            <p class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </fieldset>
                </div>

                <x-slot:actions>
                    <x-button label="Abbrechen" link="{{ route('arbeitsgruppen.index') }}" wire:navigate class="btn-ghost" />
                    <x-button label="Speichern" type="submit" class="btn-primary" icon="o-check" />
                </x-slot:actions>
                </x-form>
            </x-ui.panel>

            {{-- Mitglieder-Tabelle --}}
            <x-ui.panel title="Mitglieder" description="Aktuelle Besetzung der Arbeitsgruppe inklusive Rollen. Hier kannst du Mitwirkende hinzufügen und entfernen.">
                <div class="overflow-x-auto">
                <table class="table table-zebra mx-records">
                    <thead class="text-base-content">
                        <tr>
                            <th>Name</th>
                            <th>Rolle</th>
                            @if ($canRemoveMembers)
                                <th class="text-right">Aktion</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                    @forelse($team->users as $member)
                        <tr class="hover:bg-base-200">
                            <td>{{ $member->name }}</td>
                            <td>{{ $member->id === $team->user_id ? 'AG-Leiter' : 'Mitwirkender' }}</td>
                            @if ($canRemoveMembers)
                                <td class="text-right">
                                    @if ($member->id !== $team->user_id)
                                        <form method="POST" action="{{ route('arbeitsgruppen.remove-member', [$team, $member]) }}"
                                            data-testid="ag-remove-member"
                                            onsubmit="return confirm(@js($member->name.' aus der Arbeitsgruppe entfernen? Die Vereinsmitgliedschaft bleibt bestehen.'))">
                                            @csrf
                                            @method('DELETE')
                                            <x-button
                                                type="submit"
                                                icon="o-user-minus"
                                                class="btn-ghost btn-sm text-error"
                                                title="Entfernen"
                                                aria-label="{{ $member->name }} aus der Arbeitsgruppe entfernen"
                                            >
                                                <span class="hidden sm:inline">Entfernen</span>
                                            </x-button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canRemoveMembers ? 3 : 2 }}" class="text-center py-8 text-base-content/75">
                                <x-icon name="o-users" class="w-12 h-12 opacity-30 mx-auto" />
                                <p class="mt-2">Keine Mitglieder in dieser AG.</p>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
                </div>

                @can('addTeamMember', $team)
                    <x-form method="POST" action="{{ route('arbeitsgruppen.add-member', $team) }}" no-separator class="mt-4">
                        @csrf
                        <div class="flex flex-col sm:flex-row sm:items-end gap-2">
                            @php
                                $availableMemberOptions = $availableMembers->map(fn($u) => ['id' => $u->id, 'name' => $u->name])->toArray();
                            @endphp
                            <x-select
                                name="user_id"
                                label="Mitglied hinzufügen"
                                :options="$availableMemberOptions"
                                placeholder="Mitglied auswählen"
                                required
                                class="flex-1"
                            />
                            <x-button label="Hinzufügen" type="submit" class="btn-primary" icon="o-plus" />
                        </div>
                        @error('user_id', 'addTeamMember')
                            <p class="mt-1 text-sm text-error">{{ $message }}</p>
                        @enderror
                    </x-form>
                @endcan
            </x-ui.panel>
        </div>
    </x-member-page>
</x-member-layout>
