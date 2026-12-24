<x-member-layout>
    <x-member-page>
        <x-ui.page-header title="Verwaltung" description="Deine Aufgaben und Zuständigkeiten im Verein." />
        <div class="mx-columns-internal">
            <div class="mx-stack-internal">
                @if ($applications !== null || $proofs !== null)
                    <section class="mx-sheet">
                        <h2>Zur Prüfung</h2>
                        @if ($applications !== null)
                            <x-einschlag.management-link :href="route('verwaltung.antraege')" title="Mitgliedsanträge"
                                :description="$applications === 1 ? '1 offener Antrag' : $applications.' offene Anträge'" icon="o-user" />
                        @endif
                        @if ($proofs !== null)
                            <x-einschlag.management-link :href="route('todos.index', ['filter' => 'pending'])" title="Challenges prüfen"
                                :description="$proofs === 1 ? '1 offener Nachweis' : $proofs.' offene Nachweise'" icon="o-check-circle" />
                        @endif
                        @can('manage', \App\Models\User::class)
                            <x-einschlag.management-link :href="route('mitglieder.index')" title="Mitglieder verwalten"
                                description="Rollen, Kontaktdaten und Export" icon="o-users" />
                        @endcan
                    </section>
                @endif

                @if ($links->hasAny(['admin.veranstaltungen.index', 'admin.auktionen.index', 'admin.umfragen.index']))
                    <section class="mx-sheet">
                        <h2>Vereinsleben</h2>
                        @foreach ([
                            'admin.veranstaltungen.index' => ['Veranstaltungen', 'Programm, Anmeldungen und VIP-Autoren'],
                            'admin.auktionen.index' => ['Auktionen', 'Artikel und Zuschläge'],
                            'admin.umfragen.index' => ['Umfragen', 'Aktuelle Abstimmung und Ergebnisse'],
                        ] as $key => [$title, $description])
                            @if ($links->has($key))
                                <x-einschlag.management-link :href="$links[$key]['href']" :title="$title" :description="$description" :icon="$links[$key]['icon']" />
                            @endif
                        @endforeach
                    </section>
                @endif

                @if ($groups->isNotEmpty() || $user->hasVorstandRole())
                    <section class="mx-sheet">
                        <h2>Projekte und Teams</h2>
                        @if ($groups->isNotEmpty() && $links->has('ag.index'))
                            <x-einschlag.management-link :href="route('ag.index')" title="Meine Arbeitsgruppen"
                                description="Leitung, Mitglieder und Aufgaben" icon="o-user-group" />
                        @endif
                        @can('manage-rpg-experience')
                            <x-einschlag.management-link :href="route('verwaltung.spielleitung')" title="Spielleitung"
                                description="Abenteuer, Figuren und Verbesserungen" image="abenteuer" />
                        @endcan
                        @can('create', \App\Models\Todo::class)
                            <x-einschlag.management-link :href="route('todos.create')" title="Challenge erstellen"
                                description="Aufgabe und Baxx festlegen" icon="o-credit-card" />
                        @endcan
                        @if ($user->hasVorstandRole() || $user->isOwnerOfTeam('AG Fanhörbücher'))
                            <x-einschlag.management-link :href="route('hoerbuecher.index')" title="EARDRAX"
                                description="Folgen und Sprechrollen" image="eardrax" />
                        @endif
                        @can('create', \App\Models\ThreeDModel::class)
                            <x-einschlag.management-link :href="route('3d-modelle.index')" title="3D-Modelle"
                                description="Dateien, Vorschaubilder und Downloads" icon="o-cube" />
                        @endcan
                    </section>
                @endif
                @if ($links->has('rewards.admin') || $user->hasAnyMitgliederTeamRole(\App\Enums\Role::Admin))
                    <section class="mx-sheet">
                        <h2>Archive</h2>
                        @if ($links->has('rewards.admin'))
                            <x-einschlag.management-link :href="route('kompendium.admin')" title="Kompendium"
                                description="Romane und Downloads" image="kompendium" />
                            <x-einschlag.management-link :href="route('kompendium.admin.search-statistics')" title="Suchstatistik"
                                description="Suchanfragen im Kompendium" icon="o-magnifying-glass" />
                        @endif
                        @if ($user->hasAnyMitgliederTeamRole(\App\Enums\Role::Admin))
                            <x-einschlag.management-link :href="route('rewards.admin.maddraxikon')" title="Maddraxikon"
                                description="Beiträge und Baxx" image="maddraxikon" />
                        @endif
                    </section>
                @endif
            </div>

            <aside class="mx-stack-internal">
                @if ($links->hasAny(['admin.fanfiction.index', 'admin.touren.index', 'newsletter.create']))
                    <section class="mx-sheet">
                        <h2>Redaktion</h2>
                        @foreach ($links->only(['admin.fanfiction.index', 'admin.touren.index', 'newsletter.create']) as $link)
                            <a class="mx-row-link" href="{{ $link['href'] }}" wire:navigate>{{ $link['title'] }}</a>
                        @endforeach
                        @if ($links->has('newsletter.create'))
                            <a class="mx-row-link" href="{{ route('newsletter.archiv.admin.index') }}" wire:navigate>Newsletter-Archiv</a>
                            <a class="mx-row-link" href="{{ route('admin.meetings') }}" wire:navigate>Online-Treffen</a>
                        @endif
                    </section>
                @endif
                @if ($links->has('kassenbuch.index'))
                    <section class="mx-sheet">
                        <h2>Finanzen</h2>
                        @foreach ($links->only(['kassenbuch.index', 'admin.statistiken.index']) as $link)
                            <a class="mx-row-link" href="{{ $link['href'] }}" wire:navigate>{{ $link['title'] }}</a>
                        @endforeach
                        <a class="mx-row-link" href="{{ route('kassenbuch.index') }}#korrekturen">Korrekturen</a>
                    </section>
                @endif
                @if ($links->has('rewards.admin'))
                    <section class="mx-sheet">
                        <h2>Administration</h2>
                        @foreach ($links->only(['admin.messages.index', 'arbeitsgruppen.index', 'rewards.admin', 'admin.datenbank.index']) as $link)
                            <a class="mx-row-link" href="{{ $link['href'] }}" wire:navigate>{{ $link['title'] }}</a>
                        @endforeach
                    </section>
                @endif
                @if ($groups->isNotEmpty())
                    <section class="mx-sheet">
                        <h2>Teamverwaltung</h2>
                        @foreach ($groups as $group)
                            @can('view', $group)
                                <a class="mx-row-link" href="{{ route('teams.show', $group) }}" wire:navigate>{{ $group->name }}</a>
                            @endcan
                        @endforeach
                    </section>
                @endif
            </aside>
        </div>
    </x-member-page>
</x-member-layout>
