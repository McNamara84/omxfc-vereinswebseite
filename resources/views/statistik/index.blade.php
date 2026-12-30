{{-- resources/views/statistik/index.blade.php --}}
<x-member-layout>
    <x-member-page class="mx-statistics space-y-6">

        @php
            $statisticSections = collect($statisticSections ?? []);
            $statisticSectionLookup = $statisticSections->keyBy('id');
            $unlockedStatisticsCount = $statisticSections
                ->filter(fn (array $section) => in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                ->count();
        @endphp

        <x-ui.page-header
            title="Statistik"
            eyebrow="Maddraxiversum in Zahlen"
            description="Wer hat wie viele Romane geschrieben? Entdecke die Zahlen zu Figuren, Zyklen und Bewertungen."
            data-testid="page-header"
        >
            <x-slot:actions>
                <div class="flex flex-wrap gap-2 lg:justify-end">
                    <span class="badge badge-outline rounded-full px-3 py-3">{{ $statisticSections->count() }} Statistiken</span>
                    <span class="badge badge-primary badge-outline rounded-full px-3 py-3">{{ $unlockedStatisticsCount }} freigeschaltet</span>
                </div>
            </x-slot:actions>
        </x-ui.page-header>

        <div class="mx-columns-internal">
            <div class="min-w-0 mx-chart-nav">
                @include('statistik.partials.quicknav', ['sections' => $statisticSections])
            </div>

            <div class="flex-1 space-y-6" data-statistik-sections-wrapper>
                {{-- Card 1 – Balkendiagramm (≥ 2 Baxx) --}}
                @php($section = $statisticSectionLookup->get('author-chart'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="authorChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Maddrax-Romane je Autor:in
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="authorChart" type="author" :labels="$authorCounts->keys()" :values="$authorCounts->values()" heading="authorChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>


                {{-- Card 2 – Teamplayer-Tabelle (≥ 4 Baxx) --}}
                @php($section = $statisticSectionLookup->get('teamplayer'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 class="text-xl font-semibold text-primary mb-4 text-center">
                        Top Teamplayer
                    </h2>
                    @if($sectionUnlocked)

                    <div class="overflow-x-auto">
                        <table class="table mx-review-table mx-records">
                            <thead>
                                <tr>
                                    <th>Rang</th>
                                    <th>Autor:in</th>
                                    <th>Gemeinsame Romane</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($teamplayerTable as $i => $row)
                                    <tr>
                                        <td data-label="Rang">{{ $i + 1 }}</td>
                                        <td data-label="Autor:in">{{ $row['author'] }}</td>
                                        <td data-label="Gemeinsame Romane">{{ $row['count'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>

                {{-- Card 3 – Top 10 Maddrax-Romane (≥ 5 Baxx) --}}
                @php($section = $statisticSectionLookup->get('top-romane'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 class="text-xl font-semibold text-primary mb-4 text-center">
                        Top 10 Maddrax-Romane
                    </h2>
                    @if($sectionUnlocked)

                    <div class="overflow-x-auto">
                        <table class="table mx-review-table mx-records">
                            <thead>
                                <tr>
                                    <th>Nr.</th>
                                    <th>Titel</th>
                                    <th>Autor:in</th>
                                    <th>Ø&nbsp;Bewertung</th>
                                    <th>Stimmen</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($romaneTable as $row)
                                    <tr>
                                        <td data-label="Nr.">{{ $row['nummer'] }}</td>
                                        <td data-label="Titel">{{ $row['titel'] }}</td>
                                        <td data-label="Autor:in">{{ $row['autor'] }}</td>
                                        <td data-label="Ø Bewertung">{{ number_format($row['bewertung'], 2, ',', '.') }}</td>
                                        <td data-label="Stimmen">{{ $row['stimmen'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>
                {{-- Card 4 – Top-Autor:innen nach Ø‑Bewertung (≥ 7 Baxx) --}}
                @php($section = $statisticSectionLookup->get('top-autoren'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 class="text-xl font-semibold text-primary mb-4 text-center">
                        Top 10 Autor:innen nach Ø-Bewertung
                    </h2>
                    @if($sectionUnlocked)

                    <div class="overflow-x-auto">
                        <table class="table mx-review-table mx-records">
                            <thead>
                                <tr>
                                    <th>Rang</th>
                                    <th>Autor:in</th>
                                    <th>Ø&nbsp;Bewertung</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($topAuthorRatings as $i => $row)
                                    <tr>
                                        <td data-label="Rang">{{ $i + 1 }}</td>
                                        <td data-label="Autor:in">{{ $row['author'] }}</td>
                                        <td data-label="Ø Bewertung">{{ number_format($row['average'], 2, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>

                {{-- Card 5 – Top-Charaktere nach Auftritten (≥ 10 Baxx) --}}
                @php($section = $statisticSectionLookup->get('top-charaktere'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 class="text-xl font-semibold text-primary mb-4 text-center">
                        Top 10 Charaktere nach Auftritten
                    </h2>
                    @if($sectionUnlocked)

                    <div class="overflow-x-auto">
                        <table class="table mx-review-table mx-records">
                            <thead>
                                <tr>
                                    <th>Rang</th>
                                    <th>Charakter</th>
                                    <th>Auftritte</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($topCharacters as $i => $row)
                                    <tr>
                                        <td data-label="Rang">{{ $i + 1 }}</td>
                                        <td data-label="Charakter">{{ $row['name'] }}</td>
                                        <td data-label="Auftritte">{{ $row['count'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>

                {{-- Card 6 – Bewertungen im Maddraxikon (≥ 11 Baxx) --}}
                @php($section = $statisticSectionLookup->get('maddraxikon-bewertungen'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen im Maddraxikon
                    </h2>
                    @if($sectionUnlocked)
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <x-stat title="Ø-Bewertung" :value="number_format($averageRating, 2, ',', '.')" icon="o-star" />
                        <x-stat title="Stimmen insgesamt" :value="$totalVotes" icon="o-hand-thumb-up" />
                        <x-stat title="Ø-Stimmen pro Roman" :value="number_format($averageVotes, 2, ',', '.')" icon="o-chart-bar" />
                    </div>
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>
            {{-- Card 7 – Rezensionen unserer Mitglieder (≥ 12 Baxx) --}}
                @php($section = $statisticSectionLookup->get('mitglieds-rezensionen'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 class="text-xl font-semibold text-primary mb-4 text-center">
                        Rezensionen unserer Mitglieder
                    </h2>
                    @if($sectionUnlocked)

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <x-stat title="Rezensionen insgesamt" :value="$totalReviews" icon="o-document-text" />
                        <x-stat title="Ø Rezensionen pro Roman" :value="number_format($averageReviewsPerBook, 2, ',', '.')" icon="o-book-open" />
                        <x-stat title="Ø Kommentare pro Rezension" :value="number_format($avgCommentsPerReview, 2, ',', '.')" icon="o-chat-bubble-left-right" />
                    </div>

                    <div class="mt-6 grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div>
                            <h3 class="font-semibold mb-2">Meistkommentierte Rezensionen</h3>
                            <ul class="list-disc ml-5">
                                @foreach ($topCommentedReviews as $row)
                                    <li>{{ $row['title'] }} ({{ $row['comments'] }})</li>
                                @endforeach
                            </ul>
                        </div>

                        @if ($longestReviewAuthor)
                            <div>
                                <h3 class="font-semibold mb-2">Längste Rezensionen im Durchschnitt</h3>
                                <p>{{ $longestReviewAuthor['name'] }} ({{ $longestReviewAuthor['length'] }} Zeichen)</p>
                            </div>
                        @endif

                        <div>
                            <h3 class="font-semibold mb-2">Top Rezensent:innen</h3>
                            <ul class="list-disc ml-5">
                                @foreach ($topReviewers as $row)
                                    <li>{{ $row['name'] }} ({{ $row['count'] }})</li>
                                @endforeach
                            </ul>
                        </div>

                        @if ($mostReviewedBook)
                            <div>
                                <h3 class="font-semibold mb-2">Roman mit den meisten Rezensionen</h3>
                                <p>{{ $mostReviewedBook['title'] }} ({{ $mostReviewedBook['count'] }})</p>
                            </div>
                        @endif
                    </div>
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>
            {{-- Card 8 – Bewertungen des Euree-Zyklus (≥ 13 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-euree'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="eureeChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Euree-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="eureeChart" type="cycle" :labels="$eureeLabels" :values="$eureeValues" heading="eureeChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 9 – Bewertungen des Meeraka-Zyklus (≥ 14 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-meeraka'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="meerakaChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Meeraka-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="meerakaChart" type="cycle" :labels="$meerakaLabels" :values="$meerakaValues" heading="meerakaChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 10 – Bewertungen des Expeditions-Zyklus (≥ 15 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-expedition'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="expeditionChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Expeditions-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="expeditionChart" type="cycle" :labels="$expeditionLabels" :values="$expeditionValues" heading="expeditionChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 11 – Bewertungen des Kratersee-Zyklus (≥ 16 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-kratersee'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="kraterseeChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Kratersee-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="kraterseeChart" type="cycle" :labels="$kraterseeLabels" :values="$kraterseeValues" heading="kraterseeChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 12 – Bewertungen des Daa'muren-Zyklus (≥ 17 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-daamuren'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="daaMurenChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Daa'muren-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="daaMurenChart" type="cycle" :labels="$daaMurenLabels" :values="$daaMurenValues" heading="daaMurenChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 13 – Bewertungen des Wandler-Zyklus (≥ 18 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-wandler'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="wandlerChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Wandler-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="wandlerChart" type="cycle" :labels="$wandlerLabels" :values="$wandlerValues" heading="wandlerChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 14 – Bewertungen des Mars-Zyklus (≥ 19 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-mars'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="marsChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Mars-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="marsChart" type="cycle" :labels="$marsLabels" :values="$marsValues" heading="marsChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 15 – Bewertungen des Ausala-Zyklus (≥ 20 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-ausala'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="ausalaChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Ausala-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="ausalaChart" type="cycle" :labels="$ausalaLabels" :values="$ausalaValues" heading="ausalaChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 16 – Bewertungen des Afra-Zyklus (≥ 21 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-afra'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="afraChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Afra-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="afraChart" type="cycle" :labels="$afraLabels" :values="$afraValues" heading="afraChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 17 – Bewertungen des Antarktis-Zyklus (≥ 22 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-antarktis'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="antarktisChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Antarktis-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="antarktisChart" type="cycle" :labels="$antarktisLabels" :values="$antarktisValues" heading="antarktisChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 18 – Bewertungen des Schatten-Zyklus (≥ 23 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-schatten'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="schattenChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Schatten-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="schattenChart" type="cycle" :labels="$schattenLabels" :values="$schattenValues" heading="schattenChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 19 – Bewertungen des Ursprung-Zyklus (≥ 24 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-ursprung'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="ursprungChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Ursprung-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="ursprungChart" type="cycle" :labels="$ursprungLabels" :values="$ursprungValues" heading="ursprungChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 20 – Bewertungen des Streiter-Zyklus (≥ 25 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-streiter'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="streiterChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Streiter-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="streiterChart" type="cycle" :labels="$streiterLabels" :values="$streiterValues" heading="streiterChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 21 – Bewertungen des Archivar-Zyklus (≥ 26 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-archivar'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="archivarChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Archivar-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="archivarChart" type="cycle" :labels="$archivarLabels" :values="$archivarValues" heading="archivarChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 22 – Bewertungen des Zeitsprung-Zyklus (≥ 27 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-zeitsprung'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="zeitsprungChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Zeitsprung-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="zeitsprungChart" type="cycle" :labels="$zeitsprungLabels" :values="$zeitsprungValues" heading="zeitsprungChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 23 – Bewertungen des Fremdwelt-Zyklus (≥ 28 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-fremdwelt'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="fremdweltChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Fremdwelt-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="fremdweltChart" type="cycle" :labels="$fremdweltLabels" :values="$fremdweltValues" heading="fremdweltChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 24 – Bewertungen des Parallelwelt-Zyklus (≥ 29 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-parallelwelt'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="parallelweltChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Parallelwelt-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="parallelweltChart" type="cycle" :labels="$parallelweltLabels" :values="$parallelweltValues" heading="parallelweltChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 25 – Bewertungen des Weltenriss-Zyklus (≥ 30 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-weltenriss'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="weltenrissChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Weltenriss-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="weltenrissChart" type="cycle" :labels="$weltenrissLabels" :values="$weltenrissValues" heading="weltenrissChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 26 – Bewertungen des Amraka-Zyklus (≥ 31 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-amraka'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="amrakaChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Amraka-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="amrakaChart" type="cycle" :labels="$amrakaLabels" :values="$amrakaValues" heading="amrakaChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 27 – Bewertungen des Weltrat-Zyklus (≥ 32 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zyklus-weltrat'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="weltratChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen des Weltrat-Zyklus
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="weltratChart" type="cycle" :labels="$weltratLabels" :values="$weltratValues" heading="weltratChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 28 – Bewertungen der Hardcover (≥ 40 Baxx) --}}
                @php($section = $statisticSectionLookup->get('hardcover-bewertungen'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="hardcoverChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen der Hardcover
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="hardcoverChart" type="cycle" :labels="$hardcoverLabels" :values="$hardcoverValues" heading="hardcoverChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 29 – Hardcover je Autor:in (≥ 41 Baxx) --}}
                @php($section = $statisticSectionLookup->get('hardcover-autoren'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="hardcoverAuthorChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Maddrax-Hardcover je Autor:in
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="hardcoverAuthorChart" type="author" :labels="$hardcoverAuthorCounts->keys()" :values="$hardcoverAuthorCounts->values()" heading="hardcoverAuthorChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>


            {{-- Card 30 – TOP20 Maddrax-Themen (≥ 42 Baxx, nur Romane mit ≥ 8 Bewertungen, Themen in ≥ 5 Romanen) --}}
                @php($section = $statisticSectionLookup->get('top-themen'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 class="text-xl font-semibold text-primary mb-4 text-center">
                        TOP20 Maddrax-Themen
                    </h2>
                    @if($sectionUnlocked)

                    <div class="overflow-x-auto">
                        <table class="table mx-review-table mx-records">
                            <thead>
                                <tr>
                                    <th>Rang</th>
                                    <th>Schlagwort</th>
                                    <th>Ø&nbsp;Bewertung</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($topThemes as $i => $row)
                                    <tr>
                                        <td data-label="Rang">{{ $i + 1 }}</td>
                                        <td data-label="Schlagwort">{{ $row['keyword'] }}</td>
                                        <td data-label="Ø Bewertung">{{ number_format($row['average'], 2, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
                @include('statistik.lock-message', ['sectionId' => $section['id']])
            </x-ui.panel>

            {{-- Card 31 – Bewertungen der Mission Mars-Heftromane (≥ 43 Baxx) --}}
                @php($section = $statisticSectionLookup->get('mission-mars-bewertungen'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="missionMarsChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen der Mission Mars-Heftromane
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="missionMarsChart" type="cycle" :labels="$missionMarsLabels" :values="$missionMarsValues" heading="missionMarsChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 31b – Mission Mars-Heftromane je Autor:in (≥ 44 Baxx) --}}
                @php($section = $statisticSectionLookup->get('mission-mars-autoren'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="missionMarsAuthorChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Mission Mars-Heftromane je Autor:in
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="missionMarsAuthorChart" type="author" :labels="$missionMarsAuthorCounts->keys()" :values="$missionMarsAuthorCounts->values()" heading="missionMarsAuthorChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 32 – Bewertungen der Heftromane „Das Volk der Tiefe“ (≥ 45 Baxx) --}}
                @php($section = $statisticSectionLookup->get('volk-der-tiefe-bewertungen'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="volkDerTiefeChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen der Heftromane „Das Volk der Tiefe“
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="volkDerTiefeChart" type="cycle" :labels="$volkDerTiefeLabels" :values="$volkDerTiefeValues" heading="volkDerTiefeChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 32b – Heftromane „Das Volk der Tiefe“ je Autor:in (≥ 46 Baxx) --}}
                @php($section = $statisticSectionLookup->get('volk-der-tiefe-autoren'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="volkDerTiefeAuthorChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Heftromane „Das Volk der Tiefe“ je Autor:in
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="volkDerTiefeAuthorChart" type="author" :labels="$volkDerTiefeAuthorCounts->keys()" :values="$volkDerTiefeAuthorCounts->values()" heading="volkDerTiefeAuthorChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 33 – Bewertungen der 2012-Heftromane (≥ 47 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zweitausendzwoelf-bewertungen'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="zweitausendzwoelfChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen der 2012-Heftromane
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="zweitausendzwoelfChart" type="cycle" :labels="$zweitausendzwoelfLabels" :values="$zweitausendzwoelfValues" heading="zweitausendzwoelfChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 33b – 2012-Heftromane je Autor:in (≥ 48 Baxx) --}}
                @php($section = $statisticSectionLookup->get('zweitausendzwoelf-autoren'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="zweitausendzwoelfAuthorChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        2012-Heftromane je Autor:in
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="zweitausendzwoelfAuthorChart" type="author" :labels="$zweitausendzwoelfAuthorCounts->keys()" :values="$zweitausendzwoelfAuthorCounts->values()" heading="zweitausendzwoelfAuthorChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 34 – Bewertungen der Heftromane „Die Abenteurer“ (≥ 33 Baxx) --}}
                @php($section = $statisticSectionLookup->get('abenteurer-bewertungen'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="abenteurerChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Bewertungen der Heftromane „Die Abenteurer“
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="abenteurerChart" type="cycle" :labels="$abenteurerLabels" :values="$abenteurerValues" heading="abenteurerChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 34b – Heftromane „Die Abenteurer“ je Autor:in (≥ 34 Baxx) --}}
                @php($section = $statisticSectionLookup->get('abenteurer-autoren'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 id="abenteurerAuthorChartTitle" class="text-xl font-semibold text-primary mb-4 text-center">
                        Heftromane „Die Abenteurer“ je Autor:in
                    </h2>
                    @if($sectionUnlocked)
                    <x-einschlag.chart id="abenteurerAuthorChart" type="author" :labels="$abenteurerAuthorCounts->keys()" :values="$abenteurerAuthorCounts->values()" heading="abenteurerAuthorChartTitle" />
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>



            {{-- Card 35 – TOP10 Lieblingsthemen (≥ 50 Baxx) --}}
                @php($section = $statisticSectionLookup->get('lieblingsthemen'))
                @php($sectionUnlocked = in_array('statistik-' . $section['id'], $unlockedSlugs, true))
                <x-ui.panel
                    id="{{ $section['id'] }}"
                    data-statistik-section
                    tabindex="-1"
                    class="relative">
                    <h2 class="text-xl font-semibold text-primary mb-4 text-center">
                        TOP10 Lieblingsthemen
                    </h2>
                    @if($sectionUnlocked)

                    <div class="overflow-x-auto">
                        <table class="table mx-review-table mx-records">
                            <thead>
                                <tr>
                                    <th>Rang</th>
                                    <th>Thema</th>
                                    <th>Anzahl</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($topFavoriteThemes as $i => $row)
                                    <tr>
                                        <td data-label="Rang">{{ $i + 1 }}</td>
                                        <td data-label="Thema">{{ $row['thema'] }}</td>
                                        <td data-label="Anzahl">{{ $row['count'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                    @include('statistik.lock-message', ['sectionId' => $section['id']])
                </x-ui.panel>
            </div>
        </div>

    </x-member-page>
</x-member-layout>
