<x-app-layout title="Mitglied werden – Offizieller MADDRAX Fanclub e. V." description="Werde ab 12 € pro Jahr Mitglied im Offiziellen MADDRAX Fanclub e. V. Entdecke die Vorteile und fülle deinen Antrag online aus.">
    <section class="mx-hero mx-membership" data-testid="mitglied-werden-header">
        <img class="mx-cover" src="{{ asset('images/einschlag/maddraxcon2025-2.webp') }}" width="1600" height="844" fetchpriority="high" alt="MaddraxCon in Aachen 2025">
        <div class="mx-frame mx-intro">
            <a class="mx-back" href="{{ app(\App\Support\Navigation\NavigationContext::class)->publicHome(auth()->user()) }}" wire:navigate>Zur Startseite</a>
            <p class="mx-kicker">Offizieller MADDRAX Fanclub e. V.</p>
            <h1>Mitglied <span>werden</span></h1>
            <p>Der Band ist ausgelesen und du willst über das Ende reden? Bring deine Fragen zum nächsten Online-Treffen mit. Wir treffen uns alle zwei Wochen.</p>
            <div class="mx-hero-actions"><a class="mx-cta" href="#antrag">Zum Online-Antrag</a><strong>Ab 12 € pro Jahr</strong></div>
        </div>
        <div class="mx-frame mx-caption"><span>MaddraxCon / Aachen 2025</span></div>
    </section>
    <nav class="mx-section-nav" aria-label="Mitglied werden">
        <a href="#vorteile">Vorteile</a><a href="#baxx">Baxx</a><a href="#fragen">Fragen</a><a href="#antrag">Antrag</a>
    </nav>
    <x-einschlag.benefits detailed />
    <x-einschlag.rewards detailed />
    <section class="mx-paper" id="fragen">
        <div class="mx-frame mx-columns">
            <div><p class="mx-kicker">Gut zu wissen</p><h2>Häufige Fragen</h2></div>
            <div class="mx-faq">
                <details open>
                    <summary>Was kostet die Mitgliedschaft?</summary>
                    <p>Du zahlst mindestens 12 € pro Jahr. Wie viel du darüber hinaus geben möchtest, entscheidest du selbst. Den Beitrag für das nächste Jahr kannst du im Mitgliederbereich ändern.</p>
                </details>
                <details>
                    <summary>Kann ich auch von zu Hause aus mitmachen?</summary>
                    <p>Ja. Unsere Online-Treffen finden alle zwei Wochen statt. Auch in den Arbeitsgruppen kannst du von zu Hause aus mitwirken, etwa an einem Fanhörbuch oder am Maddraxikon.</p>
                </details>
                <details>
                    <summary>Brauche ich Baxx für die Treffen?</summary>
                    <p>Nein. Die Online-Treffen und das jährliche Fantreffen stehen dir als Mitglied direkt offen. Baxx brauchst du für zusätzliche Funktionen wie die interaktive Weltkarte.</p>
                </details>
                <details>
                    <summary>Wann beginnt meine Mitgliedschaft?</summary>
                    <p>Nach deiner E-Mail-Bestätigung prüft der Vorstand deinen Antrag. Bei Aufnahme erhältst du die Zahlungsdaten. Sobald dein Beitrag eingegangen ist, bist du Mitglied.</p>
                </details>
            </div>
        </div>
    </section>
    <section id="antrag" class="mx-columns mx-frame" tabindex="-1">
        <div>
            <p class="mx-kicker">Mitglied werden</p>
            <h2>Dein Antrag</h2>
            <ol class="mx-steps">
                <li><h3>Antrag ausfüllen</h3><p>Trag deine Daten ein, wähle deinen Jahresbeitrag und bestätige die Satzung.</p></li>
                <li><h3>E-Mail bestätigen</h3><p>Wir schicken dir einen Link. Öffne ihn, damit der Vorstand deinen Antrag prüfen kann.</p></li>
                <li><h3>Beitrag überweisen</h3><p>Nach der Aufnahme bekommst du die Zahlungsdaten. Mit Eingang deines Beitrags beginnt deine Mitgliedschaft.</p></li>
            </ol>
            <a class="mx-inline" href="{{ route('satzung') }}" target="_blank" rel="noopener">Satzung lesen</a>
        </div>
        <livewire:mitglied-werden-form />
    </section>
</x-app-layout>
