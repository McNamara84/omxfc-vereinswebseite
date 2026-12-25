<x-member-layout>
    <x-member-page class="max-w-6xl">
        <x-ui.page-header
            eyebrow="RPG"
            title="Meine Charaktere"
            description="Verwalte deine gespeicherten RPG-Charaktere und öffne sie jederzeit wieder als PDF-Charakterbogen."
            data-testid="rpg-characters-header"
        >
            <x-slot:actions>
                @can('manage-rpg-experience')
                    <a href="{{ route('verwaltung.spielleitung') }}" class="btn btn-primary" wire:navigate>Spielleitung</a>
                @endcan
                @can('access-rpg-checks')
                    @can('access-rpg-combats')<a href="{{ route('rpg.combats.index') }}" class="btn btn-outline">Übungskämpfe</a>@endcan
                    <a href="{{ route('rpg.checks.index') }}" class="btn btn-outline">Proben</a>
                @endcan
                <a href="{{ route('rpg.char-editor') }}" class="btn btn-primary">
                    <x-icon name="o-plus" class="h-4 w-4" />
                    Neuer Charakter
                </a>
            </x-slot:actions>
        </x-ui.page-header>

        @if(session('success'))
            <div class="alert alert-success mt-6" data-testid="rpg-character-success">
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('info'))
            <div class="alert alert-info mt-6" role="status"><span>{{ session('info') }}</span></div>
        @endif

        @if($errors->any())
            <div class="alert alert-error mt-6" data-testid="rpg-character-errors">
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @can('manage-rpg-npcs')
            <x-ui.panel class="mt-6" title="NSCs der AG" description="Gemeinsamer Bestand ohne Slot- oder Baxx-Kosten. Entscheidungen trifft ausschließlich die aktuelle AG-Leitung.">
                @forelse($npcs as $npc)
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-base-300 py-3" data-testid="npc-row">
                        <span>{{ $npc->displayName() }} · {{ $npc->profile['npc']['template_name'] }} {{ $npc->configuration['rank'] ?? '' }}</span>
                        <div class="flex gap-2"><a class="btn btn-ghost btn-sm" href="{{ route('rpg.npcs.show', $npc) }}">Anzeigen</a><a class="btn btn-primary btn-sm" href="{{ route('rpg.combats.create', ['npc_id' => $npc->id]) }}">Herausfordern</a></div>
                    </div>
                @empty<p>Noch keine NSCs erstellt.</p>@endforelse
            </x-ui.panel>
        @endcan
        <div class="mt-6 mx-columns-internal">
            <x-ui.panel title="Gespeicherte Charaktere" description="Der erste Speicherplatz ist kostenlos. Gelöschte Charaktere geben ihren belegten Slot wieder frei.">
                @if($characters->isEmpty())
                    <x-ui.empty-state
                        title="Noch keine Charaktere gespeichert"
                        description="Erstelle im Charakter-Editor deinen ersten Charakter und speichere ihn anschließend hier ab."
                        icon="o-document-text"
                    />
                @else
                    <div class="overflow-x-auto">
                        <table class="table" data-testid="rpg-characters-table">
                            <thead>
                                <tr>
                                    <th>Charakter</th>
                                    <th>Rasse</th>
                                    <th>Kultur</th>
                                    <th>Gespeichert</th>
                                    <th>Erfahrung</th>
                                    <th class="text-right">Aktionen</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($characters as $character)
                                    @php($characterPayload = $character->payload['character'] ?? [])
                                    <tr data-testid="rpg-character-row">
                                        <td>
                                            <div class="font-medium text-base-content">{{ $character->displayName() }}</div>
                                            <div class="text-xs text-base-content/75">{{ $characterPayload['player_name'] ?? '' }}</div>
                                        </td>
                                        <td>{{ $characterPayload['race'] ?? '' }}</td>
                                        <td>{{ $characterPayload['culture'] ?? '' }}</td>
                                        <td>{{ $character->created_at?->format('d.m.Y H:i') }}</td>
                                        <td>{{ (int) $character->experience_balance }} EP @if($character->has_pending_advancement)<span class="badge badge-outline">Zur Prüfung</span>@endif</td>

                                        <td>
                                            <div class="flex flex-wrap justify-end gap-2">
                                                @can('improve', $character)
                                                    <a href="{{ route('rpg.characters.improve', $character) }}" class="btn btn-primary btn-sm">Charakter verbessern</a>
                                                @endcan
                                                <a href="{{ route('rpg.characters.history', $character) }}" class="btn btn-ghost btn-sm">Verlauf</a>
                                                <a href="{{ route('rpg.inventory.show', $character) }}" class="btn btn-ghost btn-sm">Ausrüstung ansehen</a>
                                                <a href="{{ route('rpg.characters.pdf', $character) }}" target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-sm" data-testid="rpg-character-pdf-button">
                                                    <x-icon name="o-document-text" class="h-4 w-4" />
                                                    PDF
                                                </a>
                                                <form method="POST" action="{{ route('rpg.characters.destroy', $character) }}" onsubmit="return confirm('Diesen Charakter wirklich löschen?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-ghost btn-sm text-error" data-testid="rpg-character-delete-button">
                                                        <x-icon name="o-trash" class="h-4 w-4" />
                                                        Löschen
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    @can('rename', $character)
                                        <tr>
                                            <td colspan="6" class="pt-0">
                                                @include('rpg.characters.partials.rename')
                                            </td>
                                        </tr>
                                    @endcan
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.panel>

            <aside class="space-y-4">
                <x-ui.panel title="Speicher-Slots" description="Zusätzliche Slots kosten jeweils {{ $slotSummary['slot_cost_baxx'] }} Baxx.">
                    <dl class="space-y-3 text-sm" data-testid="rpg-character-slot-summary">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-base-content/70">Belegt</dt>
                            <dd class="font-semibold">{{ $slotSummary['used_slots'] }} / {{ $slotSummary['total_slots'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-base-content/70">Freie Slots</dt>
                            <dd class="font-semibold">{{ $slotSummary['free_slots'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-base-content/70">Gekauft</dt>
                            <dd class="font-semibold">{{ $slotSummary['purchased_slots'] }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-base-content/70">Verfügbare Baxx</dt>
                            <dd class="font-semibold">{{ $slotSummary['available_baxx'] ?? '-' }}</dd>
                        </div>
                    </dl>

                    @if($slotSummary['wallet_warning'])
                        <p class="mt-4 rounded-md border border-warning/30 bg-warning/10 p-3 text-sm text-warning">
                            {{ $slotSummary['wallet_warning'] }}
                        </p>
                    @endif

                    <form method="POST" action="{{ route('rpg.characters.slots.purchase') }}" class="mt-5">
                        @csrf
                        <button
                            type="submit"
                            class="btn btn-primary w-full"
                            @disabled(! $slotSummary['can_purchase_slot'])
                            onclick="return confirm('Einen weiteren Speicher-Slot für {{ $slotSummary['slot_cost_baxx'] }} Baxx kaufen?');"
                            data-testid="rpg-character-buy-slot-button"
                        >
                            <x-icon name="o-credit-card" class="h-4 w-4" />
                            Slot kaufen
                        </button>
                    </form>
                </x-ui.panel>
            </aside>
        </div>
        @can('manage-rpg-experience')
            <section class="mx-sheet mt-6">
                <h2>Spielleitung</h2>
                <nav aria-label="Aufgaben der Spielleitung" class="mx-jumps">
                    <a href="{{ route('rpg.adventures.create') }}">EP vergeben</a>
                    <a href="{{ route('rpg.advancements.index') }}">Verbesserungen prüfen</a>
                    @can('manage-rpg-items')<a href="{{ route('rpg.items.index') }}">Gegenstände verwalten</a>@endcan
                    @can('manage-rpg-npcs')<a href="{{ route('rpg.npcs.create') }}">NSC aus Regelwerk erstellen</a>@endcan
                    @can('manage-rpg-checks')<a href="{{ route('rpg.checks.create') }}">Probe anfordern</a>@endcan
                    @can('manage-rpg-inventory')<a href="{{ route('rpg.inventory.index') }}">Ausrüstung verwalten</a>@endcan
                </nav>
            </section>
        @endcan
    </x-member-page>
</x-member-layout>
