@props(['detailed' => false])
@php
    $eventRoute = app(\App\Support\Navigation\NavigationContext::class)->hasCurrentEvent() ? 'veranstaltungen.aktuell' : 'termine';
    $benefits = [
        [
            'users', 'Gemeinschaft erleben', 'termine',
            'Triff uns alle zwei Wochen online oder komm zu einem Stammtisch in deiner Region.',
            'Beim Online-Treffen alle zwei Wochen kannst du über den neuesten Band diskutieren. Bei den regionalen Stammtischen lernst du Fans aus deiner Nähe kennen.',
        ],
        [
            'message', 'Autoren kennenlernen', $eventRoute,
            'Wie entsteht ein neuer Zyklus? Frag die Autorinnen und Autoren beim Fantreffen selbst.',
            'Was passiert mit einer Idee, bevor sie im Roman landet? Beim Fantreffen erzählen die Autorinnen und Autoren vom Schreiben und beantworten deine Fragen.',
        ],
        [
            'award', 'Fantreffen besuchen', $eventRoute,
            'Beim jährlichen Fantreffen bist du als Mitglied kostenlos dabei.',
            'Einmal im Jahr kommen Fans aus vielen Regionen zusammen. Als Mitglied nimmst du kostenlos am Fantreffen teil und kannst bei der Planung mithelfen.',
        ],
        [
            'book', 'Romane entdecken', 'fanfiction.public',
            'Schreib Rezensionen, diskutiere mit anderen Fans und tausch doppelte Bände in der Romantauschbörse.',
            'Welchen Band würdest du noch mal lesen? Schreib eine Rezension und vergleiche eure Eindrücke. In der Romantauschbörse kannst du doppelte Bände anbieten und nach fehlenden Ausgaben suchen.',
        ],
        [
            'headphones', 'EARDRAX erleben', 'hoerbuecher.index',
            'Hör neue Fanhörbücher vorab. Du willst selbst ans Mikro? Melde dich für eine Sprechrolle.',
            'Du hörst neue Fanhörbücher vor der Veröffentlichung. Wer selbst mitlesen möchte, kann sich bei der Arbeitsgruppe EARDRAX für eine Sprechrolle melden.',
        ],
        [
            'star', 'Cover bewerten', 'baxx',
            'Wie gefällt dir das Titelbild? Vergib deine Wertung und vergleiche sie mit dem Ergebnis der anderen Fans.',
            'Bewerte ein Titelbild und vergleiche deine Wertung mit dem anonymen Durchschnitt, sobald genügend Fans abgestimmt haben.',
        ],
    ];
@endphp
<section id="vorteile" class="mx-benefits mx-surface">
    <div class="mx-frame">
        <div class="mx-heading">
            <h2 class="mx-title">{{ $detailed ? 'Direkt dabei' : 'Deine Vorteile als Mitglied' }}</h2>
            @unless($detailed)
                <a class="mx-inline" href="{{ route('mitglied.werden') }}" wire:navigate>Mehr zur Mitgliedschaft</a>
            @endunless
        </div>
        <div class="mx-benefit-grid">
            @foreach($benefits as [$icon, $title, $route, $short, $long])
                <a href="{{ route($route) }}" wire:navigate>
                    <img alt="" src="{{ asset("images/einschlag/icons/{$icon}.svg") }}">
                    <div><h3>{{ $title }}</h3><p>{{ $detailed ? $long : $short }}</p></div>
                </a>
            @endforeach
        </div>
    </div>
</section>
