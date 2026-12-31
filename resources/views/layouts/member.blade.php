@php
    $pageNavigation = app(\App\Support\Navigation\PageNavigation::class)->resolve(auth()->user(), 'member');
    $title = $title ?? ($pageNavigation['title'] . ' – Offizieller MADDRAX Fanclub e. V.');
    $isMaddraxiversum = request()->routeIs('maddraxiversum.index');
    // Der Rahmen bleibt außerhalb der Livewire-Komponente beim Filtern und Paginieren bestehen.
    $managementArt = match (true) {
        request()->routeIs('admin.fanfiction.*') => 'waashton',
        request()->routeIs('verwaltung.spielleitung', 'rpg.adventures.*', 'rpg.npcs.*', 'rpg.items.*', 'rpg.inventory.*', 'rpg.advancements.*', 'rpg.checks.*') => 'rpg',
        request()->routeIs('admin.veranstaltungen.*', 'admin.fantreffen.*') => 'fest',
        request()->routeIs('arbeitsgruppen.index', 'arbeitsgruppen.create', 'arbeitsgruppen.edit', 'ag.index', 'todos.create', 'todos.edit', '3d-modelle.create', '3d-modelle.edit') => 'projekte',
        request()->routeIs('admin.messages.*', 'admin.meetings', 'admin.umfragen.*') => 'termine',
        request()->routeIs('verwaltung.index', 'verwaltung.antraege', 'admin.touren.*', 'teams.create', 'hoerbuecher.create', 'hoerbuecher.edit') => 'studio',
        request()->routeIs('teams.show') => 'ear0',
        request()->routeIs('admin.*', 'kassenbuch.*', 'newsletter.create', 'newsletter.archiv.admin.*', 'rewards.admin', 'rewards.admin.*', 'kompendium.admin', 'kompendium.admin.*') => 'archiv',
        default => null,
    };
    $memberArt = $managementArt ?? match (true) {
        request()->routeIs('todos.*', 'romantausch.*', 'ag.*', '3d-modelle.*') => 'projekte',
        request()->routeIs('baxx-kaufen', 'kompendium.index', 'statistik.*', 'newsletter.archiv.index', 'newsletter.archiv.show', 'protokolle', 'kassenstand.*') => 'archiv',
        request()->routeIs('profile.view', 'profile.view.self', 'mitglieder.*') => 'fest',
        request()->routeIs('profile.show', 'auktionen.*') => 'studio',
        request()->routeIs('reviews.*') => 'schreibtisch',
        request()->routeIs('fanfiction.*') => 'erzaehler',
        request()->routeIs('cover-ratings.*') => 'sammelkarten',
        request()->routeIs('bildersuche.*', 'fotogalerie') => 'fotoalbum',
        request()->routeIs('downloads') => 'videokassetten',
        request()->routeIs('meetings', 'umfrage.aktuell') => 'termine',
        request()->routeIs('hoerbuecher.*') => 'ear0',
        request()->routeIs('rpg.*') => 'rpg',
        default => null,
    };
@endphp
<!DOCTYPE html>
<html lang="de" data-theme="einschlag">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? config('app.name', 'OMXFC e. V.') }}</title>
    <meta name="description" content="{{ $description ?? 'Der interne Mitgliederbereich des Offiziellen MADDRAX Fanclub e. V.' }}">
    <meta property="og:title" content="{{ $title ?? config('app.name', 'OMXFC e. V.') }}">
    <meta property="og:description" content="{{ $description ?? 'Der interne Mitgliederbereich des Offiziellen MADDRAX Fanclub e. V.' }}">
    <meta property="og:image" content="{{ $socialImage }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="de_DE">
    <meta property="og:site_name" content="Offizieller MADDRAX Fanclub e. V.">
    <meta property="og:url" content="{{ request()->url() }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title ?? config('app.name', 'OMXFC e. V.') }}">
    <meta name="twitter:description" content="{{ $description ?? 'Der interne Mitgliederbereich des Offiziellen MADDRAX Fanclub e. V.' }}">
    <meta name="twitter:image" content="{{ $socialImage }}">
    <link rel="canonical" href="{{ request()->url() }}" />
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('favicon/apple-touch-icon.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon/favicon-16x16.png') }}">
    <link rel="manifest" href="{{ asset('favicon/site.webmanifest') }}">
    <link rel="shortcut icon" href="{{ asset('favicon/favicon.ico') }}">
    <meta name="msapplication-TileColor" content="#ffffff">
    <meta name="theme-color" content="#111110">
    @php($isMinimalTestLayout = app()->runningUnitTests() && config('app.testing_minimal_layout', false))
    @php($shouldSkipViteAssets = $isMinimalTestLayout && config('app.testing_skip_vite_assets', true))

    @unless ($shouldSkipViteAssets)
        @vite(['resources/css/app.css'])
    @endunless
    {{ $head ?? '' }}
