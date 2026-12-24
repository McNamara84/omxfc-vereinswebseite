<x-ui.panel
    title="Anstehende Newsletter"
    description="Diese Ausgaben sind noch nicht veröffentlicht. Nur Admins und Vorstand sehen diese Übersicht."
    data-testid="newsletter-pending"
>
    <x-slot:actions>
        <x-button label="Alle verwalten" link="{{ route('newsletter.archiv.admin.index') }}" class="btn-ghost btn-sm" icon="o-cog-6-tooth" />
    </x-slot:actions>

    @if ($pendingAusgaben->isEmpty())
        <p class="text-sm text-base-content/75">Alle Ausgaben sind veröffentlicht.</p>
    @else
        <ul class="divide-y divide-base-content/10">
            @foreach ($pendingAusgaben as $pendingAusgabe)
                <li class="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 md:flex-row md:items-center md:justify-between">
                    <div class="min-w-0">
                        <h3 class="font-semibold break-words">{{ $pendingAusgabe->subject }}</h3>
                        <p class="mt-1 text-sm text-base-content/75">
                            Versand: {{ $pendingAusgabe->sent_at?->format('d.m.Y H:i') ?? 'Unbekannt' }}
                            · Zielgruppen: {{ implode(', ', $pendingAusgabe->recipient_roles ?? []) }}
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <x-button label="Bearbeiten" link="{{ route('newsletter.archiv.admin.edit', $pendingAusgabe) }}" class="btn-ghost btn-sm" icon="o-pencil-square" aria-label="Bearbeiten: {{ $pendingAusgabe->subject }}" />
                        <form method="POST" action="{{ route('newsletter.archiv.admin.publish', $pendingAusgabe) }}">
                            @csrf
                            <x-button type="submit" label="Veröffentlichen" class="btn-primary btn-sm" icon="o-check" aria-label="Veröffentlichen: {{ $pendingAusgabe->subject }}" />
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>

        @if ($pendingCount > $pendingAusgaben->count())
            <p class="mt-4 text-sm text-base-content/75">
                Hier stehen die neuesten {{ $pendingAusgaben->count() }} von {{ $pendingCount }} anstehenden Ausgaben.
            </p>
        @endif
    @endif
</x-ui.panel>
