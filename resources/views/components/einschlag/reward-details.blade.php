@props(['timeline'])
<x-einschlag.reward-dialog name="world" kicker="MAPDRAX · Erde 2557" title="Interaktive Weltkarte">
    <form class="mx-routes" x-ref="routes">
        <div role="img" aria-label="Von Rooma über Beelinn nach Plymeth und weiter über die Alanta-See">
            @foreach (['basis', 'aruula', 'matt'] as $layer)
                <picture class="mx-route-{{ $layer }}">
                    <source media="(max-width: 520px)" srcset="{{ asset("images/einschlag/vorschau/alanta-mobil-{$layer}.webp") }}">
                    <img loading="lazy" alt="" width="496" height="293" src="{{ asset("images/einschlag/vorschau/alanta-{$layer}.webp") }}">
                </picture>
            @endforeach
        </div>
        <fieldset>
            <legend class="sr-only">Reiseroute anzeigen</legend>
            @foreach (['beide' => 'Beide', 'matt' => 'Matt', 'aruula' => 'Aruula'] as $route => $label)
                <label>
                    <input type="radio" name="route" value="{{ $route }}" @checked($loop->first)>
                    {{ $label }}
                </label>
            @endforeach
        </fieldset>
    </form>
    <div>
        <h3>Wo trennen sich ihre Wege?</h3>
        <p>Von Plymeth aus reist Matt über die Alanta-See. Aruula fliegt zu den Dreizehn Inseln. Die Zahlen stehen für die Romanhefte.</p>
    </div>
</x-einschlag.reward-dialog>

<x-einschlag.reward-dialog name="timeline" kicker="Vorschau · Maddraxikon" title="Zeitleiste">
    @php($events = $timeline['teasers'])
    @if ($events)
        <p>Entdecke {{ count($events) === 3 ? 'drei ' : '' }}Ereignisse aus dem Maddraxiversum und die Hefte, in denen du mehr darüber erfährst.</p>
        <ol class="mx-events">
            @foreach ($events as $event)
                <li>
                    <span>{{ $event['label'] }}</span>
                    <strong>{{ $event['title'] }}</strong>
                    @if ($event['world'])<span>{{ $event['world'] }}</span>@endif
                    <span>{{ implode(', ', $event['sources']) }}</span>
                </li>
            @endforeach
        </ol>
        <small>Aus dem <a href="https://de.maddraxikon.com/index.php?title=Maddraxikon:Jahreskalender">Maddraxikon</a> · bearbeitet · <a href="https://creativecommons.org/licenses/by/4.0/deed.de">CC BY 4.0</a></small>
    @else
        <p>Die AG Maddraxikon bereitet die erste Auswahl vor.</p>
    @endif
</x-einschlag.reward-dialog>

<x-einschlag.reward-dialog name="archive" kicker="Volltextsuche" title="Kompendium">
    <x-einschlag.reward-visual name="archive" />
    <div>
        <h3>In welchem Heft kommt Waashton vor?</h3>
        <p>Gib einen Namen oder einen Ort ein. Die Volltextsuche zeigt dir die Fundstellen in über 800 Veröffentlichungen aus dem Maddraxiversum.</p>
    </div>
</x-einschlag.reward-dialog>

<x-einschlag.reward-dialog name="chart" kicker="Auswertungen" title="Statistiken">
    <x-einschlag.reward-visual name="chart" />
    <div>
        <h3>Wie oft tritt Aruula auf?</h3>
        <p>Vergleiche die Auftritte deiner Lieblingsfiguren oder sieh nach, welche Romane im Fanclub besonders gut ankommen. Du schaltest jede Auswertung einzeln frei.</p>
    </div>
</x-einschlag.reward-dialog>

<x-einschlag.reward-dialog name="covers" kicker="Titelbilder" title="Cover-Bildersuche">
    <div class="mx-books">
        @foreach ([699 => 'In die Finsternis', 700 => 'Blackout', 701 => 'Kampf um das Licht'] as $number => $title)
            <figure>
                <img alt="{{ $title }}" loading="lazy" src="{{ asset("images/einschlag/mx-{$number}.webp") }}">
                <figcaption>MX {{ $number }}</figcaption>
            </figure>
        @endforeach
    </div>
    <div>
        <h3>Auf welchem Cover ist Aruula zu sehen?</h3>
        <p>Suche nach Figuren oder Motiven. Die Stichwörter aus dem Maddraxikon helfen dir, das richtige Titelbild wiederzufinden.</p>
    </div>
</x-einschlag.reward-dialog>

<x-einschlag.reward-dialog name="models" kicker="Downloads" title="Modelle & Bauanleitungen">
    <img class="mx-models" alt="PROTO aus Klemmbausteinen und das wandelnde Haus" loading="lazy"
        src="{{ asset('images/einschlag/vorschau/modelle.webp') }}" width="992" height="451">
    <div>
        <h3><img alt="" src="{{ asset('images/einschlag/icons/file.svg') }}"> PROTO <small>PDF</small></h3>
        <p>Mit der Bauanleitung baust du das Amphibienfahrzeug Stein für Stein aus Klemmbausteinen nach.</p>
    </div>
    <div>
        <h3><img alt="" src="{{ asset('images/einschlag/icons/box.svg') }}"> Das wandelnde Haus <small>FBX</small></h3>
        <p>Schau dir das 3D-Modell aus MADDRAX Band 683 von allen Seiten an und lade es herunter.</p>
    </div>
</x-einschlag.reward-dialog>

<x-einschlag.reward-dialog name="baxx" kicker="Mitgliedschaft" title="So funktionieren Baxx">
    <ol class="mx-unlock">
        <li>
            <h3>Mach mit</h3>
            <p>Schreib eine Rezension, bewerte ein Cover oder tausche einen Roman mit einem anderen Mitglied.</p>
        </li>
        <li>
            <h3>Sammle Baxx</h3>
            <p>Du bekommst Baxx für jeden Tausch und für Meilensteine bei Rezensionen oder Cover-Bewertungen.</p>
        </li>
        <li>
            <h3>Schalte deine Favoriten frei</h3>
            <p>Wähle im Mitgliederbereich unter „Belohnungen“ dein Angebot aus. Was du freischaltest, behältst du dauerhaft.</p>
        </li>
    </ol>
</x-einschlag.reward-dialog>
