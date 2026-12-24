<x-app-layout title="Kontakt – Offizieller MADDRAX Fanclub e. V.">
    <section class="mx-hero mx-contact" id="kontakt">
        <div class="mx-frame mx-intro">
            <a class="mx-back" href="{{ app(\App\Support\Navigation\NavigationContext::class)->publicHome(auth()->user()) }}" wire:navigate>Zur Startseite</a>
            <h1>Kontakt</h1>
            <p>Du hast Fragen zur Mitgliedschaft oder eine Idee für ein Fanprojekt? Wir freuen uns auf deine Nachricht.</p>
        </div>
    </section>
    <div class="mx-frame mx-split mx-contact-body">
        <section>
            <h2 class="mx-title">Der Vorstand</h2>
            <p>Schreib uns, wenn du beitreten möchtest, Fragen zu deinem Beitrag hast oder ein anderes Anliegen mit uns besprechen willst.</p>
            <address>
                <a href="mailto:{{ $contact['email'] }}"><x-einschlag.icon name="mail" />
                    <span><small class="mx-label">E-Mail</small>{{ $contact['email'] }}</span>
                </a>
                <a href="tel:{{ str_replace(' ', '', $contact['telefon']) }}"><x-einschlag.icon name="phone" />
                    <span><small class="mx-label">Telefon</small>{{ $contact['telefon'] }}</span>
                </a>
                <div><x-einschlag.icon name="pin" />
                    <span><small class="mx-label">Postanschrift</small>Offizieller MADDRAX Fanclub e. V.<br>{{ $contact['strasse'] }}<br>{{ $contact['ort'] }}</span>
                </div>
            </address>
        </section>
        <aside class="mx-surface">
            <h2><x-einschlag.icon name="users" />Fanprojekte</h2>
            <p>Willst du beim Maddraxikon, bei MAPDRAX oder beim Rollenspiel mitmachen? Zu jeder Gruppe findest du den passenden Kontaktweg.</p>
            <a class="mx-inline" href="{{ route('arbeitsgruppen') }}" wire:navigate>Zu den Arbeitsgruppen</a>
            <hr>
            <h2><x-einschlag.icon name="radio" />CHATDRAX</h2>
            <p>Alle zwei Wochen treffen wir uns online und reden über die neuesten Romane. Den nächsten Termin findest du im Kalender.</p>
            <a class="mx-inline" href="{{ route('termine') }}" wire:navigate>Zu den Terminen</a>
        </aside>
        <section>
            <h2 class="mx-title">Folge dem Fanclub</h2>
            <div class="mx-links">
                @foreach($contact['social'] as $label => $href)
                    <a href="{{ $href }}">{{ $label }} <img alt="" src="{{ asset('images/einschlag/icons/external-small.svg') }}"></a>
                @endforeach
            </div>
        </section>
        <div class="mx-links">
            <a class="mx-inline" href="{{ route('impressum') }}" wire:navigate>Zum Impressum</a>
            <a class="mx-inline" href="#kontakt">Nach oben <x-einschlag.icon name="up" /></a>
        </div>
    </div>
</x-app-layout>
