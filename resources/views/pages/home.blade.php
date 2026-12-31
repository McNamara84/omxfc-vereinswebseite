<x-app-layout title="Startseite – Offizieller MADDRAX Fanclub e. V." :description="$homeDescription">
    <section class="mx-hero mx-home">
        <img class="mx-cover" src="{{ asset('images/einschlag/waashton-2557.webp') }}" width="1672" height="941"
            alt="Matt und Aruula am Potomac vor den Ruinen von Waashton" fetchpriority="high">
        <div class="mx-frame mx-intro">
            <p class="mx-kicker">{{ $homeContent['hero']['eyebrow'] }}</p>
            <h1 aria-label="Willkommen im Jahr {{ \App\Support\StoryYear::current() }}">Willkommen<br> im Jahr <span class="mx-year"><span data-echo="{{ now()->year }}">{{ \App\Support\StoryYear::current() }}</span><span data-echo="{{ \App\Support\StoryYear::current() }}" aria-hidden="true">{{ now()->year }}</span><input type="checkbox" aria-label="Jahreswechsel anhalten" title="Jahreswechsel anhalten oder fortsetzen"></span></h1>
            <p>Tausche Romane und hör neue Fanhörbücher vorab. Als Mitglied hast du beim Fantreffen freien Eintritt.</p>
            <div class="mx-hero-actions">
                <a class="mx-cta" href="{{ route('mitglied.werden') }}" wire:navigate>Mitglied werden</a>
                <div><strong>Ab 12 € pro Jahr</strong><small>Beitrag selbst wählen</small></div>
            </div>
        </div>
        <div class="mx-frame mx-caption">
            <a href="#vorteile"><img src="{{ asset('images/einschlag/icons/down.svg') }}" alt="">Deine Vorteile</a>
            <span>Waashton <i></i> {{ \App\Support\StoryYear::current() }} n. Chr.</span>
        </div>
    </section>

    <x-einschlag.benefits />
    <x-einschlag.rewards :timeline="$timeline" />

    <section id="fanprojekte" class="mx-projects mx-paper">
        <div class="mx-frame">
            <p class="mx-kicker">Von Fans für Fans</p>
            <div class="mx-heading">
                <h2>Unsere Fanprojekte</h2>
                <a class="mx-inline" href="{{ route('arbeitsgruppen') }}" wire:navigate>Alle Arbeitsgruppen</a>
            </div>
            <div class="mx-project-list">
                @foreach([
                    ['Fan-Wiki', 'Maddraxikon', $projectContacts->get('MADDRAXIKON', route('arbeitsgruppen'))],
                    ['Hörbücher', 'EARDRAX', route('hoerbuecher.index')],
                    ['Weltkarte', 'MAPDRAX', $projectContacts->get('MAPDRAX', route('arbeitsgruppen'))],
                ] as [$category, $project, $url])
                    <a href="{{ $url }}" wire:navigate>
                        <span class="mx-label">0{{ $loop->iteration }} / {{ $category }}</span>
                        <h3>{{ $project }}</h3>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <x-einschlag.club :values="$statValues" />
    <x-einschlag.join />
    <div class="mx-frame mx-news">
        @if (app(\App\Support\Navigation\NavigationContext::class)->hasCurrentEvent())
            <a href="{{ route('veranstaltungen.aktuell') }}" wire:navigate>
                <img src="{{ asset('images/einschlag/icons/event.svg') }}" alt="">Aktuelle Veranstaltung
            </a>
        @endif
        @if($pollLabel)
            <a href="{{ route('umfrage.aktuell') }}" wire:navigate>
                <img src="{{ asset('images/einschlag/icons/poll.svg') }}" alt="">{{ $pollLabel }}
            </a>
        @endif
        <a href="{{ route('fanfiction.public') }}" wire:navigate>
            <img src="{{ asset('images/einschlag/icons/fanfiction.svg') }}" alt="">Fanfiction lesen
        </a>
    </div>
    <details class="mx-frame mx-reviews" id="latest-reviews-card">
        <summary>Letzte Rezensionen</summary>
        <livewire:home-reviews />
        <a class="mx-inline" href="{{ auth()->check() ? route('reviews.index') : route('mitglied.werden') }}" wire:navigate>Alle ansehen</a>
    </details>
    <x-einschlag.more />

    <script type="application/ld+json">
        {!! json_encode($structuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}
    </script>
</x-app-layout>
