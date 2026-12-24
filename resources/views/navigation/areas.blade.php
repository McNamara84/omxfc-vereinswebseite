<x-member-layout title="Alle Bereiche – Offizieller MADDRAX Fanclub e. V.">
    @php
        $context = app(\App\Support\Navigation\NavigationContext::class);
        $builder = app(\App\Support\Navigation\NavigationBuilder::class);
        $navigation = $builder->build(auth()->user(), $context->polls(), 'member');
        $unlocked = $builder->unlocked(auth()->user(), $navigation);
    @endphp
    <header class="mx-command-hero">
        <a class="mx-back" href="{{ route('dashboard') }}" wire:navigate>Zur Kommandozentrale</a>
        <h1>Alle Bereiche</h1>
        <p>Hier findest du die Angebote des Vereins und deiner Arbeitsgruppen.</p>
    </header>
    <div class="mx-command-grid mx-areas">
        <section>
            <button type="button" class="mx-outline" x-data x-on:click="$dispatch('mary-search-open')">
                <x-mary-icon name="o-magnifying-glass" class="size-5" /> Menü durchsuchen
            </button>
            <h2 class="mx-title">Bereiche</h2>
            <div class="mx-tile">
                @foreach (array_merge($navigation['featured'], $navigation['direct']) as $entry)
                    <a href="{{ $entry['href'] }}" wire:navigate><x-mary-icon :name="$entry['icon']" /> {{ $entry['title'] }}</a>
                @endforeach
                @foreach ($navigation['sections'] as $section)
                    <details>
                        <summary><x-mary-icon :name="$section['icon']" /> {{ $section['title'] }}</summary>
                        @foreach ($section['items'] as $entry)
                            <a href="{{ $entry['href'] }}" wire:navigate>{{ $entry['title'] }}</a>
                        @endforeach
                    </details>
                @endforeach
            </div>
        </section>
        <aside>
            <h2 class="mx-title">Mein Konto</h2>
            <div class="mx-tile">
                <a href="{{ route('profile.show') }}" wire:navigate>Mein Profil</a>
                <a href="{{ route('profile.show') }}#arbeitsgruppen" wire:navigate>Meine Gruppen</a>
                <a href="{{ route('rewards.index') }}" wire:navigate>Belohnungen</a>
                <a href="{{ $context->publicHome(auth()->user()) }}" wire:navigate>Öffentliche Startseite</a>
            </div>
            @if ($unlocked)
                <h2 class="mx-title">Meine Zugänge</h2>
                <div class="mx-tile">
                    @foreach ($unlocked as $entry)
                        <a href="{{ $entry['href'] }}" wire:navigate>{{ $entry['title'] }}</a>
                    @endforeach
                </div>
            @endif
        </aside>
    </div>
</x-member-layout>
