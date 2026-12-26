<x-app-layout title="Impressum – Offizieller MADDRAX Fanclub e. V." description="Vorstand, Kontakt und Vereinsregistereintrag gemäß § 5 DDG.">
    <x-einschlag.banner title="Impressum" art="archiv">
        Offizieller MADDRAX Fanclub e. V.
    </x-einschlag.banner>

    <nav class="mx-frame mx-years" aria-label="Inhalt">
        <span class="mx-label">Inhalt</span>
        <a href="#geltungsbereich">Geltungsbereich ↓</a>
        <a href="#soziale-medien">Soziale Medien ↓</a>
        <a href="#eintragung">Eintragung ↓</a>
        <a href="#vorstand">Angaben gemäß § 5 DDG ↓</a>
        <a href="#kontakt">Direkter Kontakt ↓</a>
    </nav>
    <div class="mx-frame mx-story mx-impressum">

        <section class="mx-imprint">
            <div class="space-y-6">
                <x-ui.panel title="Geltungsbereich" id="geltungsbereich" description="Dieses Impressum umfasst die Hauptdomain und alle zugehörigen Unterseiten des Vereinsauftritts.">
                    <p>Dieses Impressum gilt für alle Angebote unter der Domain <strong>maddrax-fanclub.de</strong> inklusive aller Subdomains (Unterseiten).</p>
                </x-ui.panel>

                <x-ui.panel title="Soziale Medien" id="soziale-medien" description="Die Impressumspflicht gilt ebenso für unsere externen Profile und Community-Auftritte.">
                    <ul class="grid gap-3 sm:grid-cols-3">
                        <li class="rounded-xl border border-base-content/10 bg-base-100/72 px-4 py-3">
                            <a href="https://www.facebook.com/mxikon" target="_blank" rel="noopener noreferrer" class="link link-primary font-medium">Facebook</a>
                        </li>
                        <li class="rounded-xl border border-base-content/10 bg-base-100/72 px-4 py-3">
                            <a href="https://www.instagram.com/offizieller_maddrax_fanclub/" target="_blank" rel="noopener noreferrer" class="link link-primary font-medium">Instagram</a>
                        </li>
                        <li class="rounded-xl border border-base-content/10 bg-base-100/72 px-4 py-3">
                            <a href="https://www.youtube.com/@mxikon" target="_blank" rel="noopener noreferrer" class="link link-primary font-medium">YouTube</a>
                        </li>
                    </ul>
                </x-ui.panel>

                <x-ui.panel title="Eintragung" id="eintragung" description="Die Angaben zum Registereintrag bleiben hier transparent und schnell auffindbar.">
                    <p>Vereinsregister beim Amtsgericht Potsdam<br>
                        Registernummer VR 9677</p>
                </x-ui.panel>
            </div>

            <div class="space-y-6 xl:sticky xl:top-6">
                <x-ui.panel title="Angaben gemäß § 5 DDG" id="vorstand">
                    <div class="space-y-4 text-sm leading-relaxed sm:text-base">
                        <div>
                            <p class="font-semibold">Offizieller MADDRAX Fanclub e. V.</p>
                            <p class="mt-2">Gemäß <a class="link" href="{{ route('satzung') }}#satzung-7">§ 7 der Satzung</a>
                                vertreten zwei Vorstandsmitglieder gemeinsam den Verein gerichtlich und außergerichtlich.</p>
                            <p class="mt-2">Tatjana Antipanova (1. Vorsitzende)<br>
                                Dr. Arndt Büssing (2. Vorsitzender)</p>
                            <p class="mt-2">
                                {{ config('content.kontakt.strasse') }}<br>
                                {{ config('content.kontakt.ort') }}<br>
                                Deutschland</p>
                        </div>

                        <div class="rounded-xl border border-base-content/10 bg-base-100/72 px-4 py-3">
                            <p>E-Mail: <a href="mailto:{{ config('content.kontakt.email') }}" class="link link-primary">{{ config('content.kontakt.email') }}</a></p>
                            <p class="mt-2">Telefon: <a href="tel:{{ str_replace(' ', '', config('content.kontakt.telefon')) }}" class="link link-primary">{{ config('content.kontakt.telefon') }}</a></p>
                        </div>
                    </div>
                </x-ui.panel>

                <x-ui.panel title="Direkter Kontakt" id="kontakt" description="Für rechtliche Rückfragen oder formale Anliegen ist der Vorstand der richtige Einstieg.">
                    <div class="flex flex-col gap-3">
                        <a href="mailto:{{ config('content.kontakt.email') }}" class="btn btn-primary rounded-full">E-Mail schreiben</a>
                        <a href="{{ route('datenschutz') }}" wire:navigate class="btn btn-ghost rounded-full bg-base-100/75">Zum Datenschutz</a>
                    </div>
                </x-ui.panel>
            </div>
        </section>

        @php
            $organizationStructuredData = [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => 'Offizieller MADDRAX Fanclub e. V.',
                'legalName' => 'Offizieller MADDRAX Fanclub e. V.',
                'foundingDate' => '2023-05-20',
                'url' => 'https://www.maddrax-fanclub.de',
                'address' => [
                    '@type' => 'PostalAddress',
                    'streetAddress' => 'Guido-Seeber-Weg 12',
                    'postalCode' => '14480',
                    'addressLocality' => 'Potsdam',
                    'addressCountry' => 'DE',
                ],
                'contactPoint' => [
                    '@type' => 'ContactPoint',
                    'telephone' => '+49 179 4218330',
                    'email' => config('content.kontakt.email'),
                    'contactType' => 'customer service',
                ],
                'sameAs' => [
                    'https://www.facebook.com/mxikon',
                    'https://www.instagram.com/offizieller_maddrax_fanclub/',
                    'https://www.youtube.com/@mxikon',
                ],
            ];
        @endphp
        <script type="application/ld+json">
            @json($organizationStructuredData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        </script>
    </div>
    <x-einschlag.more />
</x-app-layout>
