<nav aria-label="Kopfleiste des Mitgliederbereichs">
    <div class="mx-member-bar">
        <div class="mx-bar-start">
            <x-mary-button
                type="button"
                icon="o-bars-3"
                class="btn-circle btn-ghost min-h-11 min-w-11 lg:hidden"
                data-testid="member-drawer-toggle"
                data-tour-key="mobile-menu-toggle"
                data-tour-device="mobile"
                aria-controls="member-drawer"
                aria-expanded="false"
                x-bind:aria-expanded="memberDrawerOpen.toString()"
                x-on:click="toggleMemberDrawer()"
                x-ref="memberDrawerToggle"
            >
                <span class="sr-only" x-text="memberDrawerOpen ? 'Hauptmenü schließen' : 'Hauptmenü öffnen'">Hauptmenü öffnen</span>
            </x-mary-button>

            <a
                href="{{ route('dashboard') }}"
                wire:navigate
                class="flex min-w-0 shrink-0 items-center gap-3 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary sm:shrink"
                data-testid="member-navigation-brand-link"
            >
                <img src="{{ asset('images/einschlag/omxfc-logo.png') }}" width="46" height="46" alt="OMXFC Mitgliederbereich">
                <img src="{{ asset('images/einschlag/logo-mx14.webp') }}" width="120" height="46" class="hidden lg:block" alt="Maddrax">
            </a>
        </div>

        <button type="button" class="mx-toggle-side hidden lg:grid" x-on:click="$dispatch('toggle-member-sidebar')"
            aria-label="Seitenleiste umschalten" aria-controls="mx-sidebar" title="Seitenleiste umschalten">
            <img src="{{ asset('images/einschlag/icons/sidebar.svg') }}" width="20" height="20" alt="">
        </button>
        <x-ui.search-trigger />
        <a href="{{ app(\App\Support\Navigation\NavigationContext::class)->publicHome(auth()->user()) }}" wire:navigate
                class="mx-return-site" aria-label="Zur öffentlichen Website"
                data-testid="public-site-switch" data-tour-key="public-site-switch">
            <span>Zur öffentlichen Website</span>
            <img alt="" src="{{ asset('images/einschlag/icons/arrow-up-right.svg') }}">
        </a>
        @auth
            @php($balance = app(\App\Services\RewardService::class)->getWalletState(auth()->user())['availableBaxx'])
            <a class="mx-wallet-link" href="{{ route('rewards.index', ['konto' => 1]) }}" wire:navigate
               x-data="{ balance: @js($balance) }"
               x-on:baxx-updated.window="balance = $event.detail.balance"
               x-bind:aria-label="(balance === null ? 'Baxx-Guthaben wird geprüft' : balance + ' Baxx verfügbar') + ' · Mein Baxx-Konto'"
               aria-label="{{ $balance === null ? 'Baxx-Guthaben wird geprüft' : $balance.' Baxx verfügbar' }} · Mein Baxx-Konto">
                <img alt="" src="{{ asset('images/einschlag/icons/credit.svg') }}">
                <span x-text="(balance ?? '–') + ' Baxx'">{{ $balance ?? '–' }} Baxx</span>
            </a>
            <livewire:navigation-menu variant="member-profile" :key="'member-profile-menu'" />
        @endauth
    </div>
</nav>
