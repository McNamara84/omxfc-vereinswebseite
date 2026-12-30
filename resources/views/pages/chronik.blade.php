<x-app-layout title="Chronik – Offizieller MADDRAX Fanclub e. V." description="Die wichtigsten Meilensteine des Offiziellen MADDRAX Fanclub e. V. seit seiner Gründung.">
    <x-einschlag.banner title="Unsere Chronik" art="chronik">
        Die Chronik des Offiziellen MADDRAX Fanclub e. V. von der Gründung bis zum ersten Regionalstammtisch.
    </x-einschlag.banner>
    <nav class="mx-frame mx-years" aria-label="Meilensteine des Vereins">
        <span class="mx-label">Direkt zum Jahr</span>
        @foreach ([2023, 2024, 2025] as $year)
            <a href="#jahr-{{ $year }}">{{ $year }} ↓</a>
        @endforeach
        <a href="{{ route('termine') }}" wire:navigate>Heute · Termine →</a>
    </nav>
    <div class="mx-frame mx-story mx-timeline" x-ref="timeline" x-data="{
        photos: [], current: 0, trigger: null,
        showPhoto(button) {
            this.photos = Array.from(this.$refs.timeline.querySelectorAll('[data-lightbox-webp]'));
            this.trigger = button;
            this.current = this.photos.indexOf(button);
            this.$refs.gallery.showModal();
        },
        move(step) { this.current = (this.current + step + this.photos.length) % this.photos.length }
    }">
        <h2 id="jahr-2023">2023</h2>
        <x-chronik-entry
            date="20. Mai 2023"
            :avif="asset('images/chronik/gruendungsversammlung.avif')"
            :webp="asset('images/chronik/gruendungsversammlung.webp')"
            alt="Gründungsversammlung in Berlin 2023"
        >
            <p>Der Verein <strong>Offizieller MADDRAX Fanclub</strong> wird gegründet. Die erste Version der Satzung wird beschlossen. 14 Gründungsmitglieder unterschreiben das Gründungsprotokoll und die Satzung. Holger wird zum 1. Vorsitzenden und Marko zum 2. Vorsitzenden gewählt. Zum Kassenwart wird Sebastian berufen.</p>
        </x-chronik-entry>

        <x-chronik-entry date="16. Oktober 2023">
            <p>Mit Lanthi tritt das zwanzigste Mitglied dem Verein bei. Gleichzeitig ist er auch das erste Mitglied, das nicht in Deutschland wohnhaft ist. Der OMXFC wird also international.</p>
        </x-chronik-entry>

        <h2 id="jahr-2024">2024</h2>
        <x-chronik-entry date="26. Januar 2024">
            <p>Um den Verein im Vereinsregister eintragen lassen zu können, werden in einer außerordentlichen Online-Mitgliederversammlung notwendige Satzungsänderungen beschlossen.</p>
        </x-chronik-entry>

        <x-chronik-entry date="5. März 2024">
            <p>Der Verein wird in das zuständige Vereinsregister am Amtsgericht Potsdam eingetragen.</p>
        </x-chronik-entry>

        <x-chronik-entry
            date="11. Mai 2024"
            :avif="asset('images/chronik/jahreshauptversammlung2024.avif')"
            :webp="asset('images/chronik/jahreshauptversammlung2024.webp')"
            alt="Jahreshauptversammlung in Köln 2024"
        >
            <p>Bei der ersten Jahreshauptversammlung wird ein neuer 2. Vorsitzender gewählt. Außerdem wird beschlossen, dass der Verein zukünftig das Fanhörbuch-Projekt EARDRAX übernehmen und unterstützen wird.</p>
        </x-chronik-entry>

        <x-chronik-entry date="18. Mai 2024">
            <p>Mit dem Hörbuch 27 "Ruf des Blutes" startet bereits die achte Produktion von EARDRAX. Gestartet wurde dieses Projekt am 13. Juli 2021 mit der ersten Folge der Hörbuch-Umsetzung des MADDRAX Bandes 16 "Die Heiler".</p>
        </x-chronik-entry>

        <x-chronik-entry date="17. August 2024">
            <p>EARDRAX veröffentlicht die erste Folge der Hörbuch-Sonderedition APOKALYPSE. Der elfte und letzte Teil erscheint pünktlich zum 25-jährigen Jubiläum der Heftserie am 8. Februar 2025.</p>
        </x-chronik-entry>

        <x-chronik-entry date="22. November 2024">
            <p>Von der Mitgliederversammlung wird Tanja zur 1. Vorsitzenden und Arndt zum 2. Vorsitzenden gewählt. Zum Kassenwart wird Markus berufen.</p>
        </x-chronik-entry>

        <h2 id="jahr-2025">2025</h2>
        <x-chronik-entry
            date="7. Februar 2025"
            :avif="asset('images/chronik/maddraxcon2025-1.avif')"
            :webp="asset('images/chronik/maddraxcon2025-1.webp')"
            alt="Fantreffen in Aachen 2025"
        >
            <p>In Aachen beginnt die erste MaddraxCon, die durch den Verein organisiert wurde, mit einem Icebreaker bei feinstem Absinth.</p>
        </x-chronik-entry>

        <x-chronik-entry
            date="8. Februar 2025"
            :avif="asset('images/chronik/maddraxcon2025-2.avif')"
            :webp="asset('images/chronik/maddraxcon2025-2.webp')"
            alt="Workshop auf der MaddraxCon 2025 in Aachen"
        >
            <p>Im Jugendhaus St. Hubertus in Aachen findet der zweite Tag der MaddraxCon zum 25-jährigen Jubiläum der Heftserie statt. Gleichzeitig erscheint der <a href="https://de.maddraxikon.com/index.php?title=Quelle:MX654" target="_blank" rel="noopener noreferrer" class="link link-primary">Jubiläumsband 654 "Metamorphose"</a> von <a href="https://de.maddraxikon.com/index.php?title=Oliver_M%C3%BCller" target="_blank" rel="noopener noreferrer" class="link link-primary">Oliver Müller</a>, dessen Handlung passend zur Con ebenfalls in Aachen spielt.</p>
            <p>An der Con nehmen Chefredakteur Michael "Mad Mike" Schönenbröcher und die Autoren Sascha Vennemann, Michael Edelbrock und Oliver Müller teil. Zeitgleich mit der Premiere auf YouTube wird den Besucher:innen der erste <a href="https://youtu.be/KfEpStNLYuM?si=oqNu66wsEt_ZYfux" target="_blank" rel="noopener noreferrer" class="link link-primary">Maddrax-Film "Der Kristall"</a> der Kurzfilmschmiede gezeigt.</p>
        </x-chronik-entry>

        <x-chronik-entry
            date="9. Februar 2025"
            :avif="asset('images/chronik/jahreshauptversammlung2025.avif')"
            :webp="asset('images/chronik/jahreshauptversammlung2025.webp')"
            alt="Jahreshauptversammlung in Aachen 2025"
        >
            <p>Mit der Jahreshauptversammlung endet die MaddraxCon in Aachen. Der Verein begrüßt die neuen Mitglieder und hat aktuell 34 Vereinsmitglieder. Jo Zybell und Ian Rolf Hill werden als Ehrenmitglieder aufgenommen.</p>
        </x-chronik-entry>

        <x-chronik-entry
            date="7. August 2025"
            :avif="asset('images/chronik/regionalstammtischbbb1.avif')"
            :webp="asset('images/chronik/regionalstammtischbbb1.webp')"
            alt="Teilnehmer des ersten MADDRAX-Regionalstammtischs Berlin-Brandenburg 2025"
        >
            <p>Der MADDRAX-Regionalstammtisch Berlin-Brandenburg findet zum ersten Mal statt.</p>
        </x-chronik-entry>

        <dialog role="dialog" aria-modal="true" class="mx-gallery" aria-labelledby="chronik-lightbox-title" x-ref="gallery"
            x-on:close="trigger?.focus({ preventScroll: true })" x-on:click.self="$el.close()"
            x-on:keydown.left.prevent="move(-1)" x-on:keydown.right.prevent="move(1)">
            <button type="button" class="mx-gallery-close" aria-label="Bild schließen" x-on:click="$refs.gallery.close()" autofocus>×</button>
            <template x-if="photos[current]">
                <figure>
                    <picture>
                        <source type="image/avif" x-bind:srcset="photos[current].dataset.lightboxAvif">
                        <img x-bind:src="photos[current].dataset.lightboxWebp" x-bind:alt="photos[current].dataset.lightboxAlt">
                    </picture>
                    <figcaption aria-live="polite">
                        <h2 id="chronik-lightbox-title" x-text="photos[current].dataset.lightboxAlt"></h2>
                        <span class="mx-label" x-text="photos[current].closest('article').querySelector('time').textContent"></span>
                    </figcaption>
                </figure>
            </template>
            <div>
                <button type="button" aria-label="Vorheriges Bild" x-on:click="move(-1)">←</button>
                <span x-text="(current + 1) + ' / ' + photos.length"></span>
                <button type="button" aria-label="Nächstes Bild" x-on:click="move(1)">→</button>
            </div>
        </dialog>
    </div>
    <x-einschlag.more />
</x-app-layout>
