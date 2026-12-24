@php
    $sidebarUser = auth()->user();
    $sidebarUserSummary = $sidebarUser ? [
        'name' => $sidebarUser->nicknameOrName(),
        'role' => $sidebarUser->mitgliederTeamRole()?->value ?? 'Mitgliederbereich',
    ] : null;
    $featuredNavigation = $navigation['featured'] ?? [];
    $sectionNavigation = $navigation['sections'] ?? [];
    $dashboardNavigation = collect($featuredNavigation)->first(
        fn (array $item): bool => $item['href'] === route('dashboard')
    );
    $currentNavigation = collect($featuredNavigation)->reject(
        fn (array $item): bool => $item['href'] === route('dashboard')
    );
    $unlocked = $sidebarUser ? app(\App\Support\Navigation\NavigationBuilder::class)->unlocked($sidebarUser, $navigation) : [];
    $managementStarted = false;
@endphp

<div
    class="flex min-h-full flex-col"
    data-testid="member-sidebar-navigation" id="mx-sidebar"
    x-on:toggle-member-sidebar.window="toggle()"
    x-on:change.window="if (memberDrawerOpen) collapsed = false"
    x-trap.noscroll="memberDrawerOpen && window.innerWidth < 1024"
>
    <p class="mx-label mary-hideable mx-side-title">Mitgliederbereich</p>
    @if ($sidebarUserSummary)
        <a
            href="{{ route('profile.show') }}"
            wire:navigate
            aria-label="Profil von {{ $sidebarUserSummary['name'] }} {{ $sidebarUserSummary['role'] }} öffnen"
            title="Profil von {{ $sidebarUserSummary['name'] }} öffnen"
            class="mx-side-profile mx-2 mt-2 block rounded-2xl bg-base-200/65 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
        >
            <x-mary-list-item
                :item="$sidebarUserSummary"
                value="name"
                sub-value="role"
                no-separator
                no-hover
            >
                <x-slot:avatar>
                    <x-einschlag.avatar :user="$sidebarUser" class="size-11" />
                </x-slot:avatar>
            </x-mary-list-item>
        </a>
    @endif

    <x-mary-menu class="px-2 pb-4 pt-2" active-bg-color="bg-primary/12 text-primary font-semibold">
        @if ($dashboardNavigation)
            <x-mary-menu-item
                :title="$dashboardNavigation['title']"
                :link="$dashboardNavigation['href']"
                :icon="$dashboardNavigation['icon']"
                :active="$dashboardNavigation['active']"
                :aria-current="$dashboardNavigation['aria_current']"
                :aria-label="$dashboardNavigation['title']"
                data-tour-key="dashboard"
            />
        @endif

        <x-mary-menu-separator />
        @foreach ($sectionNavigation as $section)
            @if (! $managementStarted && in_array($section['title'], ['Vorstand', 'Admin'], true))
                @php($managementStarted = true)
                <x-mary-menu-separator />
                <li class="menu-title mary-hideable px-4 pb-1 pt-2 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-base-content/75">
                    Verwaltung
                </li>
            @endif

            <x-mary-menu-sub
                :title="$section['title']"
                :icon="$section['icon']"
                :open="$section['active']"
                :data-tour-key="$section['tour_key']"
                x-bind:data-tour-open="show ? 'true' : 'false'"
                x-on:click.self="$el.querySelector(':scope > details > summary')?.click()"
            >
                @foreach ($section['items'] as $item)
                    <x-mary-menu-item
                        :title="$item['title']"
                        :link="$item['href']"
                        :icon="$item['icon']"
                        :active="$item['active']"
                        :aria-current="$item['aria_current']"
                        :aria-label="$item['title'] . (($item['public'] ?? false) ? ' · Öffentliche Website' : '')"
                        :badge="($item['public'] ?? false) ? 'Öffentlich' : null" badge-classes="badge-ghost text-xs"
                        :title="$item['title']"
                        :data-tour-key="$item['tour_key']"
                    />
                @endforeach
            </x-mary-menu-sub>
        @endforeach
        @if ($unlocked)
            <x-mary-menu-separator />
            <li class="menu-title mx-label mary-hideable">Freigeschaltet</li>
            @foreach ($unlocked as $link)
                <x-mary-menu-item :title="$link['title']" :link="$link['href']" :icon="$link['icon']"
                    :aria-label="$link['title'].' · freigeschaltet'" data-testid="member-unlocked-link" />
            @endforeach
        @endif
        <x-mary-menu-item title="Alle Bereiche" :link="route('bereiche')" icon="o-bars-3" aria-label="Alle Bereiche"
            :active="request()->routeIs('bereiche')" :aria-current="request()->routeIs('bereiche') ? 'page' : null" data-testid="all-areas" />

        @if ($currentNavigation->isNotEmpty())
            <x-mary-menu-separator />
            <li class="menu-title mary-hideable px-4 pb-1 pt-2 text-[0.68rem] font-semibold uppercase tracking-[0.2em] text-base-content/75">
                Aktuell
            </li>

            @foreach ($currentNavigation as $item)
                <x-mary-menu-item
                    :title="$item['title']"
                    :link="$item['href']"
                    :icon="$item['icon']"
                    :active="$item['active']"
                    :aria-current="$item['aria_current']"
                    :aria-label="$item['accent'] ? $item['title'] . ' Aktuell' : $item['title']"
                    :title="$item['title']"
                    :badge="$item['accent'] ? 'Aktuell' : null"
                    badge-classes="badge-soft badge-primary"
                    :data-tour-key="$item['tour_key']"
                />
            @endforeach
        @endif
    </x-mary-menu>

    <div class="px-3 pb-3 lg:hidden">
        <button type="button" class="btn btn-ghost min-h-11 w-full justify-start" x-on:click="$dispatch('mary-search-open')">Seite oder Funktion suchen</button>
        <a href="{{ app(\App\Support\Navigation\NavigationContext::class)->publicHome(auth()->user()) }}" wire:navigate class="btn btn-ghost min-h-11 w-full justify-start">Öffentliche Website</a>
    </div>
    <div class="mx-sidebar-footer mary-hideable border-t border-base-content/10 px-5 py-4 text-xs text-base-content/75">
        <div class="flex flex-wrap gap-x-3 gap-y-1">
            <a href="{{ route('impressum') }}" wire:navigate class="link link-hover inline-flex min-h-8 items-center">Impressum</a>
            <a href="{{ route('datenschutz') }}" wire:navigate class="link link-hover inline-flex min-h-8 items-center">Datenschutz</a>
            <a href="{{ route('changelog') }}" wire:navigate class="link link-hover inline-flex min-h-8 items-center">Changelog</a>
        </div>
        <p class="mt-2">OMXFC · Version {{ $appVersion }}</p>
    </div>
</div>
