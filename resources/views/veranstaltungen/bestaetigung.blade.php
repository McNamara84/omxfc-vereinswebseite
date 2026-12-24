<x-app-layout
    :title="'Anmeldung bestätigt – '.$veranstaltung->titel"
    :description="'Deine Anmeldung wurde gespeichert.'">
    <x-einschlag.banner title="Anmeldung eingegangen" art="fest" back="termine" label="Termine">
        Deine Anmeldung für {{ $veranstaltung->titel }} wurde gespeichert.
    </x-einschlag.banner>
    <div class="mx-frame mx-story mx-status-body">
        <section>
            <h2 class="mx-title">Anmeldung erfolgreich</h2>
            @php($orderedMerchandise = $anmeldung->ordered_merchandise)

            <div class="mb-6 text-center">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-success/20">
                    <x-icon name="o-check" class="h-8 w-8 text-success" />
                </div>
                <p class="text-base-content/70">Wir freuen uns auf dich bei {{ $veranstaltung->titel }}.</p>
            </div>

            <dl class="mx-order">
                <div class="flex justify-between gap-4">
                    <dt class="text-base-content/75">Name</dt>
                    <dd class="font-medium text-base-content">{{ $anmeldung->full_name }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-base-content/75">E-Mail</dt>
                    <dd class="font-medium text-base-content">{{ $anmeldung->email }}</dd>
                </div>
                @if ($anmeldung->mobile)
                    <div class="flex justify-between gap-4">
                        <dt class="text-base-content/75">Mobilnummer</dt>
                        <dd class="font-medium text-base-content">{{ $anmeldung->mobile }}</dd>
                    </div>
                @endif
                @if ($orderedMerchandise->isNotEmpty())
                    <div class="flex justify-between gap-4">
                        <dt class="text-base-content/75">Merchandise</dt>
                        <dd class="font-medium text-base-content text-right space-y-1">
                            @foreach ($orderedMerchandise as $bestellung)
                                <div>
                                    {{ $bestellung['name'] }}
                                    @if ($bestellung['variant'])
                                        <span class="text-sm text-base-content/70">({{ $bestellung['variant'] }})</span>
                                    @endif
                                </div>
                            @endforeach
                        </dd>
                    </div>
                @endif
            </dl>

            @if ($anmeldung->payment_amount > 0)
                <div class="mt-6 rounded-box bg-info/10 p-4">
                    <p class="text-sm text-base-content/70">Zu zahlender Betrag</p>
                    <p class="text-xl font-semibold text-base-content">{{ number_format((float) $anmeldung->payment_amount, 2, ',', '.') }} €</p>
                </div>
            @endif
        </section>
        <aside>
            <h2 class="mx-title">Weiter geht’s</h2>
            <a href="{{ route('veranstaltungen.show', $veranstaltung) }}" wire:navigate>Veranstaltungsseite</a>
            <a href="{{ route('termine') }}" wire:navigate>Zum Kalender</a>
            <a href="{{ route('home') }}" wire:navigate>Zur Startseite</a>
        </aside>
    </div>
</x-app-layout>
