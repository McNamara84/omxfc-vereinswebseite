@php
    $home = request()->routeIs('home');
    $membership = request()->routeIs('mitglied.werden');
    $onHero = $home || $membership || request()->routeIs('kontakt');
    $links = $membership
        ? ['#vorteile' => 'Vorteile', '#baxx' => 'Baxx', '#fragen' => 'Häufige Fragen']
        : [
            ($home ? '#verein' : route('verein')) => 'Der Verein',
            ($home ? '#fanprojekte' : route('arbeitsgruppen')) => 'Fanprojekte',
            route('termine') => 'Termine',
            route('chronik') => 'Chronik',
        ];
@endphp
<header @class(['mx-header', 'mx-header--hero' => $onHero && ! $canAccessMembers])
    x-data="{ mobileOpen: false }"
    x-on:keydown.escape="if (mobileOpen) { $event.stopPropagation(); mobileOpen = false; $el.querySelector('.mx-toggle').focus() }"
    x-on:livewire:navigating.document="mobileOpen = false"
    x-on:navigation-search-opening.window="mobileOpen = false"
    x-on:resize.window="if (window.innerWidth >= 1100) mobileOpen = false">
    <nav aria-label="Hauptnavigation" class="mx-navbar" x-trap.inert.noscroll.noautofocus="mobileOpen">
        <a href="{{ $publicHome }}" wire:navigate class="mx-brand" aria-label="Öffentliche Startseite" data-testid="navigation-brand-link">
            <img src="{{ asset('images/einschlag/omxfc-logo.png') }}" width="66" height="61" alt="OMXFC">
            <img src="{{ asset('images/einschlag/logo-mx14.webp') }}" width="145" height="57" alt="MADDRAX">
        </a>
        <div class="mx-navlinks" data-testid="nav-sections">
            @foreach($links as $href => $label)
                <a href="{{ $href }}" @if(!str_starts_with($href, '#')) wire:navigate @endif
                    @if(url()->current() === $href) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
        <div class="mx-actions">
            <x-ui.search-trigger />
            @if($canAccessMembers)
                <a href="{{ route('dashboard') }}" wire:navigate class="mx-member-link" data-testid="member-site-switch" aria-label="Zum Mitgliederbereich">
                    <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/>
                    </svg>
                    <span>Mitgliederbereich</span>
                </a>
            @endif
            @auth
                <livewire:navigation-menu variant="member-profile" :key="'public-profile-menu'" />
            @else
                <a href="{{ route('login') }}" wire:navigate class="mx-login" x-show="!mobileOpen">
                    <img alt="" src="{{ asset('images/einschlag/icons/login.svg') }}">
                    <span>Anmelden</span><span>Login</span>
                </a>
            @endauth
            <a class="mx-outline" href="{{ $membership ? '#antrag' : route('mitglied.werden') }}" @unless($membership) wire:navigate @endunless>
                {{ $membership ? 'Zum Antrag' : 'Mitglied werden' }}
            </a>
            <button type="button" class="mx-toggle" aria-controls="mobile-navigation" aria-expanded="false"
                x-on:click="mobileOpen = !mobileOpen" x-bind:aria-expanded="mobileOpen"
                data-tour-device="mobile" data-tour-key="mobile-menu-toggle" x-bind:data-tour-open="mobileOpen">
                <img alt="" x-show="!mobileOpen" src="{{ asset('images/einschlag/icons/menu.svg') }}">
                <img alt="" x-show="mobileOpen" x-cloak src="{{ asset('images/einschlag/icons/close.svg') }}">
                <span class="sr-only" x-text="mobileOpen ? 'Menü schließen' : 'Menü öffnen'">Menü öffnen</span>
            </button>
        </div>
        <div id="mobile-navigation" class="mx-mobile" x-cloak x-show="mobileOpen"
            data-testid="mobile-navigation-menu"
            x-on:click="if ($event.target.closest('a')) mobileOpen = false">
            <p class="mx-kicker" data-testid="mobile-nav-featured-heading">Vereinsmenü</p>
            <div class="mx-mobile-links" data-testid="nav-featured-links">
                <a href="{{ $publicHome }}" wire:navigate>Startseite</a>
                @foreach($navigation['sections'] as $group)
                    @foreach($group['items'] as $item)
                        <a href="{{ $item['href'] }}" wire:navigate>{{ $item['title'] }}</a>
                    @endforeach
                @endforeach
                @foreach($navigation['direct'] as $item)
                    <a href="{{ $item['href'] }}" wire:navigate>{{ $item['title'] }}</a>
                @endforeach
                <a href="{{ route('fanfiction.public') }}" wire:navigate>Fanfiction</a>
                @foreach($navigation['featured'] as $item)
                    <a href="{{ $item['href'] }}" wire:navigate @class(['mx-accent' => $item['accent']])>{{ $item['title'] }}</a>
                @endforeach
            </div>
            @guest
                <a href="{{ route('login') }}" wire:navigate class="mx-inline"><img alt="" src="{{ asset('images/einschlag/icons/menu-login.svg') }}">Anmelden</a>
            @endguest
            <div class="mx-legal">
                <a href="{{ route('impressum') }}" wire:navigate>Impressum</a>
                <a href="{{ route('datenschutz') }}" wire:navigate>Datenschutz</a>
            </div>
        </div>
    </nav>
</header>
