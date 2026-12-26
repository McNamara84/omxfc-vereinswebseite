<x-app-layout
    :title="$archived ? $veranstaltung->titel.' – Archiv' : ($veranstaltung->seo_title ?: $veranstaltung->titel)"
    :description="$archived ? 'Veranstaltungsarchiv des OMXFC – '.$veranstaltung->titel : ($veranstaltung->seo_description ?: ($veranstaltung->teaser ?: $veranstaltung->untertitel))">
    <x-einschlag.banner :title="$veranstaltung->titel" art="fest" back="termine" label="Termine">
        @if ($archived)
            <p>Veranstaltungsarchiv</p>
        @elseif ($veranstaltung->untertitel)
            <p>{{ $veranstaltung->untertitel }}</p>
        @endif
        @if (! $archived && $veranstaltung->teaser)
            <p>{{ $veranstaltung->teaser }}</p>
        @endif
    </x-einschlag.banner>
    @php($open = $veranstaltung->isRegistrationOpen())
    <div class="mx-frame mx-story mx-event">
        <aside class="mx-event-info">
            <h2 class="mx-title">{{ $veranstaltung->veranstaltungsart ?: 'Veranstaltung' }}</h2>
            @if ($veranstaltung->datum_von)
                <div>
                    <p class="mx-label">Datum</p>
                    <p class="text-lg font-semibold">{{ $veranstaltung->datum_von->locale('de')->isoFormat('D. MMMM YYYY, HH:mm') }} Uhr</p>
                </div>
            @endif
            @if ($veranstaltung->ort_name)
                <div>
                    <p class="mx-label">Ort</p>
                    <p class="text-lg font-semibold">{{ $veranstaltung->ort_name }}</p>
                    @if ($veranstaltung->ort_adresse)
                        <p class="text-sm">{{ $veranstaltung->ort_adresse }}</p>
                    @endif
                </div>
            @endif
            @if ($veranstaltung->maps_url)
                <div>
                    <a href="{{ $veranstaltung->maps_url }}" target="_blank" rel="noopener noreferrer" class="mx-inline">Route öffnen</a>
                </div>
            @endif
            @if ($user?->canManageVeranstaltungen())
                <div class="space-y-2">
                    <p class="mx-label">Verwaltung</p>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('admin.veranstaltungen.edit', $veranstaltung) }}" wire:navigate class="mx-inline">Veranstaltung bearbeiten</a>
                        <a href="{{ route('admin.veranstaltungen.anmeldungen', $veranstaltung) }}" wire:navigate class="mx-inline">Anmeldeliste</a>
                        @if ($veranstaltung->vip_autoren_aktiv)
                            <a href="{{ route('admin.veranstaltungen.vip-authors', $veranstaltung) }}" wire:navigate class="mx-inline">VIP-Autoren</a>
                        @endif
                    </div>
                </div>
            @endif
            @if ($open)
                <a class="mx-cta" href="#anmeldung">Zur Anmeldung</a>
            @else
                <a class="mx-inline" href="{{ route('termine') }}" wire:navigate>Zum Vereinskalender</a>
            @endif
        </aside>
        <div class="min-w-0 space-y-6">
            @if ($archived)
                <x-alert icon="o-clock" class="alert-warning">
                    Diese Veranstaltung ist archiviert. Bestehende Informationen bleiben sichtbar, neue Anmeldungen sind geschlossen.
                </x-alert>
            @endif

            @if ($vipAuthors->isNotEmpty())
                <x-ui.panel title="Gästeliste" description="Aktuell bestätigte oder angefragte Gäste für diese Veranstaltung.">
                    <div class="flex flex-wrap gap-3">
                        @foreach ($vipAuthors as $author)
                            <x-badge :value="$author->display_name . ($author->is_tentative ? ' (unter Vorbehalt)' : '')" class="badge-lg border-amber-500/20 bg-amber-400/15 font-semibold text-amber-900 dark:text-amber-200" icon="o-star" />
                        @endforeach
                    </div>
                </x-ui.panel>
            @endif
            @php($htmlBeschreibung = $veranstaltung->html_beschreibung)

            @if ($htmlBeschreibung !== '')
                <x-ui.panel title="Über die Veranstaltung" description="Der aktuelle Überblick.">
                    <div class="prose max-w-none prose-invert">{!! $htmlBeschreibung !!}</div>
                </x-ui.panel>
            @endif

            @foreach ($sections as $section)
                <x-ui.panel :title="$section->titel" description="">
                    <div class="prose max-w-none prose-invert">{!! $section->html_inhalt !!}</div>
                </x-ui.panel>
            @endforeach
            <x-ui.panel id="anmeldung" :title="$open ? 'Anmeldung' : 'Anmeldung geschlossen'">
                @if(session('success'))
                    <x-alert icon="o-check-circle" class="alert-success mb-4" dismissible>
                        {{ session('success') }}
                    </x-alert>
                @endif

                @if ($errors->any())
                    <x-alert icon="o-exclamation-triangle" class="alert-error mb-4">
                        <ul class="space-y-1 text-sm">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif

                @if ($open)
                    @include('veranstaltungen.anmeldung')
                @else
                    <p>Die Anmeldung ist derzeit nicht geöffnet.</p>
                @endif
            </x-ui.panel>
        </div>
    </div>
</x-app-layout>
