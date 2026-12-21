<x-member-layout>
    <div class="py-4 flex flex-col h-[calc(100dvh-65px)]">
        <div class="flex-grow mx-auto w-full px-4 lg:px-6">
            <div class="bg-base-100 overflow-hidden shadow-xl rounded-lg h-full flex flex-col">
                <div class="maddraxiversum-map relative p-4 flex-grow flex flex-col">
                    @if ($showMap)
                        <div id="map" data-maddraxiversum-map
                             data-places="{{ json_encode($places, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}"
                             data-max-zoom="{{ $maxZoom }}"
                             data-world-zoom="{{ $worldZoom }}"
                             data-sea-zoom="{{ $seaZoom }}"
                             @if ($offers)
                                 data-country-offers="{{ json_encode($offers, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) }}"
                                 data-country-purchase="{{ route('maddraxiversum.purchase', '__country__') }}"
                                 data-country-wallet="{{ json_encode(['availableBaxx' => $wallet['availableBaxx'], 'warning' => $wallet['warning']], JSON_THROW_ON_ERROR) }}"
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
                             class="isolate w-full flex-grow border border-base-content/10 rounded" style="background-color: black"></div>
                        @include('maddraxiversum.journeys')
                        @foreach ($places as $place)
                            @isset($place['plan'])
                                @include('maddraxiversum.place-plan')
                            @endisset
                        @endforeach
                        @include('maddraxiversum.feedback')
                        @if ($offers)
                            @include('maddraxiversum.countries')
                        @endif
                    @else
                        <div class="bg-warning/10 border-l-4 border-warning text-warning-content p-4">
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
            </div>
        </div>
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
