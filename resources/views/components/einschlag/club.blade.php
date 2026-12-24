@props(['values', 'standalone' => false])
@php
    $photos = [
        'jahreshauptversammlung2025' => 'Jahreshauptversammlung / Aachen 2025',
        'maddraxcon2025-1' => 'MaddraxCon / Aachen 2025',
        'maddraxcon2025-2' => 'Workshop / Aachen 2025',
        'gruendungsversammlung' => 'Gründungsversammlung / Berlin 2023',
        'jahreshauptversammlung2024' => 'Jahreshauptversammlung / Köln 2024',
    ];
    $stats = config('content.home.stats');
    $groups = [['map', 'Regionen'], ['calendar', 'Treffen'], ['repeat', 'Romantauschbörse'], ['box', 'Fanprojekte']];
@endphp
<section id="verein" class="mx-surface mx-club">
    <div class="mx-frame">
        <div class="mx-split">
            <figure id="gallery" data-testid="home-gallery" role="region" aria-label="Treffen des Vereins" aria-roledescription="Bildergalerie"
                x-data="{ current: {{ $standalone ? 0 : 1 }}, count: {{ count($photos) }}, move(step) { this.current = (this.current + step + this.count) % this.count } }">
                @foreach($photos as $photo => $caption)
                    <picture x-show="current === {{ $loop->index }}" @if($loop->index !== ($standalone ? 0 : 1)) x-cloak @endif>
                        <img loading="lazy" src="{{ asset("images/einschlag/{$photo}.webp") }}" width="586" height="375" alt="{{ $caption }}">
                    </picture>
                @endforeach
                <figcaption class="mx-label">
                    <span aria-live="polite" x-text="@js(array_values($photos))[current]">{{ array_values($photos)[$standalone ? 0 : 1] }}</span>
                    <button type="button" aria-label="Vorheriges Bild" x-on:click="move(-1)">←</button>
                    <button type="button" aria-label="Nächstes Bild" x-on:click="move(1)">→</button>
                </figcaption>
            </figure>
            <div class="mx-intro">
                <p class="mx-kicker">Der Verein</p>
                @if($standalone)
                    <h1>Die Fans hinter den Romanen</h1>
                @else
                    <h2>Die Fans hinter den Romanen</h2>
                @endif
                <p>Mit wem redest du über das Ende des letzten Bands? Bei uns kannst du eine Rezension schreiben oder am Stammtisch weiterdiskutieren.
                    2023 gründeten wir den Verein in Berlin. @if($standalone) Unter den 14 Gründungsmitgliedern waren auch die MADDRAX-Autoren Lucy Guth und Michael Edelbrock. @endif
                </p>
                <div class="mx-links">
                    @unless($standalone)
                        <a class="mx-inline" href="{{ route('verein') }}" wire:navigate>Mehr zum Verein</a>
                    @endunless
                    <a class="mx-inline" href="{{ route('termine') }}" wire:navigate>Zu den Terminen</a>
                    <a class="mx-inline" href="{{ route('chronik') }}" wire:navigate>Zur Chronik</a>
                </div>
            </div>
        </div>
        <section id="zahlen" aria-labelledby="home-stats-heading" data-testid="home-stats">
            <h2 id="home-stats-heading" class="mx-rule">Unser Verein in Zahlen</h2>
            <div class="mx-stats">
                @foreach(array_slice($stats, 0, 4) as $stat)
                    <x-einschlag.stat :stat="$stat" :values="$values" />
                @endforeach
                @foreach(array_chunk(array_slice($stats, 4), 2) as $index => $pair)
                    <div class="mx-pair">
                        <p><x-einschlag.icon :name="$groups[$index][0]" />{{ $groups[$index][1] }}</p>
                        @foreach($pair as $stat)
                            <x-einschlag.stat :stat="$stat" :values="$values" />
                        @endforeach
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</section>
