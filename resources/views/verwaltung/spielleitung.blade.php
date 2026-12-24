<x-member-layout>
    <x-member-page>
        <x-ui.page-header title="Spielleitung" description="Verwalte die Spielinhalte der AG Rollenspiel." />
        <div class="mx-columns-internal">
            <div class="mx-stack-internal">
                <section class="mx-sheet">
                    <h2>Spielrunde</h2>
                    <x-einschlag.management-link :href="route('rpg.adventures.index')" title="Abenteuer"
                        description="Rückblick und Belohnungen" image="abenteuer" />
                    <x-einschlag.management-link :href="route('rpg.checks.index')" title="Proben"
                        description="Teilnehmende und Würfe" icon="o-bolt" />
                    <x-einschlag.management-link :href="route('rpg.npcs.create')" title="Nichtspielerfiguren"
                        description="Figuren anlegen und umbenennen" icon="o-users" />
                </section>
                <section class="mx-sheet">
                    <h2>Ausrüstung</h2>
                    <x-einschlag.management-link :href="route('rpg.items.index')" title="Gegenstände"
                        description="Versionen und Freigaben" icon="o-cube" />
                    <x-einschlag.management-link :href="route('rpg.inventory.index')" title="Inventare"
                        description="Ausrüstung zuweisen" icon="o-document-text" />
                </section>
            </div>
            <aside class="mx-stack-internal">
                <section class="mx-sheet">
                    <h2>Offene Anträge</h2>
                    @forelse ($pending as $advancement)
                        <a class="mx-row-link" href="{{ route('rpg.advancements.show', $advancement) }}" wire:navigate>
                            {{ $advancement->character->displayName() }} · {{ $advancement->cost }} EP
                        </a>
                    @empty
                        <p>Keine offenen Anträge.</p>
                    @endforelse
                    <a class="btn btn-primary mt-4 w-full" href="{{ route('rpg.advancements.index') }}" wire:navigate>
                        Verbesserungen prüfen <x-icon name="o-arrow-right" />
                    </a>
                </section>
                <section class="mx-sheet">
                    <h2>Spielansicht</h2>
                    <a class="mx-row-link" href="{{ route('rpg.characters.index') }}" wire:navigate>Meine Charaktere</a>
                </section>
            </aside>
        </div>
    </x-member-page>
</x-member-layout>
