<x-member-layout title="Zeitleiste">
    <section class="zt zt-intro">
        <div class="zt-box">
            <p class="zt-kicker">Lesen &amp; Entdecken{{ $draft ? ' · AG-Entwurf' : '' }}</p>
            <h1>Zeitleiste</h1>
            @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
            @if(!$ready)
                <h2>Die erste Ausgabe ist in Prüfung</h2>
                <p>Sobald die AG Maddraxikon die Einträge bis zum 10. Jahrhundert freigegeben hat, kannst du die Zeitleiste hier öffnen.</p>
            @elseif(!$unlocked)
                <h2>Von der Vorzeit bis zum 10. Jahrhundert</h2>
                <p>Erkunde vier Zoomstufen, springe zu einem Jahr oder suche nach Figuren, Orten und Heften. Du erhältst die gesamte Zeitleiste inklusive aller späteren Ergänzungen.</p>
                @if(!$reward->is_active)
                    <p>Neue Freischaltungen sind momentan pausiert.</p>
                @elseif($wallet['warning'])
                    <p role="alert">{{ $wallet['warning'] }}</p>
                @else
                    <p>Dein Guthaben beträgt <b>{{ $wallet['availableBaxx'] }} Baxx</b>. Die Zeitleiste kostet einmalig <b>{{ $reward->cost_baxx }} Baxx</b>.</p>
                    @if($wallet['availableBaxx'] >= $reward->cost_baxx)
                        <form method="post" action="{{ route('zeitleiste.purchase', request()->query()) }}">
                            @csrf
                            <input type="hidden" name="price" value="{{ $reward->cost_baxx }}">
                            <label><input type="checkbox" name="confirm" required> Ich bestätige den Kauf. Danach habe ich {{ $wallet['availableBaxx'] - $reward->cost_baxx }} Baxx.</label>
                            <button class="zt-btn zt-primary">Für {{ $reward->cost_baxx }} Baxx freischalten</button>
                        </form>
                    @else
                        <p>Dir fehlen noch {{ $reward->cost_baxx - $wallet['availableBaxx'] }} Baxx.</p>
                    @endif
                @endif
                <a class="zt-btn" href="{{ route('zeitleiste.preview') }}">Vorschau ansehen</a>
            @elseif(!$confirmed)
                <h2>Achtung, Spoiler bis Band 703</h2>
                <p>Auch Ereignisse aus der Vorzeit können spätere Wendungen verraten. Nach deiner Bestätigung siehst du die gesamte Chronologie einschließlich künftiger Ergänzungen. Diesen Hinweis zeigen wir dir nur einmal.</p>
                <form method="post" action="{{ route('zeitleiste.confirm', request()->query()) }}">
                    @csrf
                    <div class="zt-actions">
                        <button class="zt-btn zt-primary">Zeitleiste mit Spoilern öffnen</button>
                        <a class="zt-btn" href="{{ route('dashboard') }}">Später lesen</a>
                    </div>
                </form>
            @endif
            @if($editor)
                <a class="zt-btn" href="{{ route('verwaltung.zeitleiste') }}">Zur AG-Prüfung <x-mary-icon name="o-arrow-right" /></a>
            @endif
        </div>
    </section>
</x-member-layout>
