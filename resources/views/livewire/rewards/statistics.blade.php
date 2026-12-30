<section>
    <h2 class="rewards-heading">Auswertungen</h2>
    <p>Schalte jede Statistik einzeln frei. Du kannst sie danach jederzeit wieder aufrufen.</p>
    @if ($filters)
        <a class="rewards-link rewards-accent" href="{{ route('rewards.index', ['bereich' => 'statistiken']) }}" wire:navigate>Alle Statistiken anzeigen</a>
    @endif
    <div class="rewards-list">
        @forelse ($this->matches->where('section', 'statistiken') as $offer)
            @include('livewire.rewards.item', ['row' => true])
        @empty
            <p>Keine passenden Statistiken gefunden.</p>
        @endforelse
    </div>
</section>
