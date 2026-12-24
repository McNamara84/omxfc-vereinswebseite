<x-member-layout>
    <x-member-page>
        <x-ui.page-header title="Mitgliedsanträge" description="Prüfe die Angaben und entscheide über die Aufnahme in den Verein." />
        @if (session('status'))
            <x-alert icon="o-check-circle" class="alert-success mb-4" role="status">{{ session('status') }}</x-alert>
        @endif
        @if (session('error'))
            <x-alert icon="o-exclamation-triangle" class="alert-error mb-4" role="alert">{{ session('error') }}</x-alert>
        @endif
        <div class="mx-columns-internal">
            <section class="mx-sheet">
                <h2>Offen</h2>
                @forelse ($applicants as $person)
                    <details class="mx-application" name="antrag" x-data>
                        <summary class="mx-duty">
                            <span class="mx-avatar size-11" aria-hidden="true" data-initials="{{ mb_strtoupper(mb_substr($person->name, 0, 2)) }}"></span>
                            <span>
                                <strong>{{ $person->name }}</strong>
                                <span>Antrag vom {{ $person->created_at?->format('d.m.Y') }} · E-Mail {{ $person->email_verified_at ? 'bestätigt' : 'noch nicht bestätigt' }}</span>
                            </span>
                            <x-icon name="o-chevron-right" aria-hidden="true" />
                        </summary>
                        <dl class="mx-facts">
                            <div><dt>E-Mail</dt><dd><a href="mailto:{{ $person->email }}" class="link">{{ $person->email }}</a></dd></div>
                            <div><dt>Beitrag pro Jahr</dt><dd>{{ $person->mitgliedsbeitrag === null ? 'Keine Angabe' : number_format($person->mitgliedsbeitrag, 2, ',', '.').' €' }}</dd></div>
                        </dl>
                        <div class="flex flex-wrap gap-3">
                            <a class="btn btn-ghost" href="{{ route('profile.view', $person) }}" wire:navigate>Profil ansehen</a>
                            <button type="button" class="btn btn-outline btn-error" @click="$refs.reject.showModal()">Ablehnen</button>
                            <button type="button" class="btn btn-primary" @click="$refs.approve.showModal()">Annehmen</button>
                        </div>
                        @foreach (['approve' => 'Antrag annehmen', 'reject' => 'Antrag ablehnen'] as $action => $label)
                            <dialog class="mx-confirm" x-ref="{{ $action }}" aria-labelledby="{{ $action }}-{{ $person->id }}">
                                <h3 id="{{ $action }}-{{ $person->id }}">{{ $label }}</h3>
                                <p class="my-4">
                                    @if ($action === 'approve')
                                        Möchtest du {{ $person->name }} in den Verein aufnehmen?
                                    @else
                                        Möchtest du den Antrag von {{ $person->name }} ablehnen? Das zugehörige Benutzerkonto wird gelöscht.
                                    @endif
                                </p>
                                <form method="POST" action="{{ route('anwaerter.'.$action, $person) }}" class="modal-action flex-wrap gap-3">
                                    @csrf
                                    <button type="button" class="btn" autofocus @click="$el.closest('dialog').close()">Abbrechen</button>
                                    <button type="submit" class="btn {{ $action === 'approve' ? 'btn-primary' : 'btn-error' }}">{{ $label }}</button>
                                </form>
                            </dialog>
                        @endforeach
                    </details>
                @empty
                    <p>Es liegen keine offenen Mitgliedsanträge vor.</p>
                @endforelse
            </section>
            <aside class="mx-sheet">
                <h2>Übersicht</h2>
                <dl class="mx-facts">
                    <div><dt>Offen</dt><dd class="mx-value">{{ $applicants->count() }}</dd></div>
                    <div><dt>E-Mail bestätigt</dt><dd class="mx-value">{{ $applicants->whereNotNull('email_verified_at')->count() }}</dd></div>
                </dl>
                <a class="mx-row-link" href="{{ route('mitglieder.index') }}" wire:navigate>Zu den Mitgliedern</a>
            </aside>
        </div>
    </x-member-page>
</x-member-layout>