</head>

<body class="mx-member font-sans antialiased">
    <x-ui.skip-link />
    <x-banner />

    @if ($isMinimalTestLayout)
        <div class="omxfc-app-shell min-h-screen bg-base-200">
            <main id="main-content" tabindex="-1" class="relative w-full scroll-mt-24 pb-12 pt-3 sm:pt-5 lg:pb-16">
                {{ $slot }}
            </main>
        </div>
    @else
        <div
            class="omxfc-app-shell min-h-screen bg-base-200"
            x-data="{
                memberDrawerOpen: false,
                drawerElement() { return document.getElementById('member-drawer') },
                syncMemberDrawer() { this.memberDrawerOpen = Boolean(this.drawerElement()?.checked) },
                toggleMemberDrawer() {
                    const drawer = this.drawerElement();
                    if (!drawer) return;
                    drawer.checked = !drawer.checked;
                    drawer.dispatchEvent(new Event('change', { bubbles: true }));
                },
                closeMemberDrawer() {
                    const drawer = this.drawerElement();
                    if (!drawer) return;
                    drawer.checked = false;
                    drawer.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }"
            x-init="$nextTick(() => syncMemberDrawer())"
            x-on:change="if ($event.target.id === 'member-drawer') syncMemberDrawer()"
            x-on:livewire:navigated.document="closeMemberDrawer()"
            x-on:navigation-search-opening.window="closeMemberDrawer()"
            x-on:member-drawer-close.window="closeMemberDrawer()"
            x-on:resize.window="if (window.innerWidth >= 1024) closeMemberDrawer()"
            x-on:keydown.escape.window="if (memberDrawerOpen) { closeMemberDrawer(); $nextTick(() => $refs.memberDrawerToggle?.focus()) }"
        >
            @include('navigation.member-navbar')

            <x-mary-main with-nav full-width collapse-text="Navigation einklappen">
                <x-slot:sidebar drawer="member-drawer" collapsible class="mx-side bg-base-100">
                    <livewire:navigation-menu variant="member-sidebar" :key="'member-sidebar-navigation'" />
                </x-slot:sidebar>

                <x-slot:content class="!p-0">
                    <div
                        id="main-content" tabindex="-1"
                        @class(['relative w-full scroll-mt-24', 'mx-workspace' => $memberArt, 'mx-management' => $managementArt, 'pb-12 pt-3 sm:pt-5 lg:pb-16' => ! $memberArt && ! $isMaddraxiversum && ! request()->routeIs('dashboard', 'bereiche', 'zeitleiste.index', 'rewards.index')])
                        @if ($memberArt) data-art="{{ $memberArt }}" @endif
                        data-testid="member-content"
                        wire:transition.navigate="member-content"
                    >
                        @unless ($isMaddraxiversum || request()->routeIs('dashboard', 'bereiche', 'zeitleiste.index', 'rewards.index'))
                            <x-ui.breadcrumbs :items="$pageNavigation['breadcrumbs']" />
                        @endunless
                        {{ $slot }}
                        @if ($memberArt)
                            <nav class="mx-workspace-links" aria-label="Am Seitenende">
                                <a href="{{ route('dashboard') }}" wire:navigate><x-icon name="o-squares-2x2" />Kommandozentrale</a>
                                @if ($managementArt === 'rpg' && ! request()->routeIs('verwaltung.spielleitung') && auth()->user()->can('manage-rpg-experience'))
                                    <a href="{{ route('verwaltung.spielleitung') }}" wire:navigate>Spielleitung<x-icon name="o-arrow-right" /></a>
                                @elseif ($managementArt && ! request()->routeIs('verwaltung.index') && auth()->user()->can('access-management'))
                                    <a href="{{ route('verwaltung.index') }}" wire:navigate>Verwaltung<x-icon name="o-arrow-right" /></a>
                                @else
                                    <a href="{{ route('bereiche') }}" wire:navigate>Alle Bereiche<x-icon name="o-bars-3" /></a>
                                @endif
                            </nav>
                        @endif
                    </div>
                </x-slot:content>
            </x-mary-main>

        </div>
        @include('layouts.partials.tour-runner')
    @endif

    @auth
        @unless ($isMaddraxiversum)
            <livewire:website-feedback />
        @endunless
    @endauth

    @stack('modals')
    @stack('scripts')

    @unless($isMinimalTestLayout)
        @include('navigation.spotlight', ['scope' => 'member'])
        @persist('toast')
            <x-toast />
        @endpersist
        @include('layouts.partials.flash-toast-bridge')
    @endunless

    @unless ($shouldSkipViteAssets)
        @vite(['resources/js/app.js'])
    @endunless
</body>
</html>
