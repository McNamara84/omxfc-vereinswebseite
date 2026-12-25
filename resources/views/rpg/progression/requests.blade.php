<x-member-layout>
    <x-member-page class="max-w-5xl">
        <x-ui.page-header title="Verbesserungen prüfen" eyebrow="AG Rollenspiel" description="Genehmige nur Änderungen, die aus dem Abenteuer heraus nachvollziehbar sind." />
        <div class="mx-columns-internal">
            <section class="mx-sheet">
                <h2>Offene Anträge</h2>
                @forelse ($requests as $advancement)
                    <x-einschlag.management-link :href="route('rpg.advancements.show', $advancement)" icon="o-document-text"
                        :title="$advancement->character->displayName().' · '.$advancement->cost.' EP'"
                        :description="$advancement->character->user->nicknameOrName().' · '.$advancement->created_at->format('d.m.Y H:i')" />
                @empty
                    <p>Keine offenen Anträge.</p>
                @endforelse
                {{ $requests->links() }}
            </section>
            <aside class="mx-sheet">
                <h2>Aktionen</h2>
                <a class="mx-row-link" href="{{ route('rpg.adventures.index') }}">Abenteuer und EP</a>
                <a class="mx-row-link" href="{{ route('rpg.characters.index') }}">Meine Charaktere</a>
            </aside>
        </div>
    </x-member-page>
</x-member-layout>
