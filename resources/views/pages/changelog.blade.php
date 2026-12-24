<x-app-layout title="Changelog – Offizieller MADDRAX Fanclub e. V." description="Protokoll aller Aktualisierungen und Verbesserungen der Vereinswebseite des Offiziellen MADDRAX Fanclub e. V.">
    <x-einschlag.banner title="Changelog" art="terminal">
        Was sich auf der Vereinswebsite geändert hat, nach Version und Datum geordnet.
    </x-einschlag.banner>

    <div class="mx-frame mx-story mx-changelog">

        <section class="mx-history">
            <x-ui.panel title="Änderungen an der Vereinswebseite" description="Jede Version fasst Verbesserungen, neue Funktionen und Korrekturen in einem aufklappbaren Eintrag zusammen.">
                <livewire:changelog />
            </x-ui.panel>

            <div class="mx-context">
                <x-ui.panel title="Wie du den Changelog liest" description="Die Release-Notizen verwenden einfache Typmarker, damit Änderungen schneller einsortiert werden können.">
                    <div class="grid gap-3 text-sm leading-relaxed text-base-content/76 sm:text-base">
                        <div class="rounded-none border border-base-content/10 bg-base-100/72 px-4 py-3">
                            <span class="badge badge-success badge-soft rounded-full">NEW / ADDED</span>
                            <p class="mt-2">Neue Funktionen, neue Inhalte oder neue Einstiege.</p>
                        </div>
                        <div class="rounded-none border border-base-content/10 bg-base-100/72 px-4 py-3">
                            <span class="badge badge-info badge-soft rounded-full">IMPROVED / CHANGED</span>
                            <p class="mt-2">Überarbeitete Abläufe, Design-Updates oder strukturelle Verbesserungen.</p>
                        </div>
                        <div class="rounded-none border border-base-content/10 bg-base-100/72 px-4 py-3">
                            <span class="badge badge-error badge-soft rounded-full">FIXED</span>
                            <p class="mt-2">Fehlerbehebungen und verlässlicher gemachte bestehende Funktionen.</p>
                        </div>
                    </div>
                </x-ui.panel>

                <x-ui.panel title="Wofür das nützlich ist" description="Der Changelog macht sichtbare Produktpflege transparent und hilft, Änderungen auch nach einem späteren Einstieg nachzuvollziehen.">
                    <ul class="grid gap-3 text-sm leading-relaxed text-base-content/76 sm:text-base">
                        <li class="rounded-none border border-base-content/10 bg-base-100/72 px-4 py-3">Mitglieder sehen auf einen Blick, was sich seit ihrem letzten Besuch geändert hat.</li>
                        <li class="rounded-none border border-base-content/10 bg-base-100/72 px-4 py-3">Der Verein dokumentiert Releases nachvollziehbar und öffentlich.</li>
                        <li class="rounded-none border border-base-content/10 bg-base-100/72 px-4 py-3">Rückfragen zu neuen Funktionen lassen sich leichter auf konkrete Versionen beziehen.</li>
                    </ul>
                </x-ui.panel>
            </div>
        </section>
    </div>
    <x-einschlag.more />
</x-app-layout>
