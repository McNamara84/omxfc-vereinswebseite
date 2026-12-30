<x-member-page class="rewards"
    x-data="{
        openLegacyWallet() {
            if (location.hash === '#bilanz' && !this.$wire.showHistory) this.$wire.set('showHistory', true)
        }
    }"
    x-init="openLegacyWallet()"
    x-on:hashchange.window="openLegacyWallet()"
    x-on:review-reward.window="$nextTick(() => $refs.purchase.showModal())"
    x-on:reward-unlocked.window="$nextTick(() => $refs.successHeading?.focus())">
    <header class="rewards-hero" data-section="{{ $section }}" data-testid="page-header">
        <div class="rewards-wrap">
            @if ($section === 'katalog')
                <span class="rewards-kicker">Mitgliederbereich</span>
            @else
                <a class="rewards-link" href="{{ route('rewards.index', $showHistory ? $parameters : $filters) }}" wire:navigate>
                    <img src="{{ asset('images/belohnungen/zurueck.svg') }}" alt="">
                    {{ $showHistory && isset($parameters['bereich']) ? ucfirst($parameters['bereich']) : 'Belohnungen' }}
                </a>
            @endif
            <h1>{{ $heading }}@if ($section === 'katalog')<span class="sr-only"> einlösen</span>@endif</h1>
            <div class="rewards-balance">
                <span class="rewards-price">
                    <picture>
                        <source media="(max-width: 600px)" srcset="{{ asset('images/belohnungen/baxx-mobil.svg') }}">
                        <img src="{{ asset('images/belohnungen/baxx.svg') }}" alt="">
                    </picture>
                    @if ($this->hasAvailableWallet)
                        <span>{{ $this->availableBaxx }} Baxx <span class="rewards-available">verfügbar</span></span>
                    @else
                        Guthaben wird geprüft
                    @endif
                </span>
                @unless ($showHistory)
                    <a class="rewards-link rewards-account" href="{{ route('rewards.index', ['konto' => 1] + $parameters) }}" wire:navigate>
                        <span><span class="rewards-wide">Mein Baxx-</span>Konto</span>
                        <img src="{{ asset('images/belohnungen/pfeil.svg') }}" alt="">
                    </a>
                @endunless
            </div>
        </div>
    </header>

    <div class="rewards-wrap rewards-content" wire:key="rewards-{{ $section }}">
        @if ($this->walletWarning)
            <div class="rewards-note" role="status">
                <strong>Dein Guthaben wird geprüft</strong>
                <p>{{ $this->walletWarning }} Bereits freigeschaltete Inhalte kannst du weiter öffnen.</p>
            </div>
        @endif
        @switch($section)
            @case('konto')
                @include('livewire.rewards.wallet')
                @break
            @case('maddraxiversum')
                @include('livewire.rewards.map')
                @break
            @case('statistiken')
                @include('livewire.rewards.statistics')
                @break
            @default
                @include('livewire.rewards.catalogue')
        @endswitch

        <footer class="rewards-footer">
            @if ($section === 'katalog' || $showHistory)
                <button type="button" class="rewards-link" x-on:click="$refs.help.showModal()" aria-haspopup="dialog">
                    So funktioniert das Belohnungssystem
                    <img src="{{ asset('images/belohnungen/vor.svg') }}" alt="">
                </button>
            @else
                <a class="rewards-link" href="{{ route('rewards.index') }}" wire:navigate>
                    Alle Belohnungen <img src="{{ asset('images/belohnungen/weiter.svg') }}" alt="">
                </a>
            @endif
            @unless ($showHistory)
                <a class="rewards-link rewards-accent" href="{{ route('todos.index') }}" wire:navigate>
                    Baxx verdienen <img src="{{ asset('images/belohnungen/vor.svg') }}" alt="">
                </a>
            @endunless
        </footer>
    </div>

    @include('livewire.rewards.help')
    @include('livewire.rewards.purchase')
</x-member-page>
