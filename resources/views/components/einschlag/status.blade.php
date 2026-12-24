@props(['title', 'intro'])
<x-app-layout :title="$title.' – Offizieller MADDRAX Fanclub e. V.'">
    <section class="mx-hero mx-status">
        <div class="mx-frame mx-intro">
            <a class="mx-back" href="{{ route('mitglied.werden') }}" wire:navigate>Mitglied werden</a>
            <h1>{{ $title }}</h1>
            <p>{{ $intro }}</p>
        </div>
    </section>
    <div class="mx-frame mx-status-body">
        <section>{{ $slot }}</section>
        <aside>
            <h2 class="mx-title">Noch Fragen?</h2>
            <a href="{{ route('kontakt') }}" wire:navigate>Kontakt zum Vorstand</a>
            <a href="{{ route('satzung') }}" wire:navigate>Zur Satzung</a>
            <a href="{{ route('termine') }}" wire:navigate>Nächstes Treffen entdecken</a>
            <a href="{{ route('home') }}" wire:navigate>Zurück zur Startseite</a>
        </aside>
    </div>
</x-app-layout>
