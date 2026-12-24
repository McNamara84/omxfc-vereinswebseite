<x-member-layout title="Auktionen verwalten" description="Verwalte Vereinsauktionen, Gebotsstatus und Zuschläge zentral im Vorstandsbereich.">
    <x-member-page class="space-y-6">
        <x-ui.page-header title="Auktionen verwalten" description="Lege Auktionen an, prüfe Gebote und erteile Zuschläge.">
            <x-slot:actions>
                <a href="{{ route('admin.auktionen.create') }}" class="btn btn-primary"><x-icon name="o-plus" /> Neue Auktion</a>
            </x-slot:actions>
        </x-ui.page-header>

        @if (session('success'))
            <x-alert icon="o-check-circle" class="alert-success" dismissible>
                {{ session('success') }}
            </x-alert>
        @endif

        @if ($errors->any())
            <x-alert icon="o-exclamation-triangle" class="alert-error">
                <ul class="list-disc pl-5 text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        @if ($auktionen->isEmpty())
            <div class="mx-sheet">
                Es sind noch keine Auktionen vorhanden.
            </div>
        @else
            <div class="grid gap-5 lg:grid-cols-2">
                @foreach ($auktionen as $auktion)
                    <article class="mx-sheet">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="text-2xl font-semibold text-base-content">{{ $auktion->titel }}</h2>
                                <p class="mt-2 text-sm text-base-content/70">{{ $auktion->status->label() }}</p>
                            </div>
                            <span class="badge badge-outline">{{ $auktion->gebote_count }} Gebote</span>
                        </div>

                        <dl class="mt-5 grid gap-3 text-sm text-base-content/75 sm:grid-cols-2">
                            <div>
                                <dt class="font-semibold text-base-content">Startbetrag</dt>
                                <dd>{{ $auktion->formatierter_startbetrag }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-base-content">Mindestschritt</dt>
                                <dd>{{ $auktion->formatierter_mindestschritt }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-base-content">Aktueller Stand</dt>
                                <dd>{{ $auktion->aktuellerPreis() }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-base-content">Höchstbietend</dt>
                                <dd>{{ $auktion->hoechstgebot()?->bieter_name ?? 'Noch kein Gebot' }}</dd>
                            </div>
                        </dl>

                        <div class="mt-5 flex flex-wrap gap-2">
                            <a href="{{ route('admin.auktionen.edit', $auktion) }}" class="btn btn-primary btn-sm">Bearbeiten</a>
                            <a href="{{ route('auktionen.show', $auktion) }}" class="btn btn-ghost btn-sm">Öffentliche Ansicht</a>

                            @can('call', $auktion)
                                @if ($auktion->kannZumErstenAufgerufenWerden())
                                    <form action="{{ route('admin.auktionen.zum-ersten', $auktion) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-outline btn-sm">Zum ersten...</button>
                                    </form>
                                @endif

                                @if ($auktion->kannZumZweitenAufgerufenWerden())
                                    <form action="{{ route('admin.auktionen.zum-zweiten', $auktion) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-outline btn-sm">Zum zweiten...</button>
                                    </form>
                                @endif

                                @if ($auktion->status === App\Enums\AuktionsStatus::ZumZweiten)
                                    @if ($auktion->hoechstgebot())
                                        <form action="{{ route('admin.auktionen.verkaufen', $auktion) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="btn btn-success btn-sm">Verkauft an...</button>
                                        </form>
                                    @endif

                                    <form action="{{ route('admin.auktionen.nicht-verkauft', $auktion) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-warning btn-sm">Nicht verkauft</button>
                                    </form>
                                @endif
                            @endcan

                            @can('delete', $auktion)
                                <form action="{{ route('admin.auktionen.destroy', $auktion) }}" method="POST" onsubmit="return confirm('Auktion wirklich löschen?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-error btn-outline btn-sm">Löschen</button>
                                </form>
                            @endcan
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </x-member-page>
</x-member-layout>
