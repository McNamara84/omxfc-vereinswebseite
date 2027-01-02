<x-app-layout title="Datenschutzerklärung – Offizieller MADDRAX Fanclub e. V." description="Welche Daten der Verein auf der Website verarbeitet, wer sie erhält und wie du deine Rechte ausübst.">
    <x-einschlag.banner title="Datenschutz" art="terminal">
        Hier erfährst du, welche Daten wir bei deinem Besuch, bei einer Anmeldung und während deiner Mitgliedschaft verwenden.
    </x-einschlag.banner>

    @php($contact = config('content.kontakt'))
    <div class="mx-frame mx-story mx-datenschutz">
        <section class="mx-document">
            <nav aria-label="Inhalt" class="mx-toc">
                <h2 class="mx-rule flex items-center gap-2"><img alt="" src="{{ asset('images/einschlag/icons/file.svg') }}"> Inhalt</h2>
                <ol>
                    <li><a href="#datenschutz-1">Verantwortlicher</a></li>
                    <li><a href="#datenschutz-2">Zwecke und Rechtsgrundlagen</a></li>
                    <li><a href="#hosting">Hosting und Protokolle</a></li>
                    <li><a href="#cookies">Cookies und Browserspeicher</a></li>
                    <li><a href="#mitgliedsantrag">Mitgliedsantrag und Konto</a></li>
                    <li><a href="#statistik">Seitenaufrufe und Geräte</a></li>
                    <li><a href="#kompendium">Suche im Kompendium</a></li>
                    <li><a href="#mitgliederkarte">Mitgliederkarte</a></li>
                    <li><a href="#ag-kontakt">Kontakt zu Arbeitsgruppen</a></li>
                    <li><a href="#veranstaltungen">Veranstaltungen und PayPal</a></li>
                    <li><a href="#termine">Google Kalender und Zoom</a></li>
                    <li><a href="#newsletter">Newsletter</a></li>
                    <li><a href="#umfragen">Umfragen</a></li>
                    <li><a href="#datenschutz-6">Maddraxikon und Baxx</a></li>
                    <li><a href="#datenschutz-7">Feedback</a></li>
                    <li><a href="#datenschutz-4">Empfänger und Auslandsbezug</a></li>
                    <li><a href="#datenschutz-5">Speicherdauer</a></li>
                    <li><a href="#datenschutz-8">Deine Rechte</a></li>
                    <li><a href="#datenschutz-9">Beschwerde</a></li>
                    <li><a href="#datenschutz-10">Datensicherheit</a></li>
                </ol>
            </nav>
            <div class="mx-prose">
                <div class="space-y-4">
                    <section id="datenschutz-1" class="mx-article">
                        <h2>Verantwortlicher</h2>
                        <p>Offizieller MADDRAX Fanclub e. V., vertreten durch den Vorstand<br>
                            {{ $contact['strasse'] }}<br>
                            {{ $contact['ort'] }}, Deutschland<br>
                            <a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a>
                        </p>
                        <p>Stand der Datenschutzerklärung vom 26. Dezember 2026</p>
                    </section>

                    <section id="datenschutz-2" class="mx-article">
                        <h2>Zweck der Verarbeitung</h2>
                        <p>Du kannst die öffentlichen Seiten ohne Mitgliedskonto lesen. Bei Anträgen, Anfragen, Bestellungen oder der Teilnahme an Vereinsangeboten verarbeiten wir die dafür benötigten Angaben. Freiwillige Felder kannst du leer lassen.</p>
                        <h3 id="datenschutz-3">Rechtsgrundlage der Verarbeitung</h3>
                        <p>Wir nennen bei jeder Funktion den Zweck und die Grundlage nach der Datenschutz-Grundverordnung (DSGVO). Art. 6 Abs. 1 lit. a betrifft deine Einwilligung, lit. b Verträge und von dir angefragte vorvertragliche Schritte, lit. c gesetzliche Pflichten und lit. f berechtigte Interessen. Gegen eine Verarbeitung aufgrund unserer Interessen kannst du <a href="#datenschutz-8">Widerspruch einlegen</a>.</p>
                    </section>

                    <section id="hosting" class="mx-article">
                        <h2>Hosting und Server-Logs</h2>
                        <p>Unsere Website wird bei der netcup GmbH, Emmy-Noether-Straße 10, 76131 Karlsruhe, Deutschland, am Standort Karlsruhe betrieben. Bei einem Aufruf verarbeitet der Webserver deine IP-Adresse, Zeitpunkt, aufgerufenen Pfad, Anfragemethode, Protokoll, Antwortstatus, übertragene Datenmenge und Browserkennung (User-Agent). Die Server-Logfiles werden nach 14 Tagen gelöscht.</p>
                        <p>Wir nutzen die Protokolle, um die Seite auszuliefern, Störungen einzugrenzen und Angriffe abzuwehren. Dazu begrenzen wir auch die Zahl bestimmter Anfragen, etwa nach IP-Adresse bei Formularen. Diese Interessen sind Grundlage nach Art. 6 Abs. 1 lit. f DSGVO.</p>
                        <p>Die Anwendung protokolliert gesondert Fehler und technische Vorgänge. Bei aktiviertem Fehlerbericht erhalten Administratoren per E-Mail auch Angaben zur betroffenen Seite, zum Browser und gegebenenfalls Konto-ID, Name, E-Mail, Team und Rolle. Wir benötigen diese Daten zur Fehlerbehebung. Für diese Berichte und Versandprotokolle gelten die <a href="#datenschutz-5">Löschkriterien der Anwendung</a>.</p>
                    </section>

                    <section id="cookies" class="mx-article">
                        <h2>Cookies und Browserspeicher</h2>
                        <p>Für die Sitzung und zum Schutz von Formularen vor fremden Anfragen setzen wir Cookies (Sitzungskennung und XSRF-TOKEN). Zur Sitzung können IP-Adresse, Browserkennung, Zeitpunkt der letzten Aktivität, Formulardaten und bei Anmeldung die Konto-ID gehören. Nach {{ (int) config('session.lifetime') }} Minuten ohne Aktivität läuft die Sitzung ab.</p>
                        <p>Wählst du „Angemeldet bleiben“, ermöglicht ein länger gültiges Cookie die erneute Anmeldung. Du kannst es durch Abmelden oder Löschen im Browser entfernen. Für gewählte Ansichten, etwa Kartenfilter und aufgeklappte Texte, nutzen wir auch den Browserspeicher. Session Storage endet mit dem Tab, Local Storage bleibt bis zur Änderung oder Löschung der Websitedaten im Browser erhalten.</p>
                        <p>Soweit die Speicherung oder der Zugriff für die von dir angeforderte Funktion unbedingt erforderlich ist, gilt § 25 Abs. 2 Nr. 2 TDDDG. Die Verarbeitung dient dem Zugang zum Vereinskonto (Art. 6 Abs. 1 lit. b DSGVO) und unserem Interesse an einer sicheren, funktionierenden Website (Art. 6 Abs. 1 lit. f DSGVO). Bei gesperrten Cookies können Anmeldung und Formulare ausfallen.</p>
                    </section>

                    <section id="mitgliedsantrag" class="mx-article">
                        <h2>Mitgliedsantrag und Konto</h2>
                        <p>Für den Antrag benötigen wir Vor- und Nachnamen, Straße, Hausnummer, Postleitzahl, Stadt, Land, E-Mail-Adresse, Passwort mit Bestätigung und die Höhe des Jahresbeitrags. Du bestätigst außerdem die Satzung. Ohne die Pflichtangaben können wir den Online-Antrag nicht bearbeiten. Wir prüfen Eingaben zum Teil schon beim Verlassen eines Felds. Für die Antragsübersicht liegt der Passwort-Hash vorübergehend in der Sitzung. Auch im Konto speichern wir das Passwort nur als Hash.</p>
                        <p>Die Handynummer für Rückfragen und die Antwort auf „Wie hast du von uns erfahren?“ sind freiwillig. Die Antwort hilft uns zu beurteilen, wie Interessierte auf den Verein aufmerksam werden. Unser Interesse an erreichbaren Ansprechpersonen und der Verbesserung unserer Öffentlichkeitsarbeit ist Grundlage nach Art. 6 Abs. 1 lit. f DSGVO.</p>
                        <p>Nach dem Absenden legen wir ein vorläufiges Konto an und senden dir einen Bestätigungslink. Nach der Bestätigung erhalten Vorstand, Kassenwart und Administration die Antragsangaben einschließlich freiwilliger Angaben per E-Mail. Das Passwort und sein Hash sind davon ausgenommen. Bei Ablehnung löscht die Website das vorläufige Konto. Für die Korrespondenz gelten die <a href="#datenschutz-5">allgemeinen Löschkriterien</a>.</p>
                        <p>Wir verwenden die Daten zur Aufnahme, für Vereinspost, Beiträge, Kontozugang und Mitgliederverwaltung (Art. 6 Abs. 1 lit. b DSGVO). Angaben zu Beiträgen und Zahlungen verarbeiten wir auch für die gesetzlich erforderliche Buchführung (Art. 6 Abs. 1 lit. c DSGVO).</p>
                        <h3>Was andere Mitglieder sehen</h3>
                        <p>Im Mitgliederbereich sind je nach Berechtigung unter anderem Name oder Alias, Profilbild, Rolle, Eintrittsdatum, freigegebene Kontaktwege sowie eigene Beiträge, Aktivitäten und Baxx sichtbar. Für Mitgliederliste und Profil aktualisieren wir den Zeitpunkt der letzten Aktivität. Daraus kann der Online-Status angezeigt werden. Das dient dem Austausch im Verein (Art. 6 Abs. 1 lit. f DSGVO). Verwaltungsdetails wie die Beitragshöhe bleiben auf die zuständigen Rollen und das eigene Konto beschränkt.</p>
                    </section>

                    <section id="statistik" class="mx-article">
                        <h2>Seitenaufrufe, Browser und Geräte</h2>
                        <p>Bei angemeldeten Besuchen zählen wir Seitenaufrufe nach Seitenbereich, Tag und typischer Nutzungszeit. Aus der Browserkennung bestimmen wir Browser, Browserfamilie und Geräteklasse. Wir führen dafür getrennte Summen. Die Statistik speichert keine Konto-ID, Namen, IP-Adressen, vollständigen Pfade oder Browserkennungen. Einzelne Mitglieder können in der Verwaltungsstatistik nicht ausgewählt werden.</p>
                        <p>Vorstand, Kassenwart und Administration nutzen die Zahlen, um gefragte Angebote zu erkennen und die Website für verwendete Geräte zu testen. Das ist unser berechtigtes Interesse nach Art. 6 Abs. 1 lit. f DSGVO. Die Zähler erfassen Aufrufe, auch wenn dieselbe Person eine Seite mehrfach besucht. Der Online-Status im Profil und technische Protokolle sind davon getrennt.</p>
                    </section>

                    <section id="kompendium" class="mx-article">
                        <h2>Suche im Kompendium</h2>
                        <p>Für die Volltextsuche prüfen wir deine Zugangsberechtigung und verarbeiten deinen Suchtext, die gewählten Serien und die Sortierung, um passende Buchstellen zu finden. Das dient der Bereitstellung des freigeschalteten Mitgliederangebots (Art. 6 Abs. 1 lit. b DSGVO).</p>
                        <p>Die Suchstatistik speichert ausschließlich Tageszähler. Wir zählen Suchstarts, Filter- und Sortierwechsel sowie Anfragen über die Suchschnittstelle. Dabei unterscheiden wir Anfragen mit und ohne Treffer, ungültige Eingaben und technische Fehler. Auch hybride Suchen und Laufzeiten ab einer Sekunde werden gezählt.</p>
                        <p>Die Zähler enthalten weder Suchtexte noch Konto-IDs, Rollen, IP-Adressen oder genaue Zeitpunkte. Die Administration kann keine Suchverläufe einzelner Mitglieder abrufen. Wir verwenden die Summen, um Fehler und Verzögerungen zu erkennen und die Suche zu verbessern (Art. 6 Abs. 1 lit. f DSGVO). Die Tageswerte bleiben bis zum Zurücksetzen der Statistik erhalten. Für Sitzungen und technische Protokolle gelten die <a href="#hosting">oben beschriebenen Regeln</a>.</p>
                    </section>

                    <section id="mitgliederkarte" class="mx-article">
                        <h2>Mitgliederkarte und OpenStreetMap</h2>
                        <p>Damit Mitglieder Kontakte in ihrer Region finden können, ermitteln wir einen ungefähren Standort. Schon beim Anlegen eines Kontos kann unser Server dazu Postleitzahl und Land zusammen mit einer Kontaktadresse des Vereins an den Suchdienst Nominatim der OpenStreetMap Foundation senden. Die Anfrage enthält weder deinen Namen noch Straße oder Hausnummer. Das Ergebnis wird für dieselbe Kombination 30 Tage zwischengespeichert. Die Koordinaten werden auch beim Konto hinterlegt.</p>
                        <p>Mitglieder mit freigeschalteter Karte sehen für aktive Mitglieder mit Standort den Namen oder Alias, Wohnort, Rolle, Profillink und einen zufällig versetzten Kartenpunkt. Die Kartenansicht mit diesen Angaben wird bis zu 24 Stunden zwischengespeichert. Die Freischaltung regelt, wer die Karte ansehen kann. Auch wer sie selbst nicht freigeschaltet hat, kann auf ihr erscheinen.</p>
                        <p>Beim Öffnen der freigeschalteten Karte lädt dein Browser Kartenkacheln direkt von OpenStreetMap. Dabei erhält der Dienst insbesondere deine IP-Adresse, Browserinformationen und den angeforderten Kartenausschnitt. Die OpenStreetMap Foundation nutzt ein weltweites Netz von Servern. Einzelheiten stehen in ihren <a href="https://osmfoundation.org/wiki/Privacy_Policy" rel="noreferrer">Datenschutzhinweisen</a>.</p>
                        <p>Wir stützen die Verarbeitung auf unser Interesse an regionaler Vernetzung und der Darstellung der Karte (Art. 6 Abs. 1 lit. f DSGVO). Bei Einwänden zur Anzeige deines Wohnorts wende dich bitte an den <a href="#datenschutz-1">Vorstand</a>.</p>
                    </section>

                    <section id="ag-kontakt" class="mx-article">
                        <h2>Kontakt zu Arbeitsgruppen</h2>
                        <p>Wir leiten deinen Namen, deine E-Mail-Adresse und den Nachrichtentext an das Postfach der ausgewählten Arbeitsgruppe weiter. Diese Angaben brauchen wir, um deine Anfrage zuzuordnen und zu beantworten. Für den Versand liegt die Nachricht vorübergehend in einer Warteschlange. Im Postfach bleibt sie, solange die Bearbeitung und gegebenenfalls die Dokumentation der Anfrage es erfordern.</p>
                        <p>Unser berechtigtes Interesse ist der direkte Austausch mit Interessierten und der Schutz vor Spam (Art. 6 Abs. 1 lit. f DSGVO). Geht es um die Vorbereitung oder Durchführung eines Vertrags mit dir, gilt Art. 6 Abs. 1 lit. b DSGVO.</p>
                    </section>

                    <section id="veranstaltungen" class="mx-article">
                        <h2>Veranstaltungen, Bestellungen und PayPal</h2>
                        <p>Für die Anmeldung verwenden wir Name und E-Mail-Adresse aus dem Formular oder deinem Konto, gegebenenfalls Konto-ID und Mitgliedsstatus sowie freiwillig deine Mobilnummer. Dazu kommen Veranstaltung, Teilnahme, bestellte Artikel, Größen und Varianten, Betrag, Zahlungs- und Ausgabestatus sowie gegebenenfalls eine Transaktionsnummer. Die Bestätigung geht an dich, die Anmeldeinformation an die zuständige Veranstaltungsadresse. Das Organisationsteam nutzt die Angaben zur Planung, Ausgabe und Abrechnung. Eine Anmeldung kann als Aktivität im Mitgliederbereich erscheinen.</p>
                        <p>Die Verarbeitung dient der Anmeldung, Durchführung und Abwicklung von Bestellungen (Art. 6 Abs. 1 lit. b DSGVO). Für die Verbuchung von Teilnahme, Spenden und Zahlungen gelten auch gesetzliche Pflichten (Art. 6 Abs. 1 lit. c DSGVO). Wir benötigen die Anmeldedaten bis zur Abwicklung einschließlich offener Rückfragen und Ansprüche.</p>
                        <p>Wenn du für eine Spende oder Zahlung PayPal wählst, öffnest du den Dienst von PayPal (Europe) S.à r.l. et Cie, S.C.A., Luxemburg. Je nach Vorgang werden Empfänger, Währung und Betrag vorgegeben. PayPal erhält beim Öffnen auch IP- und Browserdaten und verarbeitet deine Zahlungsinformationen. Wir erhalten die zur Zuordnung der Zahlung nötigen Angaben. Mehr dazu in der <a href="https://www.paypal.com/de/legalhub/paypal/privacy-full" rel="noreferrer">Datenschutzerklärung von PayPal</a>.</p>
                        <p>Wenn du Baxx kaufst, speichern wir Baxx-Menge, Betrag, Kaufnummer, Status und Zeitpunkte sowie, wer die Zahlung bestätigt hat. Kassenwart, Vorstand und Administration nutzen diese Angaben, um den Zahlungseingang zu prüfen, die Baxx gutzuschreiben und den Kauf zu verbuchen (Art. 6 Abs. 1 lit. b und c DSGVO). Im Kassenbuch steht die Kaufnummer und nicht dein Name. Wird dein Konto gelöscht, bleibt der Kauf ohne Verbindung zu deinem Konto erhalten.</p>
                    </section>

                    <section id="termine" class="mx-article">
                        <h2>Google Kalender und Zoom</h2>
                        <p>Unser Server ruft den öffentlichen Vereinskalender regelmäßig bei Google ab und speichert die Terminliste bis zu 24 Stunden zwischen. Beim Lesen von <a href="{{ route('termine') }}">Termine</a> stellt dein Browser keine Verbindung zu Google her. Erst der externe Link öffnet Google Kalender. Dann kann Google unter anderem deine IP-Adresse, Browserdaten, Cookies und gegebenenfalls dein Google-Konto zuordnen. Siehe <a href="https://policies.google.com/privacy?hl=de" rel="noreferrer">Datenschutz bei Google</a>.</p>
                        <p>Wenn du einem Online-Treffen beitrittst, leiten wir dich zum Zoom-Raum der Gruppe weiter. Zoom verarbeitet unter anderem Anzeigename, Verbindungsdaten, IP-Adresse, Gerät und Teilnahmedauer. Je nach Nutzung sind Ton, Bild, Chat und geteilte Inhalte für die Teilnehmenden wahrnehmbar. Hinweise zu Verarbeitung und Speicherfristen findest du bei <a href="https://www.zoom.com/de/trust/privacy/privacy-statement/" rel="noreferrer">Zoom</a>.</p>
                        <p>Unser berechtigtes Interesse ist es, Termine bekanntzugeben und die Zusammenarbeit auch über große Entfernungen zu ermöglichen (Art. 6 Abs. 1 lit. f DSGVO).</p>
                    </section>

                    <section id="newsletter" class="mx-article">
                        <h2>Vereinsnewsletter</h2>
                        <p>Für Vereinsnachrichten wählen wir die Empfänger nach ihrer Rolle aus und versenden die Ausgaben einzeln an die Konto-E-Mail-Adresse. Das dient der Information über die Mitgliedschaft und das Vereinsleben (Art. 6 Abs. 1 lit. b DSGVO, soweit zur Mitgliedschaft erforderlich, sonst unser berechtigtes Informationsinteresse nach Art. 6 Abs. 1 lit. f DSGVO).</p>
                        <p>Zur Klärung von Zustellproblemen protokollieren wir bei Annahme durch den Mailserver Ausgabe, Konto-ID und Nachrichtenkennung. Freigegebene Ausgaben bleiben mit Inhalten und Zielgruppen im rollenabhängigen Archiv, solange sie für die Vereinsdokumentation benötigt werden. Fragen zum Bezug und Widersprüche kannst du an den <a href="#datenschutz-1">Vorstand</a> richten.</p>
                    </section>

                    <section id="umfragen" class="mx-article">
                        <h2>Öffentliche und interne Umfragen</h2>
                        <p>Wir speichern Umfrage, Antwort, Zeitpunkt und ob ein Gast oder ein Mitglied abgestimmt hat. Bei öffentlichen Umfragen bilden wir aus der IP-Adresse einen mit einem geheimen Schlüssel erzeugten Prüfwert (IP-Hash). Mit der Stimme speichern wir diesen Wert anstelle der IP-Adresse. Pro öffentlicher Umfrage ist nur eine Stimme je IP-Adresse möglich. Personen am selben Internetanschluss können sich daher gegenseitig ausschließen.</p>
                        <p>Bei angemeldeten Personen wird auch bei öffentlichen Umfragen die Konto-ID mit der Antwort gespeichert. Bei internen Umfragen prüfen wir die Stimmberechtigung und verhindern Mehrfachstimmen über das Konto. Diese Stimmen sind dem Konto zuordenbar.</p>
                        <p>Unser berechtigtes Interesse ist eine nachvollziehbare Auszählung ohne Mehrfachstimmen (Art. 6 Abs. 1 lit. f DSGVO). Die Archivierung beendet die Abstimmung. Sie löscht die Stimmen und Prüfwerte nicht automatisch. Sie bleiben bis zur Löschung der jeweiligen Umfrage oder Stimme gespeichert.</p>
                    </section>

                    <section id="datenschutz-6" class="mx-article">
                        <h2>Freiwillige Maddraxikon-Verknüpfung und Baxx</h2>
                        <p>Aktive Vereinsmitglieder können freiwillig ihr Maddraxikon-Konto verknüpfen. Dadurch ordnen wir zukünftige öffentliche Wiki-Beiträge dem Vereinskonto zu, prüfen sie nach den veröffentlichten Regeln und schreiben gegebenenfalls Baxx gut. Wenn das Mitglied Rezensionen auf der Vereinswebsite veröffentlicht, zeigen wir dort außerdem seine jeweils aktuelle persönliche Maddraxikon-Romanbewertung automatisch an. Rechtsgrundlage ist deine Einwilligung nach Art. 6 Abs. 1 lit. a DSGVO.</p>
                        <p class="mt-2">Während der Verknüpfung empfangen und prüfen wir die vom OAuth-Profilendpunkt gelieferten Identitätsdaten einschließlich OAuth-Subject-ID, Benutzername und Sperrstatus nur kurzzeitig. Über die öffentliche Action API lösen wir den bestätigten Benutzernamen zusätzlich zur lokalen numerischen Wiki-Nutzer-ID und zum dortigen Sperrstatus auf. Die Profilantwort als Ganzes und beide Sperrstatus werden nicht dauerhaft gespeichert.</p>
                        <p class="mt-2">Dauerhaft verarbeiten wir nur die für Zuordnung, Missbrauchsschutz und Buchungsnachweis erforderlichen Daten.</p>
                        <ul class="list-disc ml-6 mt-2 space-y-1">
                            <li>Vereins-Nutzer-ID, opake OAuth-Subject-ID, lokale numerische Wiki-Nutzer-ID und kanonischer Wiki-Benutzername,</li>
                            <li>Zeitpunkte der Verknüpfung, erneuten Bestätigung und Trennung,</li>
                            <li>minimale öffentliche Revisionsmetadaten wie Revisions-ID, Seite, Namensraum und Zeitpunkt,</li>
                            <li>Prüfstatus, angewandte Regel sowie Baxx-Buchung oder Gegenbuchung,</li>
                            <li>für rezensierte Romane die Maddraxikon-Seiten-ID, den persönlichen Bewertungswert von eins bis fünf, den Bewertungszeitpunkt und den Zeitpunkt des letzten Abgleichs.</li>
                        </ul>
                        <p class="mt-2">Romanbewertungen werden über eine technisch auf die benötigten Tabellen und ausschließlich lesende Zugriffe beschränkte Datenbankverbindung aus dem Maddraxikon abgerufen und lokal zwischengespeichert. Dabei lesen wir aus der VoteNY-Tabelle ausschließlich Datensatz-ID, Actor-ID, Romanseiten-ID, Bewertungswert und Bewertungszeitpunkt. Über die MediaWiki-Actor-Tabelle wird die Actor-ID ausschließlich der lokalen numerischen Wiki-Nutzer-ID zugeordnet. Der dort ebenfalls vorhandene Benutzername wird hierfür nicht gelesen. Für die exakte Romanzuordnung werden aus den Tabellen für Seiten und Weiterleitungen ausschließlich Seiten-ID, Namensraum, Seitentitel, Weiterleitungskennzeichen und Weiterleitungsziel gelesen. Die VoteNY-Datensatz-ID und Actor-ID dienen nur der deterministischen Auswahl beziehungsweise technischen Zuordnung und werden nicht lokal gespeichert. Der Abgleich erfolgt ungefähr alle 15 Minuten. Die Vereinswebsite kann über diese Verbindung keine Bewertung im Maddraxikon anlegen, ändern oder löschen. Eine Wiki-E-Mailadresse wird nicht angefordert oder ausgewertet. Wiki-Inhalte sowie OAuth-Zugriffs- oder Aktualisierungstoken werden weder für die Zuordnung benötigt noch dauerhaft gespeichert.</p>
                        <p class="mt-2">Die persönliche Bewertung ist ausschließlich für eingeloggte, zum Rezensionenbereich berechtigte Mitglieder direkt an der jeweiligen eigenen Rezension sichtbar. Der Wiki-Benutzername wird durch die Bewertungsanzeige nicht zusätzlich veröffentlicht. Gelöschte Bewertungen werden beim nächsten erfolgreichen Abgleich entfernt. Bei einer technischen Störung werden Snapshots nach spätestens 60 Minuten nicht mehr angezeigt.</p>
                        @if (\App\Services\Maddraxikon\MaddraxikonAccess::enabled())
                            <h3>Zugang zum Maddraxikon</h3>
                            <p>Der größte Teil des Maddraxikons ist nur mit einem freigeschalteten Wiki-Konto lesbar. Verknüpfte Mitglieder erhalten den Zugang über einen kostenlosen Startmonat, eine Monatskarte oder als Ehrenmitglied und über die AG Maddraxikon. Dafür tragen wir bei deinem Wiki-Konto eine Gruppe mit Ablaufdatum ein. Das Wiki erfährt dabei nicht, wodurch du den Zugang hast. Grundlage ist die Bereitstellung der von dir gewünschten Leistung (Art. 6 Abs. 1 lit. b DSGVO). Endet der Zugang oder trennst du die Verbindung, entfernen wir den Eintrag wieder.</p>
                            <p class="mt-2">Wer viel zum Wiki beiträgt, liest es kostenlos, auch ohne Mitgliedschaft im Verein. Um das festzustellen, zählen wir einmal täglich die öffentlichen Bearbeitungen aller angemeldeten Wiki-Konten in den letzten 90 Tagen. Gespeichert werden nur Konten mit mindestens zehn Bearbeitungen, jeweils mit Wiki-Nutzer-ID, Benutzername und Enddatum des freien Zugangs. Diese Einträge löschen wir 30 Tage nach dessen Ende. Grundlage ist unser berechtigtes Interesse, aktive Autorinnen und Autoren nicht auszusperren (Art. 6 Abs. 1 lit. f DSGVO).</p>
                        @endif
                        <p class="mt-2">Du kannst die Einwilligung jederzeit im Profil durch Trennen der Verbindung mit Wirkung für die Zukunft widerrufen. Neue Beiträge werden dann nicht mehr zugeordnet und persönliche Bewertungen werden an deinen Rezensionen sofort ausgeblendet. Notwendige historische Zuordnungs- und Buchungsdaten bleiben für den strikten 1:1-Schutz, die Missbrauchsprävention und die Nachvollziehbarkeit bereits gebuchter Baxx erhalten. Bereits gutgeschriebene Baxx bleiben grundsätzlich bestehen.</p>
                        <p class="mt-2">Protokolle administrativer Zuordnungskorrekturen werden im Regelfall zehn Jahre aufbewahrt und anschließend automatisiert gelöscht. Verknüpfungs-, Beitrags- und Buchungsdaten werden bei Löschung des lokalen Benutzerkontos entfernt, soweit keine vorrangige gesetzliche Pflicht entgegensteht.</p>
                        <p class="mt-2">Pseudonymisierte Prüfwerte der verknüpften Identitäten ohne Wiki-Benutzername bleiben zum dauerhaften Schutz vor einer missbräuchlichen Neuzuordnung erhalten. Der dafür verwendete geheime Schlüssel wird getrennt vom Anwendungsschlüssel verwaltet. Das berechtigte Interesse am Schutz vor Missbrauch und an nachvollziehbaren Buchungen ist Grundlage für diese Nachweise (Art. 6 Abs. 1 lit. f DSGVO).</p>
                        <p class="mt-2">Verknüpfungs- und Beitragsdetails sehen nur das betroffene Mitglied und berechtigte Administratoren. Anderen Mitgliedern kann ausschließlich der kanonische Benutzername einer aktiven Maddraxikon-Verknüpfung angezeigt werden. Dafür muss das Mitglied die separate Kontaktfreigabe für das Maddraxikon-Profil ausdrücklich aktivieren. Beim Trennen der Verknüpfung wird diese Profilfreigabe automatisch deaktiviert. Historische Verknüpfungs- und Buchungsdaten werden nicht als Profilkontakt verwendet.</p>
                    </section>

                    <section id="datenschutz-7" class="mx-article">
                        <h2>Feedback zur Vereinswebsite</h2>
                        <p>Aktive, eingeloggte Mitglieder können freiwillig Feedback zur Vereinswebsite einreichen. Dabei verarbeiten wir die gewählte Kategorie, den Feedbacktext, den Titel und die Adresse der betroffenen Seite sowie den Absendezeitpunkt. Das Feedback wird per E-Mail einzeln an aktive Mitglieder mit der Rolle Admin oder Vorstand übermittelt.</p>
                        <p class="mt-2">Du entscheidest vor dem Absenden, ob dein Feedback namentlich oder gegenüber den Empfängern anonym übermittelt wird. Bei namentlichem Feedback enthält die E-Mail deinen Anzeigenamen und deine Konto-E-Mail-Adresse, damit Rückfragen möglich sind. Bei anonymem Feedback werden diese Angaben weder in den Mailinhalt noch in die Antwortadresse übernommen. Zur Berechtigungs- und Missbrauchsprüfung muss die Anwendung während des Absendevorgangs dennoch erkennen, welches Mitglied angemeldet ist.</p>
                        <p class="mt-2">Die Website legt keine eigene dauerhafte Kopie des Feedbackinhalts und keine Zuordnung anonym versandter Inhalte zu einem Mitglied an. Die versendete Nachricht verbleibt entsprechend der vereinsinternen Aufbewahrung in den Postfächern der Empfänger. Technische Protokolle enthalten keinen Feedbacktext.</p>
                        <p class="mt-2">Damit der Feedback-Hinweis nur in ausgewählten Sitzungen erscheint, speichern wir am Mitgliedskonto ausschließlich einen fortlaufenden, inhaltslosen Session-Zähler. Innerhalb der aktuellen Sitzung wird zusätzlich gespeichert, ob der Hinweis vorgesehen ist und bereits verwendet wurde. Diese Sitzungsdaten enden mit der Laravel-Sitzung.</p>
                        <p class="mt-2">Die Verarbeitung dient der Verbesserung und sicheren Weiterentwicklung des freiwillig genutzten Vereinsangebots sowie der Bearbeitung deiner Rückmeldung im Vereinskontext. Du kannst das Formular jederzeit ohne Übermittlung schließen. Bei Feedback zum Maddraxiversum übermitteln wir den Hinweis mit Kartenposition und Zoomstufe ohne Absender. Wir stützen die Bearbeitung und die Begrenzung missbräuchlicher Einsendungen auf Art. 6 Abs. 1 lit. f DSGVO.</p>
                    </section>

                    <section id="datenschutz-4" class="mx-article">
                        <h2>Empfänger und Auslandsbezug</h2>
                        <p>Für den Betrieb und die Zustellung von E-Mails nutzen wir Hosting- und Maildienstleister. Je nach Aufgabe verarbeiten diese unter anderem Adressen, Nachrichteninhalte, Versanddaten und technische Protokolle. Innerhalb des Vereins erhalten die für den jeweiligen Vorgang zuständigen Personen Zugriff.</p>
                        <p>Bei den genannten externen Diensten können Daten auch außerhalb des Europäischen Wirtschaftsraums verarbeitet werden. Für das Vereinigte Königreich besteht ein <a href="https://commission.europa.eu/law/law-topic/data-protection/international-dimension-data-protection/adequacy-decisions_en" rel="noreferrer">Angemessenheitsbeschluss der EU-Kommission</a>. Für die USA erfasst der Beschluss nur Unternehmen, die für die jeweilige Verarbeitung nach dem EU-US Data Privacy Framework zertifiziert sind.</p>
                        <p>Für weitere Übermittlungen kommen etwa die Standardvertragsklauseln der EU-Kommission in Betracht. Welche Länder und Schutzmaßnahmen für den jeweiligen Dienst gelten, beschreiben die oben verlinkten Anbieterinformationen. Auskunft über die für Übermittlungen des Vereins geltenden Garantien und eine Kopie erhältst du beim <a href="#datenschutz-1">Vorstand</a>.</p>
                    </section>

                    <section id="datenschutz-5" class="mx-article">
                        <h2>Speicherdauer und Löschung</h2>
                        <p>Wir benötigen die Mitgliedsdaten für die Dauer der Mitgliedschaft. Bei offenen Anträgen ist die Entscheidung oder Rücknahme maßgeblich. Für Nachrichten und technische Berichte richten wir die Frist nach Abschluss der Bearbeitung, Störungsanalyse oder Missbrauchsprüfung. Ausstehende und fehlgeschlagene E-Mail-Aufträge können bis zur Zustellung oder Klärung in der Warteschlange verbleiben.</p>
                        <p>Danach löschen wir personenbezogene Angaben, soweit keine Ansprüche zu klären sind oder gesetzliche Pflichten bestehen. Für Buchungsbelege und andere aufbewahrungspflichtige Unterlagen gelten die jeweiligen handels- und steuerrechtlichen Fristen. Die besonderen Fristen für einzelne Funktionen findest du in den betreffenden Abschnitten.</p>
                    </section>

                    <section id="datenschutz-8" class="mx-article">
                        <h2>Deine Rechte gemäß DSGVO</h2>
                        <p>Du kannst Auskunft und eine Kopie deiner personenbezogenen Daten verlangen (Art. 15), falsche Angaben berichtigen lassen (Art. 16) und unter den gesetzlichen Voraussetzungen Löschung (Art. 17), Einschränkung (Art. 18) oder Datenübertragbarkeit (Art. 20) verlangen.</p>
                        <p>Eine Einwilligung kannst du jederzeit mit Wirkung für die Zukunft widerrufen. Die Rechtmäßigkeit der Verarbeitung bis zum Widerruf bleibt unberührt.</p>
                        <h3>Widerspruch nach Art. 21 DSGVO</h3>
                        <p><strong>Bei berechtigten Interessen kannst du aus Gründen deiner besonderen Situation jederzeit widersprechen.</strong> Wir beenden die betreffende Verarbeitung, außer wenn wir zwingende schutzwürdige Gründe nachweisen, die deine Interessen, Rechte und Freiheiten überwiegen, oder die Daten zur Geltendmachung, Ausübung oder Verteidigung von Rechtsansprüchen benötigen. Gegen Direktwerbung kannst du jederzeit ohne Begründung widersprechen.</p>
                        <p>Für alle Anliegen erreichst du uns über den <a href="#datenschutz-1">Kontakt zum Vorstand</a>.</p>
                    </section>

                    <section id="datenschutz-9" class="mx-article">
                        <h2>Beschwerderecht bei einer Aufsichtsbehörde</h2>
                        <p>Nach Art. 77 DSGVO kannst du dich bei einer Datenschutzaufsichtsbehörde beschweren, insbesondere am Ort deines gewöhnlichen Aufenthalts, deines Arbeitsplatzes oder des mutmaßlichen Verstoßes.</p>
                    </section>

                    <section id="datenschutz-10" class="mx-article">
                        <h2>Datensicherheit</h2>
                        <p>Wir schützen deine Daten unter anderem durch verschlüsselte Übertragung, Passwort-Hashes und Zugriffsrechte je nach Aufgabe im Verein.</p>
                    </section>
                </div>
            </div>

            <div class="mx-prose-end">
                <x-ui.panel title="Kontakt zum Verantwortlichen" description="Für Auskunft, Berichtigung, Widerruf oder Widerspruch erreichst du den Vorstand per E-Mail oder Post.">
                    <p>Offizieller MADDRAX Fanclub e. V.<br>{{ $contact['strasse'] }}<br>{{ $contact['ort'] }}</p>
                    <a href="mailto:{{ $contact['email'] }}" class="link link-primary">E-Mail an den Vorstand schreiben</a>
                </x-ui.panel>
                <x-ui.panel title="Kurzüberblick">
                    <ul class="space-y-2">
                        <li><a class="link link-primary" href="#mitgliedsantrag">Welche Angaben sind beim Antrag freiwillig?</a></li>
                        <li><a class="link link-primary" href="#mitgliederkarte">Wer kann meinen Wohnort sehen?</a></li>
                        <li><a class="link link-primary" href="#datenschutz-8">Wie kann ich widersprechen?</a></li>
                    </ul>
                </x-ui.panel>
            </div>
        </section>
    </div>
    <x-einschlag.more />
</x-app-layout>
