<x-member-layout>
    <x-member-page>
        <x-ui.page-header
            eyebrow="Community"
            title="Fanfiction"
            description="Hier findest du Kurzgeschichten und Fanfiction aus dem MADDRAX-Universum, geschrieben von unseren Mitgliedern und Gastautoren."
            data-testid="page-title"
        >
            <x-slot:actions>
                @if ($walletWarning)
                    <x-badge value="Baxx-Guthaben wird geprüft" class="badge-warning" icon="o-exclamation-triangle" />
                @else
                    <x-badge value="{{ $availableBaxx }} Baxx verfügbar" class="badge-primary" icon="o-credit-card" />
                @endif
            </x-slot:actions>
        </x-ui.page-header>

        @if ($walletWarning)
            <x-alert icon="o-exclamation-triangle" class="alert-warning mb-6" dismissible>
                {{ $walletWarning }}
            </x-alert>
        @endif

        @if (($autoRefundedPurchases ?? 0) > 0)
            <x-alert icon="o-arrow-uturn-left" class="alert-info mb-6" dismissible>
                @if ($autoRefundedPurchases === 1)
                    Ein früherer Eigenkauf deiner Fanfiction wurde automatisch erstattet.
                @else
                    {{ $autoRefundedPurchases }} frühere Eigenkäufe deiner Fanfiction wurden automatisch erstattet.
                @endif
            </x-alert>
        @endif

        @if ($fanfictions->isEmpty())
            <x-ui.panel>
                <div class="text-center py-12">
                    <x-icon name="o-book-open" class="mx-auto h-12 w-12 text-base-content" />
                    <h3 class="mt-2 text-sm font-medium">Noch keine Fanfiction</h3>
                    <p class="mt-1 text-sm text-base-content">
                        Es wurden noch keine Geschichten veröffentlicht.
                    </p>
                </div>
            </x-ui.panel>
        @else
            <div class="space-y-6" data-fanfiction-list>
                @foreach ($fanfictions as $fanfiction)
                    @php
                        $isUnlocked = !$fanfiction->reward || in_array($fanfiction->id, $unlockedFanfictionIds);
                        $isOwnFanfiction = in_array($fanfiction->id, $ownFanfictionIds ?? [], true);
                    @endphp
                    <x-ui.panel x-data="{ expanded: false }" data-fanfiction-item>
                        {{-- Header mit Titel und Autor --}}
                        <header class="mb-4">
                            <h3 class="text-xl font-semibold mb-1 flex items-center gap-2">
                                <a href="{{ route('fanfiction.show', $fanfiction) }}" wire:navigate class="hover:text-primary transition-colors">
                                    {{ $fanfiction->title }}
                                </a>
                                @if ($fanfiction->reward)
                                    @if ($isOwnFanfiction)
                                        <x-badge value="Eigener Beitrag" class="badge-info badge-sm" icon="o-pencil-square" />
                                    @elseif ($isUnlocked)
                                        <x-badge value="Freigeschaltet" class="badge-success badge-sm" icon="o-lock-open" />
                                    @else
                                        <x-badge value="{{ $fanfiction->reward->cost_baxx }} Baxx" class="badge-warning badge-sm" icon="o-credit-card" />
                                    @endif
                                @else
                                    <x-badge value="Kostenlos" class="badge-success badge-sm" icon="o-gift" />
                                @endif
                            </h3>
                            <p class="text-sm text-base-content">
                                von <span class="font-medium">{{ $fanfiction->memberAuthorDisplayName() }}</span>
                                @if ($fanfiction->published_at)
                                    • {{ $fanfiction->published_at->format('d.m.Y') }}
                                @endif
                            </p>
                        </header>

                        {{-- Story-Inhalt --}}
                        <div class="fanfiction-content prose dark:prose-invert max-w-none">
                            {{-- Teaser (immer sichtbar) --}}
                            <div @if ($isUnlocked) x-show="!expanded" @endif data-fanfiction-teaser>
                                <p>{{ $fanfiction->teaser }}</p>
                            </div>

                            @if ($isUnlocked)
                                {{-- Vollständiger Inhalt (nur wenn freigeschaltet und aufgeklappt) --}}
                                <div x-show="expanded" x-cloak data-fanfiction-content>
                                    {!! $fanfiction->formatted_content !!}
                                </div>
                            @else
                                {{-- Hinweis auf Kauf --}}
                                <div class="mt-4 p-4 bg-base-200 rounded-lg text-center">
                                    <x-icon name="o-lock-closed" class="w-8 h-8 mx-auto mb-2 text-warning" />
                                    <p class="text-sm font-medium mb-2">Diese Geschichte kostet {{ $fanfiction->reward->cost_baxx }} Baxx</p>
                                    <x-button label="Zur Detailseite" icon="o-arrow-right" link="{{ route('fanfiction.show', $fanfiction) }}" wire:navigate class="btn-primary btn-sm" />
                                </div>
                            @endif
                        </div>

                        @if ($isUnlocked)
                            {{-- Bilder-Galerie (nur nicht-referenzierte Bilder, wenn aufgeklappt) --}}
                            @php $unreferencedPhotos = $fanfiction->getUnreferencedPhotos(); @endphp
                            @if (count($unreferencedPhotos) > 0)
                                <div x-show="expanded" x-cloak class="mt-6" data-fanfiction-gallery>
                                    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                                        @foreach ($unreferencedPhotos as $photo)
                                            <a href="{{ Storage::url($photo) }}" target="_blank"
                                                class="block aspect-square overflow-hidden rounded-lg hover:opacity-90 transition-opacity">
                                                <img src="{{ App\Models\Fanfiction::photoUrl($photo, App\Enums\ImageVariant::Small) }}"
                                                    alt="{{ $fanfiction->title }} – Bild {{ $loop->iteration }}"
                                                    class="w-full h-full object-cover">
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            {{-- Auf-/Zuklappen Button + Metadaten --}}
                            <div class="mt-4 flex items-center justify-between">
                                <x-button
                                    @click="expanded = !expanded"
                                    class="btn-ghost btn-sm"
                                    data-fanfiction-toggle
                                >
                                    <template x-if="!expanded">
                                        <span class="flex items-center gap-1">
                                            <x-icon name="o-chevron-down" class="w-4 h-4" />
                                            Geschichte aufklappen
                                        </span>
                                    </template>
                                    <template x-if="expanded">
                                        <span class="flex items-center gap-1">
                                            <x-icon name="o-chevron-up" class="w-4 h-4" />
                                            Geschichte zuklappen
                                        </span>
                                    </template>
                                </x-button>

                                <div class="flex items-center gap-4 text-sm text-base-content">
                                    <span class="flex items-center gap-1" data-comment-count>
                                        <x-icon name="o-chat-bubble-left-ellipsis" class="w-4 h-4" />
                                        {{ $fanfiction->comments_count ?? $fanfiction->comments->count() }}
                                    </span>
                                    @if ($fanfiction->photos && count($fanfiction->photos) > 0)
                                        <span class="flex items-center gap-1">
                                            <x-icon name="o-photo" class="w-4 h-4" />
                                            {{ count($fanfiction->photos) }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            {{-- Kommentarbereich --}}
                            <x-hr class="my-4" />
                            <div data-fanfiction-comments>
                                <h4 class="text-sm font-semibold mb-3">
                                    Kommentare ({{ $fanfiction->comments->count() }})
                                </h4>

                                @if ($fanfiction->comments->isEmpty())
                                    <p class="text-sm text-base-content">
                                        Noch keine Kommentare.
                                        <a href="{{ route('fanfiction.show', $fanfiction) }}" wire:navigate class="text-primary hover:underline">
                                            Sei der Erste!
                                        </a>
                                    </p>
                                @else
                                    <div class="space-y-3">
                                        @foreach ($fanfiction->comments->take(3) as $comment)
                                            @php $commentAuthorName = $comment->user?->nicknameOrName(); @endphp
                                            <div class="flex items-start gap-3 text-sm">
                                                <x-avatar value="{{ $commentAuthorName ? \Illuminate\Support\Str::substr($commentAuthorName, 0, 1) : '?' }}" class="!w-8 !h-8 !text-xs" />
                                                <div class="flex-grow min-w-0">
                                                    <p class="font-medium">
                                                        {{ $commentAuthorName ?? 'Unbekannt' }}
                                                        <span class="font-normal text-base-content">
                                                            • {{ $comment->created_at->diffForHumans() }}
                                                        </span>
                                                    </p>
                                                    <p class="text-base-content truncate">{{ $comment->content }}</p>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    @if ($fanfiction->comments->count() > 3)
                                        <x-button label="Alle {{ $fanfiction->comments->count() }} Kommentare anzeigen →" link="{{ route('fanfiction.show', $fanfiction) }}" wire:navigate class="btn-ghost btn-sm mt-3" />
                                    @endif
                                @endif
                            </div>
                        @endif
                    </x-ui.panel>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $fanfictions->links() }}
            </div>
        @endif
    </x-member-page>
</x-member-layout>
