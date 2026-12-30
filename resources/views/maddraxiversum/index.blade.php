<x-member-layout>
    <div @class(['maddraxiversum-map relative', 'mx-atlas' => $showMap, 'mx-frame py-8' => ! $showMap])>
        <h1 class="sr-only">MAPDRAX</h1>
        @if ($showMap)
            <div id="map" data-maddraxiversum-map
                 data-places="{{ json_encode($places, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
                 @if ($placePreviews)
                     data-place-previews="{{ json_encode($placePreviews, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) }}"
                 @endif
                 data-max-zoom="{{ $maxZoom }}"
                 @if ($millan)
                     data-millan-url="{{ url('maddraxiversum/karte/ittalya/millan/__asset__').$reviewQuery }}"
                     @if ($canRevealWorld)
                         data-world-millan-url="{{ url('maddraxiversum/karte/welt/millan/__asset__').$reviewQuery }}"
                     @endif
                 @endif
                 @if ($zueri && $personalZueri)
                     data-zueri-url="{{ url('maddraxiversum/karte/ittalya/zueri/__asset__').$reviewQuery }}"
                 @endif
                 @if ($zueri && $canRevealWorld)
                     data-world-zueri-url="{{ url('maddraxiversum/karte/welt/zueri/__asset__').$reviewQuery }}"
                 @endif
                 @if ($coellen && $personalCoellen)
                     data-coellen-url="{{ url('maddraxiversum/karte/ittalya/coellen/__asset__').$reviewQuery }}"
                 @endif
                 @if ($coellen && $canRevealWorld)
                     data-world-coellen-url="{{ url('maddraxiversum/karte/welt/coellen/__asset__').$reviewQuery }}"
                 @endif
                 @if ($bryssels && $personalBryssels)
                     data-bryssels-url="{{ url('maddraxiversum/karte/ittalya/bryssels/__asset__').$reviewQuery }}"
                 @endif
                 @if ($bryssels && $canRevealWorld)
                     data-world-bryssels-url="{{ url('maddraxiversum/karte/welt/bryssels/__asset__').$reviewQuery }}"
                 @endif
                 @if ($landan && $personalLandan)
                     data-landan-url="{{ url('maddraxiversum/karte/ittalya/landan/__asset__').$reviewQuery }}"
                 @endif
                 @if ($landan && $canRevealWorld)
                     data-world-landan-url="{{ url('maddraxiversum/karte/welt/landan/__asset__').$reviewQuery }}"
                 @endif
                 @if ($inseln && $personalInseln)
                     data-inseln-url="{{ url('maddraxiversum/karte/ittalya/inseln/__asset__').$reviewQuery }}"
                 @endif
                 @if ($inseln && $canRevealWorld)
                     data-world-inseln-url="{{ url('maddraxiversum/karte/welt/inseln/__asset__').$reviewQuery }}"
                 @endif
                 @if ($parii && $personalParii)
                     data-parii-url="{{ url('maddraxiversum/karte/ittalya/parii/__asset__').$reviewQuery }}"
                 @endif
                 @if ($parii && $canRevealWorld)
                     data-world-parii-url="{{ url('maddraxiversum/karte/welt/parii/__asset__').$reviewQuery }}"
                 @endif
                 data-world-zoom="{{ $worldZoom }}"
                 data-sea-zoom="{{ $seaZoom }}"
                 @if ($offers || $cycleOffers || $searchOffer)
                     data-cycle-offers="{{ json_encode($cycleOffers, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) }}"
                     data-cycle-purchase="{{ route('maddraxiversum.purchase-cycle', '__cycle__') }}"
                     data-country-offers="{{ json_encode($offers, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) }}"
                     data-country-purchase="{{ route('maddraxiversum.purchase', '__country__') }}"
                     data-country-wallet="{{ json_encode(['availableBaxx' => $wallet['availableBaxx'], 'warning' => $wallet['warning']], JSON_THROW_ON_ERROR) }}"
                     @if ($searchOffer)
                         data-search-offer="{{ json_encode($searchOffer, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) }}"
                         data-search-purchase="{{ route('maddraxiversum.purchase-search') }}"
                     @endif
                 @endif
                 @if ($review !== null)
                     data-feedback-position="{{ json_encode($review, JSON_THROW_ON_ERROR) }}"
                 @endif
                 data-tile-url="{{ url('maddraxiversum/karte/ittalya/{z}/{x}/{y}').$reviewQuery }}"
                 data-labels-url="{{ route('maddraxiversum.labels', 'ittalya').$reviewQuery }}"
                 data-journeys-url="{{ route('maddraxiversum.journeys', 'ittalya').$reviewQuery }}"
                 @if ($canRevealWorld)
                     data-world-tile-url="{{ url('maddraxiversum/karte/welt/{z}/{x}/{y}').$reviewQuery }}"
                     data-world-labels-url="{{ route('maddraxiversum.labels', 'welt').$reviewQuery }}"
                     data-world-journeys-url="{{ route('maddraxiversum.journeys', 'welt').$reviewQuery }}"
                 @endif
                 class="isolate size-full" role="region" aria-label="Interaktive Weltkarte MAPDRAX"></div>
            @include('maddraxiversum.journeys')
            @includeWhen($canSearch, 'maddraxiversum.search')
            @if ($millan || $zueri || $coellen || $bryssels || $landan || $parii || $inseln)
                @include('maddraxiversum.millan')
            @endif
            <dialog data-polar-overview aria-labelledby="polar-title"
                    class="m-auto w-[min(94vw,60rem)] rounded-2xl bg-[#0b2534] p-4 text-white backdrop:bg-black/70">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-xl font-bold" id="polar-title">Nordpolarmeer</h2>
                    <form method="dialog">
                        <button class="btn btn-sm" autofocus>Schließen</button>
                    </form>
                </div>
                <figure>
                    <div class="relative mx-auto w-full max-w-[94vh]">
                        <img data-src="{{ route('maddraxiversum.polar').$reviewQuery }}" width="1152" height="812"
                             alt="Polansicht des Nordpolarmeers. Die Beringstraße liegt oben, Groland unten links und Spizborgh unten rechts. Land ist schwarz abgedeckt.">
                        <svg class="absolute inset-0 w-full" viewBox="0 0 1152 812" aria-hidden="true">
                            <circle cx="576" cy="406" r="52" stroke="#ffd28c" stroke-dasharray="8 5" stroke-width="3" fill="none"/>
                            <circle cx="576" cy="406" r="5" fill="#ffd28c"/>
                        </svg>
                    </div>
                    <figcaption class="text-sm">Der gestrichelte Kreis markiert den Kartenrand bei 85,05° Nord.
                        In der Mitte liegt der geografische Nordpol des bisherigen Gradnetzes.</figcaption>
                </figure>
            </dialog>
            @foreach ($places as $place)
                @isset($place['plan'])
                    @include('maddraxiversum.place-plan')
                @endisset
            @endforeach
            @if ($waashton)
                @include('maddraxiversum.city-plan', ['plan' => $waashton, 'atlas' => 'waashton', 'name' => 'Waashton', 'title' => 'Stadtplan von Waashton'])
            @endif
            @if ($maryland)
                @include('maddraxiversum.city-plan', ['plan' => $maryland, 'atlas' => 'maryland', 'name' => 'Maryland', 'title' => 'Ortspläne von Maryland'])
            @endif
            @if ($floydaa)
                @include('maddraxiversum.city-plan', ['plan' => $floydaa, 'atlas' => 'floydaa', 'name' => 'Floydaa', 'title' => 'Schauplätze von Floydaa'])
            @endif
            @if ($virginia)
                @include('maddraxiversum.city-plan', ['plan' => $virginia, 'atlas' => 'virginia', 'name' => 'Virginia', 'title' => 'Schauplätze von Virginia'])
            @endif
            @if ($tennessee)
                @include('maddraxiversum.city-plan', ['plan' => $tennessee, 'atlas' => 'tennessee', 'name' => 'Tennessee', 'title' => 'Schauplätze von Tennessee'])
            @endif
            @if ($northCarolina)
                @include('maddraxiversum.city-plan', ['plan' => $northCarolina, 'atlas' => 'north-carolina', 'name' => 'North Carolina', 'title' => 'Schauplätze von North Carolina'])
            @endif
            @if ($southCarolina)
                @include('maddraxiversum.city-plan', ['plan' => $southCarolina, 'atlas' => 'south-carolina', 'name' => 'South Carolina', 'title' => 'Schauplätze von South Carolina'])
            @endif
            @if ($georgia)
                @include('maddraxiversum.city-plan', ['plan' => $georgia, 'atlas' => 'georgia', 'name' => 'Georgia', 'title' => 'Schauplätze von Georgia'])
            @endif
            @if ($texx)
                @include('maddraxiversum.city-plan', ['plan' => $texx, 'atlas' => 'texx', 'name' => 'Texx', 'title' => 'Schauplätze von Texx'])
            @endif
            @if ($arkansas)
                @include('maddraxiversum.city-plan', ['plan' => $arkansas, 'atlas' => 'arkansas', 'name' => 'Arkansas', 'title' => 'Schauplätze von Arkansas'])
            @endif
            @if ($newMexico)
                @include('maddraxiversum.city-plan', ['plan' => $newMexico, 'atlas' => 'new-mexico', 'name' => 'New Mexico', 'title' => 'Schauplätze von New Mexico'])
            @endif
            @if ($oklahoma)
                @include('maddraxiversum.city-plan', ['plan' => $oklahoma, 'atlas' => 'oklahoma', 'name' => 'Oklahoma', 'title' => 'Schauplätze von Oklahoma'])
            @endif
            @if ($arizona)
                @include('maddraxiversum.city-plan', ['plan' => $arizona, 'atlas' => 'arizona', 'name' => 'Arizona', 'title' => 'Schauplätze von Arizona'])
            @endif
            @if ($nevada)
                @include('maddraxiversum.city-plan', ['plan' => $nevada, 'atlas' => 'nevada', 'name' => 'Nevada', 'title' => 'Schauplätze von Nevada'])
            @endif
            @if ($calfoonien)
                @include('maddraxiversum.city-plan', ['plan' => $calfoonien, 'atlas' => 'calfoonien', 'name' => 'Calfoonien', 'title' => 'Schauplätze von Calfoonien'])
            @endif
            @if ($oregon)
                @include('maddraxiversum.city-plan', ['plan' => $oregon, 'atlas' => 'oregon', 'name' => 'Oregon', 'title' => 'Schauplätze von Oregon'])
            @endif
            @if ($washington)
                @include('maddraxiversum.city-plan', ['plan' => $washington, 'atlas' => 'washington', 'name' => 'Washington', 'title' => 'Schauplätze von Washington'])
            @endif
            @if ($britischKolumbien)
                @include('maddraxiversum.city-plan', ['plan' => $britischKolumbien, 'atlas' => 'britisch-kolumbien', 'name' => 'Britisch-Kolumbien', 'title' => 'Schauplätze von Britisch-Kolumbien'])
            @endif
            @if ($yukon)
                @include('maddraxiversum.city-plan', ['plan' => $yukon, 'atlas' => 'yukon', 'name' => 'Yukon-Territorium', 'title' => 'Schauplätze im Yukon-Territorium'])
            @endif
            @if ($alaska)
                @include('maddraxiversum.city-plan', ['plan' => $alaska, 'atlas' => 'alaska', 'name' => 'Alaska', 'title' => 'Schauplätze in Alaska'])
            @endif
            @if ($tschukotka)
                @include('maddraxiversum.city-plan', ['plan' => $tschukotka, 'atlas' => 'tschukotka', 'name' => 'Tschukotka', 'title' => 'Schauplätze in Tschukotka'])
            @endif
            @if ($nordwestTerritorien)
                @include('maddraxiversum.city-plan', ['plan' => $nordwestTerritorien, 'atlas' => 'nordwest-territorien', 'name' => 'Nordwest-Territorien', 'title' => 'Schauplätze in den Nordwest-Territorien'])
            @endif
            @include('maddraxiversum.feedback')
            @if ($offers || $cycleOffers || $searchOffer)
                @include('maddraxiversum.countries')
            @endif
        @else
            <div class="bg-warning/10 border-l-4 border-warning text-base-content p-4">
                <p class="font-bold">Zugriff eingeschränkt</p>
                <p>Du musst diese Belohnung zuerst im Bereich <a href="/belohnungen" class="underline font-semibold">Belohnungen einlösen</a> freischalten.</p>
                @if ($baseReward)
                    <p>{{ $baseReward->description }} Der Grundzugang kostet {{ $baseReward->cost_baxx }} Baxx.</p>
                @else
                    <p>Der Grundzugang ist zurzeit nicht erhältlich.</p>
                @endif
                <p>{{ $wallet['warning'] ?? ('Du hast aktuell '.$wallet['availableBaxx'].' Baxx verfügbar.') }}</p>

                @if(($rewardConfiguration['effective_rule']['is_active'] ?? false) && ($rewardConfiguration['effective_rule']['points'] ?? 0) > 0)
                    <p class="mt-3 text-sm">
                        Aktuelle Vergaberegel für Missionen: <span class="font-semibold">{{ $rewardConfiguration['effective_rule']['rule_label'] }}</span>
                    </p>
                @endif

                @if($rewardConfiguration['prominent_special_offer'] ?? null)
                    <p class="mt-2 text-sm font-semibold">{{ $rewardConfiguration['prominent_special_offer']['banner_text'] }}</p>
                    @if($rewardConfiguration['prominent_special_offer']['banner_end_text'])
                        <p class="text-sm">{{ $rewardConfiguration['prominent_special_offer']['banner_end_text'] }}</p>
                    @endif
                @endif
            </div>
        @endif
    </div>

    {{-- Mission Modal --}}
    <x-modal id="mission-modal" without-trap-focus aria-labelledby="mission-title">
        <h3 id="mission-title" class="text-xl font-bold mb-4"></h3>
        <div id="mission-duration" class="mb-2 text-base-content"></div>
        <div id="mission-description" class="mb-6 text-base-content"></div>
        <x-slot:actions>
            <button type="button" id="start-mission" class="btn btn-primary w-full">Starte Mission</button>
        </x-slot:actions>
    </x-modal>
</x-member-layout>
