<x-member-page class="space-y-6">
    @php
        $romantauschSuccessMessage = session()->pull('romantausch.success');
        $successMessage = session('success') ?? $romantauschSuccessMessage;
    @endphp

    @if(session('warning'))
        <x-alert class="alert-warning mb-4" icon="o-exclamation-triangle" role="alert">{{ session('warning') }}</x-alert>
    @endif

    @if($successMessage)
        <x-alert class="alert-success mb-4" icon="o-check-circle" dismissible
                 role="alert" data-testid="flash-success">
            {{ $successMessage }}
        </x-alert>
    @endif

    <x-ui.page-header
        eyebrow="Tauschbörse & Sammler-Tools"
        title="Romantauschbörse"
        description="Biete einzelne Romane oder ganze Stapel an, gleiche offene Gesuche direkt ab und sammle Baxx über bestätigte Tauschaktionen."
        data-testid="page-title"
    >
        <x-slot:actions>
            <div class="flex flex-wrap gap-2 lg:justify-end">
                <a href="{{ route('romantausch.create-offer') }}" wire:navigate
                   class="inline-flex items-center justify-center rounded-full bg-primary px-4 py-2 text-sm font-semibold text-primary-content transition hover:bg-primary/85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-primary">
                    Angebot erstellen
                </a>
                <a href="{{ route('romantausch.create-request') }}" wire:navigate
                   class="inline-flex items-center justify-center rounded-full bg-neutral px-4 py-2 text-sm font-semibold text-neutral-content transition hover:bg-neutral/85 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-neutral">
                    Gesuch erstellen
                </a>
                <a href="{{ route('romantausch.create-bundle-offer') }}" wire:navigate
                   class="inline-flex items-center justify-center rounded-full border border-base-content/15 bg-base-100 px-4 py-2 text-sm font-semibold text-base-content transition hover:bg-base-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-base-content/30">
                    Stapel erstellen
                </a>
            </div>
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.error-summary />
    <nav class="mx-tabs mx-swap-nav" aria-label="Romantausch">
        @if ($activeSwaps->isNotEmpty())<a href="#treffer">Deine Matches</a>@endif
        @if (isset($bundles) && $bundles->isNotEmpty())<a href="#stapel">Stapel</a>@endif
        <a href="#angebote">Angebote</a>
        <a href="#gesuche">Gesuche</a>
        <a href="#verlauf">Abgeschlossen</a>
    </nav>

    <x-ui.panel aria-labelledby="swap-process-heading">
        <x-slot:header>
            <div>
                <p class="text-[0.68rem] font-semibold uppercase tracking-[0.24em] text-base-content/75">So funktioniert der Tausch</p>
                <h2 id="swap-process-heading" class="mt-2 text-xl font-semibold text-primary">
                    {{ $romantauschInfo['title'] }}
                </h2>
                <p class="mt-2 max-w-3xl text-sm text-base-content">
                    {{ $romantauschInfo['intro'] }}
                </p>
                <p class="mt-3 text-sm leading-relaxed text-base-content/72">
                    <x-romantausch-reward-rules :rules="$romantauschInfo['reward_rules']" />
                </p>
            </div>
        </x-slot:header>
        <ol class="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4" aria-label="{{ $romantauschInfo['steps_aria_label'] }}">
            <li class="flex h-full flex-col gap-3 rounded-lg border border-base-content/10 bg-base-100/60 p-4 ">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-primary text-sm font-semibold text-primary-content ">1</span>
                    <h3 class="text-lg font-semibold text-base-content">
                        {{ $romantauschInfo['steps']['offer']['title'] }}
                    </h3>
                </div>
                <p class="text-sm text-base-content">
                    {{ $romantauschInfo['steps']['offer']['description'] }}
                </p>
                <div class="mt-auto">
                    <a href="{{ route('romantausch.create-offer') }}" wire:navigate
                       class="inline-flex items-center justify-center rounded-md bg-primary px-4 py-2 text-sm font-semibold text-primary-content transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-primary hover:bg-primary/80 "
                       aria-label="{{ $romantauschInfo['steps']['offer']['cta_aria'] }}">
                        {{ $romantauschInfo['steps']['offer']['cta'] }}
                    </a>
                </div>
            </li>
            <li class="flex h-full flex-col gap-3 rounded-lg border border-base-content/10 bg-base-100/60 p-4 ">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-primary text-sm font-semibold text-primary-content ">2</span>
                    <h3 class="text-lg font-semibold text-base-content">
                        {{ $romantauschInfo['steps']['request']['title'] }}
                    </h3>
                </div>
                <p class="text-sm text-base-content">
                    {{ $romantauschInfo['steps']['request']['description'] }}
                </p>
                <div class="mt-auto">
                    <a href="{{ route('romantausch.create-request') }}" wire:navigate
                       class="inline-flex items-center justify-center rounded-md bg-neutral px-4 py-2 text-sm font-semibold text-neutral-content transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-neutral hover:bg-neutral/80"
                       aria-label="{{ $romantauschInfo['steps']['request']['cta_aria'] }}">
                        {{ $romantauschInfo['steps']['request']['cta'] }}
                    </a>
                </div>
            </li>
            <li class="flex h-full flex-col gap-3 rounded-lg border border-base-content/10 bg-base-100/60 p-4 ">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-primary text-sm font-semibold text-primary-content ">3</span>
                    <h3 class="text-lg font-semibold text-base-content">
                        {{ $romantauschInfo['steps']['match']['title'] }}
                    </h3>
                </div>
                <p class="text-sm text-base-content">
                    {{ $romantauschInfo['steps']['match']['description'] }}
                </p>
            </li>
            <li class="flex h-full flex-col gap-3 rounded-lg border border-base-content/10 bg-base-100/60 p-4 ">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-full bg-primary text-sm font-semibold text-primary-content ">4</span>
                    <h3 class="text-lg font-semibold text-base-content">
                        {{ $romantauschInfo['steps']['confirm']['title'] }}
                    </h3>
                </div>
                <p class="text-sm text-base-content">
                    {{ $romantauschInfo['steps']['confirm']['description'] }}
                </p>
            </li>
        </ol>
    </x-ui.panel>
    @if($activeSwaps->isNotEmpty())
        <x-ui.panel id="treffer" title="Deine Matches" description="Hier siehst du laufende Tauschaktionen mit direktem Kontakt und Abschlussbestätigung.">
            <p class="mb-4 text-base-content">Kontaktiert euch gegenseitig über die angezeigten Mailadressen und bestätigt anschließend den Tausch. Die aktuelle Baxx-Regel steht oben unter „So funktioniert der Tausch“.</p>
            <ul class="space-y-4">
                @foreach($activeSwaps as $swap)
                    <li class="bg-base-200 p-3 rounded">
                        <div class="font-semibold mb-1">
                            <a href="{{ route('romantausch.show-offer', $swap->offer) }}" wire:navigate class="text-primary hover:underline">{{ $swap->offer->series }} {{ $swap->offer->book_number }} - {{ $swap->offer->book_title }}</a>
                        </div>
                        <div class="text-sm text-base-content mb-2">
                            <a href="{{ route('profile.view', $swap->offer->user->id) }}" wire:navigate class="text-primary hover:underline">{{ $swap->offer->user->name }}</a> ({{ $swap->offer->user->email }}) ↔ <a href="{{ route('profile.view', $swap->request->user->id) }}" wire:navigate class="text-primary hover:underline">{{ $swap->request->user->name }}</a> ({{ $swap->request->user->email }})
                        </div>
                        @php $user = auth()->user(); @endphp
                        @if(($user->is($swap->offer->user) && !$swap->offer_confirmed) || ($user->is($swap->request->user) && !$swap->request_confirmed))
                            <button wire:click="confirmSwap({{ $swap->id }})" wire:confirm="Möchtest du diesen Tausch wirklich als abgeschlossen bestätigen?" wire:loading.attr="disabled" wire:target="confirmSwap({{ $swap->id }})" class="px-4 py-2 bg-primary text-primary-content rounded disabled:opacity-50">
                                <span wire:loading.remove wire:target="confirmSwap({{ $swap->id }})">Tausch abgeschlossen</span>
                                <span wire:loading wire:target="confirmSwap({{ $swap->id }})">
                                    <svg class="animate-spin inline h-4 w-4 mr-1" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                    Wird bestätigt…
                                </span>
                            </button>
                        @else
                            <p class="text-success">Bestätigt.</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-ui.panel>
    @endif

    {{-- Stapel-Angebote --}}
    @if(isset($bundles) && $bundles->isNotEmpty())
        <x-ui.panel id="stapel" title="Stapel-Angebote" description="Sammlungen mit mehreren Romanen, inklusive Bereichsangaben, Match-Hinweisen und ausklappbaren Detailansichten.">
            <x-slot:actions>
                <a href="{{ route('romantausch.create-bundle-offer') }}" wire:navigate
                   class="inline-flex items-center px-4 py-2 bg-neutral border border-transparent rounded-md font-semibold text-neutral-content hover:bg-neutral/80">
                    Stapel erstellen
                </a>
            </x-slot:actions>

            <ul class="space-y-4">
                @foreach($bundles as $bundle)
                    <li class="bg-base-200 rounded-lg overflow-hidden" data-bundle-id="{{ $bundle->bundle_id }}" data-book-numbers-display="{{ $bundle->book_numbers_display }}" data-testid="bundle-item" x-data="{ expanded: false }">
                        {{-- Zusammengeklappte Ansicht --}}
                        <div class="p-4">
                            <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
                                <div class="flex-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold text-base-content">{{ $bundle->series }}</span>
                                        <span class="text-sm text-base-content">({{ $bundle->total_count }} Romane)</span>
                                    </div>
                                    <p class="text-sm text-base-content mt-1 truncate" title="{{ $bundle->book_numbers_display }}">
                                        Nummern: {{ Str::limit($bundle->book_numbers_display, 50) }}
                                    </p>
                                    <div class="text-sm text-base-content mt-1">
                                        von <a href="{{ route('profile.view', $bundle->user->id) }}" wire:navigate class="text-primary hover:underline">{{ $bundle->user->name }}</a>
                                        • Zustand: {{ $bundle->condition_range }}
                                    </div>

                                    {{-- Match-Hinweis --}}
                                    @if($bundle->matching_count > 0)
                                        <div class="mt-2 inline-flex items-center gap-1.5 px-2.5 py-1 bg-success/10 text-success rounded-full text-sm font-medium">
                                            <svg class="w-4 h-4 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                            </svg>
                                            {{ $bundle->matching_count }} von {{ $bundle->total_count }} entsprechen deinen Gesuchen!
                                        </div>
                                    @endif
                                </div>

                                <div class="flex items-center gap-2 flex-shrink-0">
                                    @if((int) $bundle->user_id === (int) auth()->id())
                                        <a href="{{ route('romantausch.edit-bundle', $bundle->bundle_id) }}" wire:navigate
                                            class="px-3 py-1.5 text-sm bg-neutral text-neutral-content rounded hover:bg-neutral/80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-neutral">
                                            Bearbeiten
                                        </a>
                                    @endif
                                    <button type="button" @click="expanded = !expanded"
                                        class="px-3 py-1.5 text-sm border border-base-content/20 text-base-content  rounded hover:bg-base-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-base-content/30"
                                        :aria-expanded="expanded.toString()">
                                        <span x-show="!expanded">Details</span>
                                        <span x-show="expanded" x-cloak>Einklappen</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Aufgeklappte Details --}}
                        <div x-show="expanded" x-cloak x-collapse class="border-t border-base-content/10">
                            {{-- Fotos --}}
                            @if(count($bundle->photos ?? []) > 0)
                                <div class="p-4 bg-base-200 flex gap-3 overflow-x-auto">
                                    @foreach($bundle->photos as $photo)
                                        <img src="{{ \App\Models\BookOffer::photoUrl($photo, \App\Enums\ImageVariant::Small) }}"
                                            alt="Foto des Stapel-Angebots"
                                            class="w-24 h-24 object-cover rounded flex-shrink-0"
                                            loading="lazy">
                                    @endforeach
                                </div>
                            @endif

                            {{-- Romanliste --}}
                            <div class="p-4 max-h-64 overflow-y-auto">
                                <p class="text-sm font-medium text-base-content mb-2">Enthaltene Romane:</p>
                                <ul class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-2 text-sm">
                                    @foreach($bundle->offers as $offer)
                                        @php
                                            $isMatch = $bundle->matching_offers->contains('id', $offer->id);
                                        @endphp
                                        <li @class([
                                            'px-2 py-1.5 rounded flex items-center justify-between gap-2',
                                            'bg-success/10 text-success' => $isMatch,
                                            'bg-base-100 text-base-content' => !$isMatch,
                                        ])>
                                            <span class="truncate" title="{{ $offer->book_title }}">
                                                <strong>{{ $offer->book_number }}</strong> - {{ Str::limit($offer->book_title, 25) }}
                                            </span>
                                            @if($isMatch)
                                                <span class="text-xs bg-success/20 px-1.5 py-0.5 rounded">Match</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-ui.panel>
    @endif

    <!-- Angebote -->
    <x-ui.panel id="angebote" title="Einzelne Angebote" description="Alle offenen Einzelangebote mit Fotos, Zustandsangaben, Match-Hinweisen und Schnellzugriff auf Bearbeiten oder Löschen.">
        <x-slot:actions>
            <div class="flex gap-2">
                <a href="{{ route('romantausch.create-bundle-offer') }}" wire:navigate
                   class="inline-flex items-center px-4 py-2 bg-neutral border border-transparent rounded-md font-semibold text-neutral-content hover:bg-neutral/80 text-sm">
                    Stapel erstellen
                </a>
                <a href="{{ route('romantausch.create-offer') }}" wire:navigate
                   class="inline-flex items-center px-4 py-2 bg-primary border border-transparent rounded-md font-semibold text-primary-content hover:bg-primary/80 ">
                    Angebot erstellen
                </a>
            </div>
        </x-slot:actions>
        @if($offers->isEmpty())
            <p class="text-base-content">Keine Einzelangebote vorhanden.</p>
        @else
            <ul class="space-y-3">
                @foreach($offers as $offer)
                    @php
                        $bookDescription = trim($offer->series . ' ' . $offer->book_number . ' - ' . $offer->book_title);
                        $photos = $offer->photos ?? [];
                        $hasPhotos = count($photos) > 0;
                        $matchesRequest = $this->offerMatchesRequest($offer);
                    @endphp
                    <li class="bg-base-200 p-4 rounded">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                            <div class="flex w-full flex-col gap-3 sm:w-48"
                                @if($hasPhotos)
                                x-data="{
                                    isOpen: false,
                                    idx: null,
                                    photos: @js(collect($photos)->map(fn($p, $i) => [
                                        'src' => \App\Models\BookOffer::photoUrl($p, \App\Enums\ImageVariant::Large),
                                        'label' => 'Foto ' . ($i + 1) . ' von ' . $bookDescription,
                                    ])->values()),
                                    open(i) { this.idx = i; this.isOpen = true; },
                                    close() { this.isOpen = false; },
                                    prev() { this.idx = (this.idx - 1 + this.photos.length) % this.photos.length; },
                                    next() { this.idx = (this.idx + 1) % this.photos.length; },
                                }"
                                @endif
                            >
                                @if($hasPhotos)
                                    <ul class="grid grid-cols-3 gap-2 sm:grid-cols-2">
                                        @foreach($photos as $photoIndex => $photoPath)
                                            @php
                                                $thumbnailSrc = \App\Models\BookOffer::photoUrl($photoPath, \App\Enums\ImageVariant::Small);
                                                $photoNumber = $photoIndex + 1;
                                                $thumbnailLabel = "Foto {$photoNumber} von {$bookDescription}";
                                            @endphp
                                            <li>
                                                <button
                                                    type="button"
                                                    class="group relative block aspect-square w-full overflow-hidden rounded-md ring-1 ring-inset ring-base-content/10 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-primary"
                                                    @click="open({{ $photoIndex }})"
                                                >
                                                    <span class="sr-only">{{ $thumbnailLabel }} vergrößert anzeigen</span>
                                                    <img
                                                        src="{{ $thumbnailSrc }}"
                                                        alt="{{ $thumbnailLabel }}"
                                                        class="h-full w-full object-cover transition duration-200 group-hover:scale-105"
                                                        loading="lazy"
                                                    >
                                                </button>
                                            </li>
                                        @endforeach
                                    </ul>
                                    <p class="text-xs text-base-content">Zum Vergrößern ein Foto auswählen.</p>
                                    <div id="offer-{{ $offer->id }}-dialog-title" class="sr-only">Fotoansicht für {{ $bookDescription }}</div>
                                    <div
                                        x-show="isOpen"
                                        x-transition.opacity
                                        x-trap.noscroll.inert="isOpen"
                                        @keydown.escape.window="close()"
                                        @keydown.arrow-left.prevent="prev()"
                                        @keydown.arrow-right.prevent="next()"
                                        role="dialog"
                                        aria-modal="true"
                                        aria-labelledby="offer-{{ $offer->id }}-dialog-title"
                                        class="fixed inset-0 z-50"
                                        style="display: none;"
                                    >
                                        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
                                            <div class="absolute inset-0 bg-black/70" @click="close()" aria-hidden="true"></div>
                                            <div
                                                class="relative z-10 flex w-full max-w-3xl flex-col overflow-hidden rounded-lg bg-base-100 shadow-2xl outline-none focus-visible:outline-none"
                                                tabindex="-1"
                                            >
                                                <div class="flex items-center justify-between border-b border-base-content/10 bg-base-200 px-4 py-3">
                                                    <h3 class="text-sm font-semibold text-base-content">{{ $bookDescription }}</h3>
                                                    <button
                                                        type="button"
                                                        class="inline-flex items-center rounded-md p-2 text-base-content transition hover:text-base-content focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-primary"
                                                        @click="close()"
                                                        aria-label="Fotoansicht schließen"
                                                    >
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="h-5 w-5" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m6 6 12 12M18 6 6 18" />
                                                        </svg>
                                                    </button>
                                                </div>
                                                <div class="relative flex items-center justify-center bg-neutral px-8 py-10">
                                                    <button
                                                        type="button"
                                                        class="absolute left-2 top-1/2 -translate-y-1/2 rounded-full bg-base-100/90 p-2 text-base-content shadow transition hover:bg-base-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-primary disabled:pointer-events-none disabled:opacity-50"
                                                        @click="prev()"
                                                        :disabled="photos.length <= 1"
                                                        aria-label="Vorheriges Foto"
                                                    >
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="h-5 w-5" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 19.5-7.5-7.5 7.5-7.5" />
                                                        </svg>
                                                    </button>
                                                    <img
                                                        :src="photos[idx]?.src"
                                                        :alt="photos[idx]?.label"
                                                        class="max-h-[70vh] w-full max-w-2xl object-contain"
                                                    >
                                                    <button
                                                        type="button"
                                                        class="absolute right-2 top-1/2 -translate-y-1/2 rounded-full bg-base-100/90 p-2 text-base-content shadow transition hover:bg-base-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-primary disabled:pointer-events-none disabled:opacity-50"
                                                        @click="next()"
                                                        :disabled="photos.length <= 1"
                                                        aria-label="Nächstes Foto"
                                                    >
                                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="h-5 w-5" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                                        </svg>
                                                    </button>
                                                </div>
                                                <div class="flex items-center justify-between gap-3 border-t border-base-content/10 bg-base-200 px-4 py-3 text-xs text-base-content">
                                                    <span x-text="(idx + 1) + ' / ' + photos.length">1 / {{ count($photos) }}</span>
                                                    <span x-text="photos[idx]?.label">{{ "Foto 1 von {$bookDescription}" }}</span>
                                                </div>
                                                <div class="flex justify-end border-t border-base-content/10 bg-base-200 px-4 py-3">
                                                    <button
                                                        type="button"
                                                        class="inline-flex items-center rounded-md bg-primary px-3 py-1.5 text-sm font-semibold text-primary-content shadow-sm transition hover:bg-primary/80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-primary"
                                                        @click="close()"
                                                    >
                                                        Schließen
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div
                                        class="flex h-24 w-24 items-center justify-center rounded-md border border-dashed border-base-content/20 bg-gradient-to-br from-base-200 to-base-300 text-center text-xs font-medium text-base-content shadow-sm"
                                        role="img"
                                        aria-label="Kein Foto vorhanden für {{ $bookDescription }}"
                                    >
                                        <div class="flex flex-col items-center gap-1">
                                            <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 16.5V7.125c0-.621.504-1.125 1.125-1.125H6.75m0 0L9 3.75h6l2.25 2.25m-11.25 0h11.25c.621 0 1.125.504 1.125 1.125V16.5c0 .621-.504 1.125-1.125 1.125H4.125A1.125 1.125 0 0 1 3 16.5Zm3.75-.375h.008v.008H6.75v-.008Zm0 0a2.625 2.625 0 1 0 5.25 0 2.625 2.625 0 0 0-5.25 0Zm9.75-7.5h.008v.008h-.008v-.008Z" />
                                            </svg>
                                            <span class="leading-tight">Kein Foto</span>
                                        </div>
                                    </div>
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="flex flex-col gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="font-medium text-base-content">{{ $offer->series }} {{ $offer->book_number }} - {{ $offer->book_title }}</p>
                                        @if($matchesRequest)
                                            <span class="inline-flex items-center gap-1.5 rounded-full bg-success/10 px-2.5 py-1 text-xs font-semibold text-success ring-1 ring-inset ring-success/60">
                                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="h-3.5 w-3.5" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75 9 17.25l10.5-10.5" />
                                                </svg>
                                                <span>Passt zu deinem Gesuch</span>
                                            </span>
                                        @endif
                                    </div>
                                    <p class="text-sm text-base-content">Zustand: {{ $offer->condition }}</p>
                                    <p class="text-sm text-base-content">von <a href="{{ route('profile.view', $offer->user->id) }}" wire:navigate class="text-primary hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-primary">{{ $offer->user->name }}</a></p>
                                </div>
                                @if(auth()->id() === $offer->user_id)
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('romantausch.edit-offer', $offer) }}" wire:navigate class="inline-flex items-center gap-2 rounded px-3 py-1.5 text-sm font-semibold text-primary border border-transparent hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-primary" aria-label="Angebot bearbeiten: {{ $offer->series }} {{ $offer->book_number }}">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.862 4.487z" />
                                            </svg>
                                            <span>Bearbeiten</span>
                                        </a>
                                        <button wire:click="deleteOffer({{ $offer->id }})" wire:confirm="Möchtest du dieses Angebot wirklich löschen?" wire:loading.attr="disabled" wire:target="deleteOffer({{ $offer->id }})" class="inline-flex items-center gap-2 rounded px-3 py-1.5 text-sm font-semibold text-error border border-transparent hover:border-error focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-error disabled:opacity-50">
                                            <svg wire:loading.remove wire:target="deleteOffer({{ $offer->id }})" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                            </svg>
                                            <svg wire:loading wire:target="deleteOffer({{ $offer->id }})" class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                            <span>Löschen</span>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.panel>
    <!-- Gesuche -->
    <x-ui.panel id="gesuche" title="Aktuelle Gesuche" description="Gesuchte Romane mit Mindestzustand und Live-Hinweisen, sobald eines deiner Angebote dazu passt.">
        <x-slot:actions>
            <a href="{{ route('romantausch.create-request') }}" wire:navigate
               class="inline-flex items-center px-4 py-2 bg-neutral border border-transparent rounded-md font-semibold text-neutral-content hover:bg-neutral/80">
                Gesuch erstellen
            </a>
        </x-slot:actions>
        @if($requests->isEmpty())
            <p class="text-base-content">Keine Gesuche vorhanden.</p>
        @else
            <ul class="space-y-3">
                @foreach($requests as $request)
                    @php $matchesOffer = $this->requestMatchesOffer($request); @endphp
                    <li class="bg-base-200 rounded p-4">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="flex flex-col gap-2">
                                <span class="font-medium text-base-content">{{ $request->series }} {{ $request->book_number }} - {{ $request->book_title }} ({{ $request->condition }} oder besser)</span>
                                @if($matchesOffer)
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-info/10 px-2.5 py-1 text-xs font-semibold text-info ring-1 ring-inset ring-info/60">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" class="h-3.5 w-3.5" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6A2.25 2.25 0 0 0 5.25 5.25v13.5A2.25 2.25 0 0 0 7.5 21h9a2.25 2.25 0 0 0 2.25-2.25V9h-3Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 7.5h3" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 10.5h6" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 13.5h6" />
                                        </svg>
                                        <span>Passt zu deinem Angebot</span>
                                    </span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="text-sm text-base-content">von <a href="{{ route('profile.view', $request->user->id) }}" wire:navigate class="text-primary hover:underline">{{ $request->user->name }}</a></span>
                                @if(auth()->id() === $request->user_id)
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('romantausch.edit-request', $request) }}" wire:navigate class="inline-flex items-center gap-2 rounded px-3 py-1.5 text-sm font-semibold text-primary border border-transparent hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-primary" aria-label="Gesuch bearbeiten: {{ $request->series }} {{ $request->book_number }}">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.862 4.487z" />
                                            </svg>
                                            <span>Bearbeiten</span>
                                        </a>
                                        <button wire:click="deleteRequest({{ $request->id }})" wire:confirm="Möchtest du dieses Gesuch wirklich löschen?" wire:loading.attr="disabled" wire:target="deleteRequest({{ $request->id }})" class="inline-flex items-center gap-2 rounded px-3 py-1.5 text-sm font-semibold text-error border border-transparent hover:border-error focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-error disabled:opacity-50">
                                            <svg wire:loading.remove wire:target="deleteRequest({{ $request->id }})" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                            </svg>
                                            <svg wire:loading wire:target="deleteRequest({{ $request->id }})" class="animate-spin h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                                            <span>Löschen</span>
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.panel>
    <!-- Abgeschlossene Tauschaktionen -->
    <x-ui.panel id="verlauf" title="Erfolgreiche Tauschaktionen" description="Abgeschlossene Tausche bleiben als Verlauf sichtbar und dokumentieren, welche Mitglieder wann erfolgreich getauscht haben.">
        @if($completedSwaps->isEmpty())
            <p class="text-base-content">Bisher wurden noch keine Tauschaktionen abgeschlossen.</p>
        @else
            <ul class="space-y-3">
                @foreach($completedSwaps as $swap)
                    <li class="bg-base-200 p-3 rounded">
                        <span class="font-semibold">{{ $swap->offer->series }} {{ $swap->offer->book_number }} - {{ $swap->offer->book_title }}</span><br>
                        Getauscht zwischen <a href="{{ route('profile.view', $swap->offer->user->id) }}" wire:navigate class="text-primary hover:underline">{{ $swap->offer->user->name }}</a> und <a href="{{ route('profile.view', $swap->request->user->id) }}" wire:navigate class="text-primary hover:underline">{{ $swap->request->user->name }}</a> am {{ $swap->completed_at->format('d.m.Y') }}
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.panel>
</x-member-page>
