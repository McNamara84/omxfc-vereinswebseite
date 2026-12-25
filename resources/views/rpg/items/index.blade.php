<x-member-layout>
    <x-member-page class="max-w-5xl">
        <x-ui.page-header title="Gegenstände verwalten" eyebrow="AG Rollenspiel" description="Eigene Ausrüstung nach dem Regelwerk entwerfen und als Startausrüstung freigeben." />
        <div class="mx-columns-internal">
            <section class="mx-sheet">
                <h2>Gegenstände</h2>
                @forelse ($types as $type)
                    @php
                        $version = $type->versions->firstWhere('version', $type->current_version);
                        $status = $type->archived ? 'Archiviert' : ($type->starting_equipment ? 'Als Startausrüstung freigegeben' : 'Nur spätere Vergabe');
                    @endphp
                    <x-einschlag.management-link :href="route('rpg.items.show', $type)" icon="o-cube"
                        :title="$version->definition['name']" :description="'Version '.$type->current_version.' · '.$status" />
                @empty
                    <p>Noch keine eigenen Gegenstände erstellt.</p>
                @endforelse
                {{ $types->links() }}
            </section>
            <aside class="mx-sheet">
                <h2>Aktionen</h2>
                <a class="btn btn-primary w-full" href="{{ route('rpg.items.create') }}">Neuen Gegenstand entwerfen</a>
                <a class="mx-row-link" href="{{ route('rpg.inventory.index') }}">Ausrüstung vergeben</a>
                <p class="mt-4 text-sm">Wähle einen Gegenstand aus, um die Versionen zu sehen oder die Freigabe anzupassen.</p>
            </aside>
        </div>
    </x-member-page>
</x-member-layout>
