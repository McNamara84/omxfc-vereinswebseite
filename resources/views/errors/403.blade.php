@if(request()->routeIs('verification.verify.de'))
    <x-einschlag.status title="Link ungültig" intro="Der Bestätigungslink ist abgelaufen oder unvollständig.">
        <h2 class="mx-title">So bestätigst du deine E-Mail</h2>
        <p>Öffne den vollständigen Link aus unserer E-Mail. Er gilt {{ \App\Mail\MitgliedAntragEingereicht::VERIFICATION_LINK_VALID_DAYS }} Tage.</p>
        <p>Falls der Link abgelaufen ist, melde dich beim Vorstand. Du brauchst keinen zweiten Antrag auszufüllen.</p>
        <a class="mx-cta" href="{{ route('kontakt') }}" wire:navigate>Zum Kontakt</a>
    </x-einschlag.status>
@else
    <x-einschlag.access title="Kein Zugriff" intro="Du besitzt keine Berechtigung für diesen Bereich." heading="403 · Zugriff verweigert">
        @if (request()->routeIs('team-invitations.*'))
            <p>Die Einladung ist ungültig oder gehört zu einem anderen Konto. Öffne den vollständigen Link mit dem eingeladenen Konto oder wende dich an die AG-Leitung.</p>
        @else
            <p>Der Zugriff auf diese Seite ist dir nicht gestattet. Prüfe, ob du mit dem richtigen Konto angemeldet bist und den Bereich bereits freigeschaltet hast.</p>
        @endif
        <a class="mx-cta" href="{{ route('home') }}">Zur Startseite</a>
    </x-einschlag.access>
@endif
