<x-app-layout title="Fanfiction – Offizieller MADDRAX Fanclub e. V.">
    <x-einschlag.banner title="Fanfiction" art="zugang">
        Kurzgeschichten aus dem MADDRAX-Universum
    </x-einschlag.banner>
    <div class="mx-frame mx-story mx-status-body mx-teasers">
        <section>
            <h2 class="mx-title">Aus der Community</h2>
            @forelse ($fanfictions as $fanfiction)
                <article class="mx-teaser"
                    x-data="{ expanded: localStorage.getItem('fanfiction_{{ $fanfiction->id }}_expanded') === 'true' }">
                    @if ($fanfiction->photos && count($fanfiction->photos) > 0)
                        <img src="{{ App\Models\Fanfiction::photoUrl($fanfiction->photos[0], App\Enums\ImageVariant::Small) }}" alt="{{ $fanfiction->title }}" loading="lazy">
                    @endif
                    <div class="grow">
                        <span class="mx-label">
                            von {{ $fanfiction->author_display_name }}
                            @if ($fanfiction->published_at)
                                · {{ $fanfiction->published_at->format('d.m.Y') }}
                            @endif
                        </span>
                        <h3>{{ $fanfiction->title }}</h3>
                        <p x-show="!expanded">{{ Str::limit($fanfiction->teaser, 200) }}</p>
                        <p x-cloak x-show="expanded" id="teaser-{{ $fanfiction->id }}">{{ $fanfiction->teaser }}</p>
                        <div class="flex flex-wrap gap-4 mt-4">
                            <button type="button" class="mx-inline" aria-controls="teaser-{{ $fanfiction->id }}" x-bind:aria-expanded="expanded"
                                x-on:click="expanded = !expanded; localStorage.setItem('fanfiction_{{ $fanfiction->id }}_expanded', expanded)"
                                x-text="expanded ? 'Weniger anzeigen' : 'Teaser erweitern'">Teaser erweitern</button>
                            <a class="mx-inline" href="{{ route('fanfiction.show', $fanfiction) }}">Vollständig lesen</a>
                        </div>
                    </div>
                </article>
            @empty
                <p>Noch keine Fanfiction. Es wurden noch keine Geschichten veröffentlicht.</p>
            @endforelse
            {{ $fanfictions->links() }}
        </section>
        <aside>
            <h2 class="mx-title">Weiterlesen</h2>
            @guest
                <p>Als Gast siehst du nur einen kurzen Teaser jeder Geschichte.</p>
                <a href="{{ route('login') }}" wire:navigate>Zum Weiterlesen anmelden</a>
                <a href="{{ route('mitglied.werden') }}" wire:navigate>Werde Mitglied</a>
            @else
                <a href="{{ route('fanfiction.index') }}" wire:navigate>Alle Geschichten</a>
            @endguest
        </aside>
    </div>
</x-app-layout>
