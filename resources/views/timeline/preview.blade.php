<x-app-layout title="Zeitleiste – Offizieller MADDRAX Fanclub e. V." description="Reise durch die Geschichte des Maddraxiversums von der Vorzeit bis zum 10. Jahrhundert.">
    <section class="zt zt-intro">
        <div class="zt-box">
            <p class="zt-kicker">Lesen &amp; Entdecken · Vorschau</p>
            <h1>Zeitleiste</h1>
            <p>Wie kam das Leben auf den Mars? Was geschah in der Antarktis? Reise von der Vorzeit bis zum 10. Jahrhundert durch das Maddraxiversum. Entdecke Zusammenhänge, alternative Welten und die passenden Hefte.</p>
            @if($teasers)
                <div class="zt-examples">
                    @foreach($teasers as $item)
                        <article class="zt-paper">
                            <small>{{ $item['label'] }}</small>
                            <strong>{{ $item['title'] }}</strong>
                            @if($item['world'])<span>{{ $item['world'] }}</span>@endif
                            <span>{{ implode(' · ', $item['sources']) }}</span>
                        </article>
                    @endforeach
                </div>
            @else
                <p>Die AG Maddraxikon bereitet die erste Auswahl vor.</p>
            @endif
            <p>Einmalig {{ $price }} Baxx als Mitglied. Alle späteren Ergänzungen sind enthalten. Ehrenmitglieder und die AG Maddraxikon haben freien Zugang.</p>
            <div class="zt-actions">
                <a class="zt-btn zt-primary" href="{{ route('zeitleiste.index') }}">{{ auth()->check() ? 'Zur Zeitleiste' : 'Als Mitglied anmelden' }} <x-mary-icon name="o-arrow-right" /></a>
                <a class="zt-btn" href="{{ route('mitglied.werden') }}">Mitglied werden</a>
            </div>
            <p class="zt-muted">Quelltexte aus dem <a href="https://de.maddraxikon.com/index.php?title=Maddraxikon:Jahreskalender">Maddraxikon</a> · redaktionell bearbeitet · <a href="https://creativecommons.org/licenses/by/4.0/deed.de">CC BY 4.0</a></p>
        </div>
    </section>
</x-app-layout>
