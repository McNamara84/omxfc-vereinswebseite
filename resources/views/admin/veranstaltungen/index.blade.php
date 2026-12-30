<x-member-layout title="Veranstaltungen verwalten" description="Verwalte öffentliche Veranstaltungen, Inhalte und Module zentral im Admin-Bereich.">
    <x-member-page class="space-y-6">
        <x-ui.page-header
            eyebrow="Adminbereich"
            title="Veranstaltungen verwalten"
            description="Plane Programm, Anmeldungen und Auftritte der VIP-Autoren."
        >
            <x-slot:actions>
                <x-button label="Neue Veranstaltung" link="{{ route('admin.veranstaltungen.create') }}" icon="o-plus" class="btn-primary" />
            </x-slot:actions>
        </x-ui.page-header>

        @if (session('success'))
            <x-alert icon="o-check-circle" class="alert-success" dismissible>
                {{ session('success') }}
            </x-alert>
        @endif

        <div class="mx-stack-internal">
            @forelse ($veranstaltungen as $veranstaltung)
                <div class="mx-columns-internal">
                    <section class="mx-sheet">
                        <h2>{{ $veranstaltung->titel }}</h2>
                        @if ($veranstaltung->untertitel && ! $veranstaltung->isPubliclyArchived())
                            <p class="mb-4">{{ $veranstaltung->untertitel }}</p>
                        @endif
                        <div class="mb-4 flex flex-wrap gap-2 text-sm">
                            <x-badge :value="\App\Models\Veranstaltung::STATUS_LABELS[$veranstaltung->status] ?? $veranstaltung->status" class="badge-outline" />
                            @if ($veranstaltung->ist_highlight && $veranstaltung->status === 'veroeffentlicht' && ! $veranstaltung->isPubliclyArchived() && $veranstaltung->datum_von)
                                <x-badge value="Aktuelle Hauptveranstaltung" class="badge-primary" icon="o-star" />
                            @endif
                            @if ($veranstaltung->status === 'archiviert')
                                <x-badge value="Archivierte Veranstaltung" class="badge-warning" icon="o-archive-box" />
                            @elseif ($veranstaltung->isPubliclyArchived())
                                <x-badge value="Beendet · öffentlich archiviert" class="badge-warning" icon="o-archive-box" />
                            @endif
                            @if ($veranstaltung->isRegistrationOpen())
                                <x-badge value="Anmeldung aktiv" class="badge-success" icon="o-ticket" />
                            @else
                                <x-badge value="Anmeldung geschlossen" class="badge-outline" />
                            @endif
                            @if ($veranstaltung->vip_autoren_aktiv)
                                <x-badge value="VIP-Autoren aktiv" class="badge-warning" icon="o-users" />
                            @endif
                        </div>

                        <dl class="mb-4 grid gap-2 text-sm text-base-content/75 sm:grid-cols-2">
                            <div>
                                <dt class="font-semibold text-base-content">Slug</dt>
                                <dd>{{ $veranstaltung->slug }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-base-content">Datum</dt>
                                <dd>{{ $veranstaltung->datum_von?->locale('de')->isoFormat('D. MMMM YYYY, HH:mm') ?: 'offen' }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-base-content">Anmeldungen</dt>
                                <dd>{{ $veranstaltung->anmeldungen_count }}</dd>
                            </div>
                            <div>
                                <dt class="font-semibold text-base-content">Abschnitte</dt>
                                <dd>{{ $veranstaltung->abschnitte_count }}</dd>
                            </div>
                        </dl>

                        @if ($veranstaltung->status === 'archiviert')
                            <p class="text-sm text-base-content/70">Archivierte Veranstaltung. Anmeldeliste weiterhin verfügbar.</p>
                        @endif

                        <x-einschlag.management-link :href="route('admin.veranstaltungen.anmeldungen', $veranstaltung)"
                            icon="o-ticket" title="Anmeldungen" description="Teilnahmen, Zahlungen und Merchandise" />
                        <x-einschlag.management-link :href="route('admin.veranstaltungen.vip-authors', $veranstaltung)"
                            icon="o-users" title="VIP-Autoren" description="Gäste und Auftritte verwalten" />
                    </section>
                    <aside class="mx-sheet">
                        <h2>Veranstaltung</h2>
                        <a class="btn btn-primary w-full justify-between" href="{{ route('admin.veranstaltungen.edit', $veranstaltung) }}">
                            Bearbeiten <x-icon name="o-arrow-right" />
                        </a>
                        <a class="mx-row-link" href="{{ route('admin.veranstaltungen.edit', $veranstaltung) }}#programm">Programm und Inhalte</a>
                        <a class="mx-row-link" href="{{ route('admin.veranstaltungen.edit', $veranstaltung) }}#merchandise">Merchandise</a>
                        <a class="mx-row-link" href="{{ route('veranstaltungen.show', $veranstaltung) }}">Öffentliche Seite</a>
                    </aside>
                </div>
            @empty
                <p class="mx-sheet">Es sind noch keine Veranstaltungen angelegt.</p>
            @endforelse
        </div>
    </x-member-page>
</x-member-layout>
