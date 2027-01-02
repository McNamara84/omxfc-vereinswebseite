@props(['detailed' => false, 'standalone' => false, 'timeline' => ['teasers' => [], 'throughYear' => null]])
@php
    $previews = [
        'world' => [
            'Interaktive Weltkarte',
            'Folge Matt und Aruula auf MAPDRAX und entdecke die Schauplätze ihrer Reise.',
            'Wo liegt der Ort, an dem Matt und Aruula gerade sind? Zoome in die interaktive Weltkarte von MAPDRAX und erkunde die Umgebung.',
        ],
        'timeline' => [
            'Zeitleiste',
            $timeline['throughYear']
                ? "Reise von der Vorzeit bis ins Jahr {$timeline['throughYear']} und finde die Hefte zu jedem Ereignis."
                : 'Reise durch die Geschichte des Maddraxiversums und finde die Hefte zu jedem Ereignis.',
        ],
        'archive' => [
            'Kompendium',
            'Durchsuche über 800 Veröffentlichungen aus dem Maddraxiversum im Volltext.',
            'In welchem Band taucht Waashton auf? Die Volltextsuche findet Textstellen in über 800 Veröffentlichungen aus dem Maddraxiversum.',
        ],
        'chart' => [
            'Statistiken',
            'Finde die beliebtesten Romane und sieh nach, welche Figuren am häufigsten auftreten.',
            'Schalte einzelne Auswertungen frei. Vergleiche die beliebtesten Romane oder schau nach, welche Figuren besonders häufig auftreten.',
        ],
        'covers' => [
            'Cover-Bildersuche',
            'Du hast das Cover vor Augen, aber der Titel fehlt? Suche nach Figuren oder Motiven.',
            'Du hast Aruula auf einem Titelbild vor Augen? Gib die Figur oder ein Motiv als Suchbegriff ein. Die Bildersuche nutzt die Schlagwörter aus dem Maddraxikon.',
        ],
        'models' => [
            'Modelle & Bauanleitungen',
            'Baue den PROTO aus Klemmbausteinen oder lade das wandelnde Haus als 3D-Modell herunter.',
        ],
    ];
    $order = $detailed ? ['archive', 'world', 'covers', 'chart'] : array_keys($previews);
@endphp
<section id="baxx" @class(['mx-rewards', 'mx-rewards--full' => $detailed, 'mx-rewards--home' => ! $detailed]) @unless($detailed) x-data @endunless>
    <div class="mx-reward-art">
        <div class="mx-frame">
            @if($detailed)
                <p class="mx-kicker">Das Belohnungssystem</p>
                @if($standalone)
                    <h1>So funktionieren <span>Baxx</span></h1>
                @else
                    <h2>So funktionieren <span>Baxx</span></h2>
                @endif
                <ol class="mx-steps">
                    <li><h3>Mach mit</h3><p>Schreib eine Rezension zum neuesten Band, bewerte ein Cover oder tausch einen Roman mit einem anderen Mitglied.</p></li>
                    <li><h3>Sammle Baxx</h3><p>Baxx sind unsere Belohnung fürs Mitmachen. Du bekommst sie für abgeschlossene Tauschvorgänge und für Meilensteine bei Rezensionen oder Cover-Bewertungen.</p></li>
                    <li><h3>Schalte deine Favoriten frei</h3><p>Wähle im Mitgliederbereich unter „Belohnungen“, wofür du deine Baxx einsetzt. Was du freischaltest, behältst du dauerhaft.@if (\App\Services\Maddraxikon\MaddraxikonAccess::enabled()) Nur die Maddraxikon-Monatskarte gilt jeweils einen Monat.@endif</p></li>
                </ol>
            @else
                <p class="mx-kicker">Das Baxx-Belohnungssystem</p>
                <h2>Entdecke die Geheimnisse <span>des Maddraxiversums</span></h2>
                <p>Für Rezensionen, Cover-Bewertungen und <span class="mx-wide">abgeschlossene Tauschvorgänge</span><span class="mx-narrow">Romantausch</span> sammelst du Baxx. Damit schaltest du Angebote dauerhaft frei.</p>
            @endif
        </div>
    </div>
    <div class="mx-frame">
        @if($detailed)
            <a class="mx-inline" href="{{ route('zeitleiste.preview') }}" wire:navigate>Die Zeitleiste entdecken</a>
            <p class="mx-rule">Mit Baxx freischaltbar</p>
        @endif
        <div class="mx-reward-grid">
            @foreach($order as $key)
                @php([$title, $short] = $previews[$key])
                @if($detailed)
                    <article>
                        <x-einschlag.reward-visual :name="$key" detailed />
                        <div><h3>{{ $title }}</h3><p>{{ $previews[$key][2] }}</p></div>
                    </article>
                @else
                    <article class="mx-feature mx-feature--{{ $key }}">
                        <x-einschlag.reward-visual :name="$key" :timeline="$timeline" />
                        <h3>
                            <a href="{{ route($key === 'timeline' ? 'zeitleiste.preview' : 'baxx') }}"
                                aria-haspopup="dialog" x-on:click.prevent="$refs.{{ $key }}.showModal()">{{ $title }}</a>
                        </h3>
                        <p>
                            @if($key === 'chart')
                                <span class="mx-wide">{{ $short }}</span>
                                <span class="mx-narrow">Welche Romane sind besonders beliebt? Welche Figuren treten am häufigsten auf?</span>
                            @elseif($key === 'models')
                                <span class="mx-wide">{{ $short }}</span>
                                <span class="mx-narrow">Baue den PROTO aus Klemmbausteinen oder lade das wandelnde Haus in 3D herunter.</span>
                            @else
                                {{ $short }}
                            @endif
                        </p>
                    </article>
                @endif
            @endforeach
        </div>
        @if($detailed)
            <p class="mx-note">In der AG Maddraxikon hast du automatisch Zugang zum Kompendium und zur Bildersuche.</p>
            @if($standalone)
                <a class="mx-cta" href="{{ route('mitglied.werden') }}#antrag">Zum Online-Antrag</a>
            @endif
        @else
            <div class="mx-reward-more">
                <a class="mx-inline" href="{{ route('baxx') }}" aria-haspopup="dialog"
                    x-on:click.prevent="$refs.baxx.showModal()">So funktionieren Baxx</a>
            </div>
            <x-einschlag.reward-details :timeline="$timeline" />
        @endif
    </div>
</section>
