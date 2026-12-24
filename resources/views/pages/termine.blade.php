<x-app-layout title="Termine – Offizieller MADDRAX Fanclub e. V." description="Der öffentliche Kalender des Offiziellen MADDRAX Fanclub e. V.">
    <x-einschlag.banner title="Termine" art="termine">
        Vom Online-Stammtisch bis zum Fantreffen. Hier findest du die Termine der Arbeitsgruppen und alle öffentlichen Veranstaltungen des Vereins.
    </x-einschlag.banner>
    <section class="mx-frame mx-story mx-calendar">
        <div class="mx-heading">
            <h2 class="mx-title">Vereinskalender</h2>
            <a class="mx-cta" href="{{ $calendarLink }}" target="_blank" rel="noopener noreferrer">
                In Google Kalender öffnen <img alt="" src="{{ asset('images/einschlag/icons/external.svg') }}">
            </a>
        </div>
        <div x-data="{ narrow: window.innerWidth < 768 }" x-on:resize.window.debounce="narrow = window.innerWidth < 768">
            <iframe title="Vereinskalender des OMXFC" loading="lazy"
                data-agenda="{{ $calendarUrlAgenda }}" data-month="{{ $calendarUrl }}"
                x-bind:src="narrow ? $el.dataset.agenda : $el.dataset.month"></iframe>
        </div>
    </section>
    <x-einschlag.more />
</x-app-layout>
