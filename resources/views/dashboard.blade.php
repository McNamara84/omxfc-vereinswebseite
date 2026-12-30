<x-member-layout title="Kommandozentrale – Offizieller MADDRAX Fanclub e. V.">
    @php
        $metrics = collect($metricGroups)->keyBy('key');
        $important = collect($metrics['important']['metrics'])->keyBy('key');
        $event = $important['current-event'];
        $poll = $important['active-poll'];
        [$greeting, $name] = array_pad(explode(', ', $dashboardGreeting, 2), 2, null);
    @endphp
    <header class="mx-command-hero">
        <p class="mx-kicker">Kommandozentrale</p>
        <h1>{{ $greeting }}@if($name), <span>{{ $name }}</span>@endif</h1>
        <span class="mx-label">Waashton &nbsp; / &nbsp; {{ \App\Support\StoryYear::current() }}</span>
    </header>

    <div class="mx-command-grid">
        <div class="mx-assignment">
            @if(session('status'))
                <x-alert icon="o-check-circle" class="alert-success" dismissible>
                    {{ session('status') }}
                </x-alert>
            @endif

            @if($walletWarning)
                <x-alert icon="o-exclamation-triangle" class="alert-warning" dismissible>
                    <span class="font-semibold">Baxx-Guthaben wird geprüft</span>
                    <span class="block text-sm">{{ $walletWarning }}</span>
                </x-alert>
            @endif

            @if($prominentReviewSpecialOffer)
                <x-review-baxx-special-offer :offer="$prominentReviewSpecialOffer" />
            @endif

            <x-dashboard.tasks-panel :tasks="$tasks" />

            @include('rpg.checks.partials.dashboard')
            @include('rpg.combats.partials.dashboard')
        </div>

        <aside class="mx-command-info" aria-label="Termine, Guthaben und Umfrage">
            <section aria-label="Nächster Termin und Umfrage" data-testid="dashboard-metric-group-important">
                <h2 class="mx-title">Nächster Termin</h2>
                <div class="mx-meeting" data-testid="dashboard-metric-current-event">
                    <p class="mx-label"><x-icon name="o-calendar-days" class="size-5" /> {{ $event['value'] }}</p>
                    <h3>{{ $event['description'] }}</h3>
                    <a class="mx-inline" href="{{ $event['href'] ?? route('termine') }}" wire:navigate>
                        {{ match ($event['href']) {
                            route('meetings') => 'Zu den Online-Treffen',
                            null => 'Zum Kalender',
                            default => 'Zur Veranstaltung',
                        } }}
                    </a>
                </div>
                <div class="mx-poll" data-testid="dashboard-metric-active-poll">
                    <h2 class="mx-title">Umfrage</h2>
                    <div class="mx-tile">
                        <p>{{ $poll['description'] }}</p>
                        @if ($poll['href'])
                            <a class="mx-inline" href="{{ $poll['href'] }}" wire:navigate>{{ $poll['value'] }} · Zur Umfrage</a>
                        @endif
                    </div>
                </div>
            </section>
            <section data-testid="dashboard-metric-group-wallet" aria-labelledby="wallet-title">
                <h2 class="mx-title" id="wallet-title">Deine Baxx</h2>
                <div class="mx-tile mx-credit">
                    @foreach ($metrics['wallet']['metrics'] as $metric)
                        <p data-testid="dashboard-metric-{{ $metric['key'] }}" title="{{ $metric['description'] }}">
                            @if ($metric['key'] === 'available-baxx')
                                <img src="{{ asset('images/einschlag/icons/credit.svg') }}" alt="">
                                <strong>{{ $metric['value'] }}</strong>
                            @else
                                <x-icon :name="$metric['icon']" class="size-4" />
                                {{ $metric['title'] }} <strong>{{ $metric['value'] }}</strong>
                            @endif
                        </p>
                    @endforeach
                    <a class="mx-inline" href="{{ route('rewards.index') }}" wire:navigate>Belohnungen ansehen</a>
                </div>
            </section>
            <livewire:maddraxikon-streak-panel />
        </aside>

        <div class="mx-command-feed">
            <livewire:dashboard-activity-feed defer />
        </div>

        <div class="mx-command-stats">
            <x-dashboard.details title="Vereinszahlen" id="dashboard-details-community">
                <x-dashboard.metric-group :group="$metrics['community']" :heading="false" />
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($important->only(['open-challenges', 'swap-matches']) as $metric)
                        <x-dashboard.metric :metric="$metric" />
                    @endforeach
                </div>
                <div class="mt-4">@include('dashboard.partials.top-users-panel')</div>
            </x-dashboard.details>
            @if($showGovernanceTools)
                <x-dashboard.details title="Mitgliedsanträge" id="dashboard-applicants">
                    @include('dashboard.partials.applicants-panel')
                    @if($anwaerter->isEmpty())<p class="text-sm text-base-content/80">Keine neuen Mitgliedsanträge offen.</p>@endif
                </x-dashboard.details>
            @endif
        </div>
    </div>
</x-member-layout>
