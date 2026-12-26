<div>
    @can('access-dashboard')
        <x-member-page>
            <x-ui.page-header data-testid="page-title" :title="$this->poll?->question ?? 'Keine aktive Umfrage'"
                              :description="$this->poll ? ($this->poll->visibility->value === 'internal' ? 'Diese Umfrage richtet sich an Vereinsmitglieder.' : 'Diese Umfrage ist öffentlich. Pro IP ist eine Stimme möglich.') : null" />
        </x-member-page>
    @else
        <x-einschlag.banner art="termine" :trail="$this->poll?->menu_label" data-testid="page-title" :title="$this->poll?->question ?? 'Keine aktive Umfrage'">
            @if ($this->poll)
                {{ $this->poll->visibility->value === 'internal'
                    ? 'Diese Umfrage richtet sich an Vereinsmitglieder.'
                    : 'Diese Umfrage ist öffentlich. Pro IP ist eine Stimme möglich.' }}
            @endif
        </x-einschlag.banner>
    @endcan
    <div class="mx-frame mx-story mx-status-body mx-vote">
        <section>
            @if ($statusMessage || ! $canVote)
                <x-alert icon="o-information-circle" id="poll-status-message" class="alert-info mb-6" role="status" aria-live="polite" aria-label="Statusmeldung zur Umfrage">
                    {{ $statusMessage ?? 'Abstimmung aktuell nicht möglich.' }}
                </x-alert>
            @endif

            @if (! $this->poll)
                <x-ui.panel>
                    <p>Aktuell ist keine Umfrage aktiv.</p>
                    <a class="mx-cta" href="{{ route('home') }}" wire:navigate>Zur Startseite</a>
                </x-ui.panel>
            @else
                <x-ui.panel title="Antwort auswählen" description="Wähle genau eine Option aus und gib deine Stimme ab, solange die Abstimmung für dich offen ist.">
                    @if ($errors->any())
                        <x-alert icon="o-exclamation-triangle" class="alert-error mt-6" role="alert" aria-live="assertive">
                            <p class="font-semibold">Bitte korrigiere Folgendes:</p>
                            <ul class="list-disc pl-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-alert>
                    @endif

                    <form class="mt-6" wire:submit.prevent="submit">
                        <fieldset class="space-y-4" @disabled(! $canVote) @if(! $canVote) aria-describedby="poll-status-message" @endif>
                            <legend class="sr-only">Antwort auswählen</legend>

                            @foreach ($this->poll->options as $option)
                                <label
                                    @class([
                                        'card card-border bg-base-100 transition-colors has-checked:text-primary',
                                        'hover:bg-base-200/70' => $canVote,
                                        'cursor-not-allowed opacity-70' => ! $canVote,
                                    ])
                                    data-testid="poll-option-card-{{ $option->id }}"
                                >
                                    <input
                                        type="radio"
                                        class="radio radio-primary absolute start-4 top-5 z-10"
                                        name="poll-option"
                                        wire:model="selectedOptionId"
                                        value="{{ $option->id }}"
                                        @disabled(! $canVote)
                                        aria-describedby="option-{{ $option->id }}-desc"
                                    />

                                    <div class="card-body p-4 ps-12 text-base-content">
                                        <div class="card-title text-base">{{ $option->label }}</div>

                                        <div id="option-{{ $option->id }}-desc" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                            @if ($option->image_url)
                                                <img src="{{ $option->image_url }}" alt="{{ $option->label }}" class="max-h-48 w-full rounded-md border border-base-content/10 object-contain" loading="lazy" decoding="async" />
                                            @endif

                                            @if ($option->link_url)
                                                <div>
                                                    <a href="{{ $option->link_url }}" target="_blank" rel="noopener" class="inline-flex items-center text-primary hover:underline">
                                                        Mehr Infos
                                                    </a>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </label>
                            @endforeach
                        </fieldset>

                        <p class="mt-4 text-sm leading-relaxed">
                            @if ($this->poll->visibility->value === 'public')
                                Zur Stimme speichern wir einen Prüfwert deiner IP-Adresse und bei angemeldeten Personen auch die Konto-ID.
                            @else
                                Zur Stimme speichern wir deine Konto-ID.
                            @endif
                            Mehr dazu in der <a class="link link-primary" href="{{ route('datenschutz') }}#umfragen" target="_blank" rel="noopener">Datenschutzerklärung (neuer Tab)</a>.
                        </p>
                        <div class="mt-6 flex items-center gap-3">
                            <x-button type="submit" label="Stimme abgeben" icon="o-check" class="btn-primary" :disabled="! $canVote" spinner="submit" />

                            @if (! $canVote)
                                <span class="text-sm text-base-content">
                                    @if ($hasVoted)
                                        Abstimmung abgeschlossen.
                                    @else
                                        Abstimmung aktuell nicht möglich.
                                    @endif
                                </span>
                            @endif
                        </div>
                    </form>
                </x-ui.panel>
            @endif
        </section>
        <aside>
            <h2 class="mx-title">Im Verein</h2>
            <a href="{{ route('termine') }}" wire:navigate>Termine entdecken</a>
            @guest
                <a href="{{ route('mitglied.werden') }}" wire:navigate>Mitglied werden</a>
            @else
                <a href="{{ route('dashboard') }}" wire:navigate>Zur Kommandozentrale</a>
            @endguest
        </aside>
    </div>
</div>
