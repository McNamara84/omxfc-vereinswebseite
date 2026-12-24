@php($pageNavigation = app(\App\Support\Navigation\PageNavigation::class)->resolve(auth()->user(), 'public'))
@php($title = $title ?? ($pageNavigation['title'] . ' – Offizieller MADDRAX Fanclub e. V.'))
@php($login = request()->routeIs('login'))
@php($editorial = isset($fullWidth) || $login || request()->routeIs('veranstaltungen.*', 'umfrage.aktuell', 'hoerbuecher.index', 'hoerbuecher.show', 'fanfiction.public', 'termine', 'chronik', 'satzung', 'datenschutz', 'impressum', 'ehrenmitglieder', 'arbeitsgruppen', 'arbeitsgruppen.kontakt*', 'spenden', 'changelog'))
@php($landing = request()->routeIs('home', 'verein', 'baxx', 'kontakt', 'mitglied.werden*', 'verification.verify.de'))
<!DOCTYPE html>
<html lang="de" data-theme="einschlag">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name', 'OMXFC e. V.') }}</title>
    <meta name="description" content="{{ $description ?? 'Der Offizielle MADDRAX Fanclub e. V. vernetzt Fans der postapokalyptischen Romanserie und informiert über Projekte, Termine und Mitgliedschaft.' }}">
    <meta property="og:title" content="{{ $title ?? config('app.name', 'OMXFC e. V.') }}">
    <meta property="og:description" content="{{ $description ?? 'Der Offizielle MADDRAX Fanclub e. V. vernetzt Fans der postapokalyptischen Romanserie und informiert über Projekte, Termine und Mitgliedschaft.' }}">
    <meta property="og:image" content="{{ $socialImage }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="de_DE">
    <meta property="og:site_name" content="Offizieller MADDRAX Fanclub e. V.">
    <meta property="og:url" content="{{ request()->url() }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title ?? config('app.name', 'OMXFC e. V.') }}">
    <meta name="twitter:description" content="{{ $description ?? 'Der Offizielle MADDRAX Fanclub e. V. vernetzt Fans der postapokalyptischen Romanserie und informiert über Projekte, Termine und Mitgliedschaft.' }}">
    <meta name="twitter:image" content="{{ $socialImage }}">
    <link rel="canonical" href="{{ request()->url() }}" />
    <!-- Favicon -->
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('favicon/apple-touch-icon.png') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon/favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon/favicon-16x16.png') }}">
    <link rel="manifest" href="{{ asset('favicon/site.webmanifest') }}">
    <link rel="shortcut icon" href="{{ asset('favicon/favicon.ico') }}">
    <meta name="msapplication-TileColor" content="#ffffff">
    <meta name="theme-color" content="#111110">
    <!-- Styles -->
    @php($isMinimalTestLayout = app()->runningUnitTests() && config('app.testing_minimal_layout', false))
    @php($shouldSkipViteAssets = $isMinimalTestLayout && config('app.testing_skip_vite_assets', true))

    @unless ($shouldSkipViteAssets)
        @vite(['resources/css/app.css'])
    @endunless
    {{-- Zusätzliche Head-Inhalte (z.B. JSON-LD für SEO) --}}
    {{ $head ?? '' }}
</head>

<body @class(['font-sans antialiased', 'mx-landing' => $landing, 'mx-editorial' => $editorial])>
    <x-ui.skip-link />
    <x-banner />
    <div class="omxfc-app-shell min-h-screen bg-base-200">
        @unless($isMinimalTestLayout || $login)
            @livewire('navigation-menu')
        @endunless

        @unless ($login)
            <x-ui.public-context />
        @endunless
        @unless ($landing || $editorial)
            <x-ui.breadcrumbs :items="$pageNavigation['breadcrumbs']" />
        @endunless

        <main id="main-content" tabindex="-1" @class(['relative w-full', 'scroll-mt-24 pb-12 pt-3 sm:pt-5 lg:pb-16' => ! $landing && ! $editorial])>
            {{ $slot }}
        </main>

        @unless ($login)
            @persist('footer')
                <x-footer />
            @endpersist
        @endunless
    </div>

    @auth
        <livewire:website-feedback />
    @endauth

    @stack('modals')
    @stack('scripts')

    @unless($isMinimalTestLayout)
        @unless ($login)
            @include('navigation.spotlight', ['scope' => 'public'])
        @endunless
        @persist('toast')
            <x-toast />
        @endpersist
    @endunless

    @unless($isMinimalTestLayout)
        @include('layouts.partials.flash-toast-bridge')
    @endunless

    @unless ($shouldSkipViteAssets)
        @vite(['resources/js/app.js'])
    @endunless
</body>
</html>
