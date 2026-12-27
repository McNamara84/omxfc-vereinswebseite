<div class="overflow-x-auto rounded-box border border-base-300 bg-base-100">
    <table class="table table-sm sm:table-md">
        <caption class="p-4 text-left">
            <strong>Maddraxiversum · Länder, Reiserouten und Suche</strong>
            <p>Der Grundzugang umfasst Ittalya, die Alanta-See mit ihren Randmeeren und die Unterwasserorte.
                Das Nordmeer bis zur Beringsee mit den Nebelinseln und Tromsoy sowie die Pazifa-See mit Hawaii, den Galapagos-Inseln und der Bucht von Sub’Sisco sind automatisch ohne zusätzliche Baxx freigeschaltet.
                Auch die Midaa-See mit ihren kleinen Inseln und das Südpolarmeer rund um die Antakis gehören dazu.
                Die Reiserouten von Matt und Aruula im Zyklus Euree sind enthalten.
                Weitere Zyklen und Länder kannst du unabhängig voneinander freischalten. Der Kartennebel gilt auch für gekaufte Routen.
                Mit der Ortssuche findest du Orte und Landschaften auf der Karte, auch unter ihrem heutigen Namen.</p>
        </caption>
        <thead>
            <tr>
                <th scope="col">Freischaltung</th>
                <th scope="col" class="text-right">Preis</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-right">Aktion</th>
            </tr>
        </thead>
        <tbody>
            @foreach($mapRewards as $reward)
                <tr wire:key="map-reward-{{ $reward['id'] }}">
                    <th scope="row" class="whitespace-normal">{{ $reward['title'] }}</th>
                    <td class="text-right tabular-nums">{{ $reward['honorary'] ? 'Kostenlos' : $reward['cost_baxx'].' Baxx' }}</td>
                    <td>
                        @if ($reward['honorary'])
                            Grundzugang als Ehrenmitglied
                        @elseif ($reward['upcoming'])
                            {{ \App\Services\MaddraxiversumAccess::COMING_SOON }}
                        @elseif ($reward['requires_map'])
                            {{ $reward['purchased'] ? 'Gekauft · Grundzugang fehlt' : 'Zuerst Maddraxiversum freischalten' }}
                        @elseif ($reward['purchased'])
                            <span class="font-semibold text-success">Freigeschaltet</span>
                        @elseif ($reward['wallet_unavailable'])
                            Guthaben wird geprüft
                        @elseif (!$reward['can_afford'])
                            Noch {{ $reward['missing_baxx'] }} Baxx nötig
                        @else
                            Verfügbar
                        @endif
                    </td>
                    <td class="text-right">
                        @if (!$reward['requires_map'] && $reward['purchased'])
                            <a class="link link-primary" href="{{ route('maddraxiversum.index') }}">Zur Karte</a>
                        @elseif (!$reward['upcoming'] && !$reward['requires_map'] && $reward['can_afford'])
                            <button type="button" class="btn btn-primary btn-sm"
                                wire:click="purchase({{ $reward['id'] }}, {{ $reward['cost_baxx'] }})"
                                wire:confirm="{{ $reward['title'] }} für {{ $reward['cost_baxx'] }} Baxx freischalten? Du hast {{ $this->availableBaxx }} Baxx verfügbar. Danach bleiben {{ $this->availableBaxx - $reward['cost_baxx'] }} Baxx."
                                wire:loading.attr="disabled" wire:target="purchase">
                                Freischalten<span class="sr-only"> für {{ $reward['title'] }}</span>
                            </button>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
