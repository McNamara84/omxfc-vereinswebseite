<x-einschlag.status title="Antrag eingegangen" intro="Danke für deinen Antrag! Als Nächstes bestätigst du deine E-Mail-Adresse.">
    <h2 class="mx-title">Prüfe dein Postfach</h2>
    <p class="mx-status-ok"><img alt="" src="{{ asset('images/einschlag/icons/done.svg') }}">Dein Antrag ist eingegangen.</p>
    <p>Wir haben dir einen Bestätigungslink per E-Mail geschickt. Bitte öffne ihn innerhalb von {{ \App\Mail\MitgliedAntragEingereicht::VERIFICATION_LINK_VALID_DAYS }} Tagen, damit der Vorstand deinen Antrag prüfen kann. Schau auch im Spam-Ordner nach.</p>
</x-einschlag.status>
