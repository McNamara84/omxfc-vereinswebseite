@props(['title', 'intro', 'heading', 'art' => 'zugang'])
<x-app-layout :title="$title.' – Offizieller MADDRAX Fanclub e. V.'" :description="$intro">
    <x-slot:fullWidth></x-slot:fullWidth>
    <x-einschlag.banner :title="$title" :art="$art">{{ $intro }}</x-einschlag.banner>
    <div class="mx-frame mx-story mx-status-body mx-access">
        <section>
            <h2 class="mx-title">{{ $heading }}</h2>
            {{ $slot }}
        </section>
        <aside>
            <h2 class="mx-title">Weiter geht’s</h2>
            @guest
                <a href="{{ route('login') }}" wire:navigate>Zum Login</a>
                <a href="{{ route('mitglied.werden') }}" wire:navigate>Mitglied werden</a>
            @else
                <a href="{{ route('dashboard') }}" wire:navigate>Zur Kommandozentrale</a>
            @endguest
            <a href="{{ route('kontakt') }}" wire:navigate>Kontakt zum Vorstand</a>
        </aside>
    </div>
</x-app-layout>
