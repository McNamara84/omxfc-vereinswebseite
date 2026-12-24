<x-member-layout>
    <x-member-page class="max-w-5xl">
        <x-ui.page-header title="Abenteuer und Erfahrungspunkte" eyebrow="AG Rollenspiel" description="Abgeschlossene Vergaben bleiben mit ihrer ursprünglichen Bewertung dokumentiert." />
        @include('rpg.progression.partials.messages')
        <div class="mx-columns-internal">
            <section class="mx-sheet">
                <h2>Abenteuer</h2>
                @forelse ($adventures as $adventure)
                    <x-einschlag.management-link :href="route('rpg.adventures.show', $adventure)" image="abenteuer"
                        :title="$adventure->title" :description="$adventure->completed_on->format('d.m.Y').' · '.$adventure->awards_count.' Charaktere'" />
                @empty
                    <p>Noch keine Abenteuer erfasst.</p>
                @endforelse
                {{ $adventures->links() }}
            </section>
            <aside class="mx-sheet">
                <h2>Aktionen</h2>
                <a class="btn btn-primary w-full" href="{{ route('rpg.adventures.create') }}">EP vergeben <x-icon name="o-arrow-right" /></a>
                <a class="mx-row-link" href="{{ route('rpg.advancements.index') }}">Verbesserungen prüfen</a>
                <a class="mx-row-link" href="{{ route('rpg.characters.index') }}">Meine Charaktere</a>
            </aside>
        </div>
    </x-member-page>
</x-member-layout>
