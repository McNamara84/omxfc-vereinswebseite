<x-member-layout>
    <x-member-page class="max-w-5xl">
        <x-ui.page-header title="Ausrüstung verwalten" eyebrow="AG Rollenspiel" description="Inventar, Munition, Spielgeld und Handel der Charaktere verwalten." />
        <div class="mx-columns-internal">
            <section class="mx-sheet">
                <h2>Inventare</h2>
                <form method="GET" class="mb-5 flex flex-wrap items-end gap-3">
                    <label class="fieldset grow">Charakter oder Besitzer suchen
                        <input class="input w-full" type="search" name="search" maxlength="100" value="{{ $search }}">
                    </label>
                    <button class="btn btn-outline">Suchen</button>
                </form>
                @forelse ($characters as $character)
                    <x-einschlag.management-link :href="route('rpg.inventory.show', $character)" icon="o-user"
                        :title="$character->displayName()" :description="$character->user->nicknameOrName()" />
                @empty
                    <p>Keine passenden Charaktere vorhanden.</p>
                @endforelse
                {{ $characters->links() }}
            </section>
            <aside class="mx-sheet">
                <h2>Aktionen</h2>
                @can('manage-rpg-items')
                    <a class="mx-row-link" href="{{ route('rpg.items.index') }}">Gegenstände verwalten</a>
                @endcan
                <a class="mx-row-link" href="{{ route('rpg.characters.index') }}">Meine Charaktere</a>
            </aside>
        </div>
    </x-member-page>
</x-member-layout>
