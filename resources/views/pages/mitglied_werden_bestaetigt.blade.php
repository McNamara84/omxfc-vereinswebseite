<x-einschlag.status title="E-Mail bestätigt" intro="Jetzt prüft der Vorstand deinen Antrag.">
    <h2 class="mx-title">So geht es weiter</h2>
    <p class="mx-status-ok"><img alt="" src="{{ asset('images/einschlag/icons/done.svg') }}">Deine E-Mail-Adresse wurde bestätigt.</p>
    <p>Nach der Prüfung durch den Vorstand erhältst du bei Aufnahme die Zahlungsinformationen. Sobald dein Beitrag eingegangen ist, schicken wir dir die Informationen für deinen ersten Login.</p>
    <a class="mx-cta" href="{{ route('login') }}" wire:navigate>Zur Anmeldung</a>
</x-einschlag.status>
