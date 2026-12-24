<x-app-layout title="Datenschutzerklärung – Offizieller MADDRAX Fanclub e. V." description="Wie der Verein personenbezogene Daten in der Vereinsverwaltung und in freiwilligen Online-Diensten verarbeitet und schützt.">
    <x-einschlag.banner title="Datenschutz" art="terminal">
        Unsere Datenschutzerklärung beschreibt, wie wir deine Daten im Verein und auf dieser Website verarbeiten.
    </x-einschlag.banner>

    <div class="mx-frame mx-story mx-datenschutz">

        <section class="mx-document">
            <nav aria-label="Inhalt" class="mx-toc">
                <h2 class="mx-rule flex items-center gap-2"><img alt="" src="{{ asset('images/einschlag/icons/file.svg') }}"> Inhalt</h2>
                <ol>
                    <li><a href="#datenschutz-1">Verantwortlicher</a></li>
                    <li><a href="#datenschutz-2">Zweck der Verarbeitung</a></li>
                    <li><a href="#datenschutz-3">Rechtsgrundlage der Verarbeitung</a></li>
                    <li><a href="#datenschutz-4">Empfänger der personenbezogenen Daten</a></li>
                    <li><a href="#datenschutz-5">Speicherdauer der personenbezogenen Daten</a></li>
                    <li><a href="#datenschutz-6">Freiwillige Maddraxikon-Verknüpfung und Baxx</a></li>
                    <li><a href="#datenschutz-7">Feedback zur Vereinswebsite</a></li>
                    <li><a href="#datenschutz-8">Deine Rechte gemäß DSGVO</a></li>
                    <li><a href="#datenschutz-9">Beschwerderecht bei einer Aufsichtsbehörde</a></li>
                    <li><a href="#datenschutz-10">Datensicherheit</a></li>
                </ol>
            </nav>
            <div class="mx-prose">
                <div class="space-y-4">
                    <section id="datenschutz-1" class="mx-article">
                        <h2>Verantwortlicher</h2>
                        <p>Offizieller MADDRAX Fanclub e. V.<br>
                            Guido-Seeber-Weg 12<br>
                            14480 Potsdam<br>
                            <a href="mailto:omxfc.vorstand@gmail.com" class="link link-primary">omxfc.vorstand@gmail.com</a>
                        </p>
                    </section>

                    <section id="datenschutz-2" class="mx-article">
                        <h2>Zweck der Verarbeitung</h2>
                        <p>Wir erheben, verarbeiten und speichern personenbezogene Daten, die du uns im Rahmen des Mitgliedschaftsantrags zur Verfügung stellst. Diese Daten verwenden wir ausschließlich zur Bearbeitung deines Antrags, zur Mitgliederverwaltung sowie zur Kommunikation mit dir im Rahmen der Mitgliedschaft.</p>
                        <p class="mt-2">Die erhobenen Daten sind:</p>
                        <ul class="list-disc ml-6 mt-2 space-y-1">
                            <li>Vorname</li>
                            <li>Nachname</li>
                            <li>Straße</li>
                            <li>Hausnummer</li>
                            <li>Postleitzahl</li>
                            <li>Stadt</li>
                            <li>Land</li>
                            <li>Mailadresse</li>
                        </ul>
                    </section>

                    <section id="datenschutz-3" class="mx-article">
                        <h2>Rechtsgrundlage der Verarbeitung</h2>
                        <p>Die Rechtsgrundlage für die Verarbeitung der Daten ergibt sich aus Art. 6 Abs. 1 lit. b DSGVO (Verarbeitung zur Erfüllung eines Vertrags oder vorvertraglicher Maßnahmen auf Anfrage der betroffenen Person). Die Mitgliedschaft im Verein gilt dabei als vertragliches Verhältnis.</p>
                    </section>

                    <section id="datenschutz-4" class="mx-article">
                        <h2>Empfänger der personenbezogenen Daten</h2>
                        <p>Die Daten werden in unserer internen Datenbank gespeichert. Zusätzlich erfolgt die Übermittlung der erhobenen Daten per E-Mail ausschließlich an die Mitglieder des Vorstands des Vereins zur Bearbeitung des Antrags.</p>
                        <p class="mt-2">Eine Weitergabe an Dritte erfolgt nicht, außer es besteht eine gesetzliche Verpflichtung oder die betroffene Person hat explizit eingewilligt.</p>
                    </section>

                    <section id="datenschutz-5" class="mx-article">
                        <h2>Speicherdauer der personenbezogenen Daten</h2>
                        <p>Wir speichern deine Daten nur so lange, wie es für die oben genannten Zwecke notwendig ist. Im Falle einer Ablehnung des Mitgliedschaftsantrags werden die Daten spätestens nach 2 Monaten gelöscht. Im Falle einer erfolgreichen Mitgliedschaft speichern wir deine Daten bis zur Beendigung deiner Mitgliedschaft und im Anschluss solange, wie gesetzliche Aufbewahrungspflichten bestehen (z.B. steuerrechtliche Vorgaben, in der Regel 10 Jahre).</p>
                    </section>

                    <section id="datenschutz-6" class="mx-article">
                        <h2>Freiwillige Maddraxikon-Verknüpfung und Baxx</h2>
                        <p>Aktive Vereinsmitglieder können freiwillig ihr Maddraxikon-Konto verknüpfen. Dadurch ordnen wir zukünftige öffentliche Wiki-Beiträge dem Vereinskonto zu, prüfen sie nach den veröffentlichten Regeln und schreiben gegebenenfalls Baxx gut. Wenn das Mitglied Rezensionen auf der Vereinswebsite veröffentlicht, zeigen wir dort außerdem seine jeweils aktuelle persönliche Maddraxikon-Romanbewertung automatisch an. Rechtsgrundlage ist deine Einwilligung nach Art. 6 Abs. 1 lit. a DSGVO.</p>
                        <p class="mt-2">Während der Verknüpfung empfangen und prüfen wir die vom OAuth-Profilendpunkt gelieferten Identitätsdaten einschließlich OAuth-Subject-ID, Benutzername und Sperrstatus nur kurzzeitig. Über die öffentliche Action API lösen wir den bestätigten Benutzernamen zusätzlich zur lokalen numerischen Wiki-Nutzer-ID und zum dortigen Sperrstatus auf. Die Profilantwort als Ganzes und beide Sperrstatus werden nicht dauerhaft gespeichert.</p>
                        <p class="mt-2">Dauerhaft verarbeiten wir nur die für Zuordnung, Missbrauchsschutz und Buchungsnachweis erforderlichen Daten:</p>
                        <ul class="list-disc ml-6 mt-2 space-y-1">
                            <li>Vereins-Nutzer-ID, opake OAuth-Subject-ID, lokale numerische Wiki-Nutzer-ID und kanonischer Wiki-Benutzername,</li>
                            <li>Zeitpunkte der Verknüpfung, erneuten Bestätigung und Trennung,</li>
                            <li>minimale öffentliche Revisionsmetadaten wie Revisions-ID, Seite, Namensraum und Zeitpunkt,</li>
                            <li>Prüfstatus, angewandte Regel sowie Baxx-Buchung oder Gegenbuchung,</li>
                            <li>für rezensierte Romane die Maddraxikon-Seiten-ID, den persönlichen Bewertungswert von eins bis fünf, den Bewertungszeitpunkt und den Zeitpunkt des letzten Abgleichs.</li>
                        </ul>
                        <p class="mt-2">Romanbewertungen werden über eine technisch auf die benötigten Tabellen und ausschließlich lesende Zugriffe beschränkte Datenbankverbindung aus dem Maddraxikon abgerufen und lokal zwischengespeichert. Dabei lesen wir aus der VoteNY-Tabelle ausschließlich Datensatz-ID, Actor-ID, Romanseiten-ID, Bewertungswert und Bewertungszeitpunkt. Über die MediaWiki-Actor-Tabelle wird die Actor-ID ausschließlich der lokalen numerischen Wiki-Nutzer-ID zugeordnet; der dort ebenfalls vorhandene Benutzername wird hierfür nicht gelesen. Für die exakte Romanzuordnung werden aus den Tabellen für Seiten und Weiterleitungen ausschließlich Seiten-ID, Namensraum, Seitentitel, Weiterleitungskennzeichen und Weiterleitungsziel gelesen. Die VoteNY-Datensatz-ID und Actor-ID dienen nur der deterministischen Auswahl beziehungsweise technischen Zuordnung und werden nicht lokal gespeichert. Der Abgleich erfolgt ungefähr alle 15 Minuten. Die Vereinswebsite kann über diese Verbindung keine Bewertung im Maddraxikon anlegen, ändern oder löschen. Eine Wiki-E-Mailadresse wird nicht angefordert oder ausgewertet. Wiki-Inhalte sowie OAuth-Zugriffs- oder Aktualisierungstoken werden weder für die Zuordnung benötigt noch dauerhaft gespeichert.</p>
                        <p class="mt-2">Die persönliche Bewertung ist ausschließlich für eingeloggte, zum Rezensionenbereich berechtigte Mitglieder direkt an der jeweiligen eigenen Rezension sichtbar. Der Wiki-Benutzername wird durch die Bewertungsanzeige nicht zusätzlich veröffentlicht. Gelöschte Bewertungen werden beim nächsten erfolgreichen Abgleich entfernt; bei einer technischen Störung werden Snapshots nach spätestens 60 Minuten nicht mehr angezeigt.</p>
                        <p class="mt-2">Du kannst die Einwilligung jederzeit im Profil durch Trennen der Verbindung mit Wirkung für die Zukunft widerrufen. Neue Beiträge werden dann nicht mehr zugeordnet und persönliche Bewertungen werden an deinen Rezensionen sofort ausgeblendet. Notwendige historische Zuordnungs- und Buchungsdaten bleiben für den strikten 1:1-Schutz, die Missbrauchsprävention und die Nachvollziehbarkeit bereits gebuchter Baxx erhalten; bereits gutgeschriebene Baxx bleiben grundsätzlich bestehen.</p>
                        <p class="mt-2">Protokolle administrativer Zuordnungskorrekturen werden grundsätzlich zehn Jahre aufbewahrt und anschließend automatisiert gelöscht. Verknüpfungs-, Beitrags- und Buchungsdaten werden bei Löschung des lokalen Benutzerkontos entfernt, soweit keine vorrangige gesetzliche Pflicht entgegensteht.</p>
                        <p class="mt-2">Nicht rückrechenbare, gehashte Identitätsmerkmale ohne Wiki-Benutzername bleiben zum dauerhaften Schutz vor einer missbräuchlichen Neuzuordnung erhalten. Der dafür verwendete geheime Schlüssel wird getrennt vom Anwendungsschlüssel verwaltet.</p>
                        <p class="mt-2">Verknüpfungs- und Beitragsdetails sehen nur das betroffene Mitglied und berechtigte Administratoren. Anderen Mitgliedern kann ausschließlich der kanonische Benutzername einer aktiven Maddraxikon-Verknüpfung angezeigt werden. Dafür muss das Mitglied die separate Kontaktfreigabe für das Maddraxikon-Profil ausdrücklich aktivieren. Beim Trennen der Verknüpfung wird diese Profilfreigabe automatisch deaktiviert; historische Verknüpfungs- und Buchungsdaten werden nicht als Profilkontakt verwendet.</p>
                    </section>

                    <section id="datenschutz-7" class="mx-article">
                        <h2>Feedback zur Vereinswebsite</h2>
                        <p>Aktive, eingeloggte Mitglieder können freiwillig Feedback zur Vereinswebsite einreichen. Dabei verarbeiten wir die gewählte Kategorie, den Feedbacktext, den Titel und die Adresse der betroffenen Seite sowie den Absendezeitpunkt. Das Feedback wird per E-Mail einzeln an aktive Mitglieder mit der Rolle Admin oder Vorstand übermittelt.</p>
                        <p class="mt-2">Du entscheidest vor dem Absenden, ob dein Feedback namentlich oder gegenüber den Empfängern anonym übermittelt wird. Bei namentlichem Feedback enthält die E-Mail deinen Anzeigenamen und deine Konto-E-Mail-Adresse, damit Rückfragen möglich sind. Bei anonymem Feedback werden diese Angaben weder in den Mailinhalt noch in die Antwortadresse übernommen. Zur Berechtigungs- und Missbrauchsprüfung muss die Anwendung während des Absendevorgangs dennoch erkennen, welches Mitglied angemeldet ist.</p>
                        <p class="mt-2">Die Website legt keine eigene dauerhafte Kopie des Feedbackinhalts und keine Zuordnung anonym versandter Inhalte zu einem Mitglied an. Die versendete Nachricht verbleibt entsprechend der vereinsinternen Aufbewahrung in den Postfächern der Empfänger. Technische Protokolle enthalten keinen Feedbacktext.</p>
                        <p class="mt-2">Damit der Feedback-Hinweis nur in ausgewählten Sitzungen erscheint, speichern wir am Mitgliedskonto ausschließlich einen fortlaufenden, inhaltslosen Session-Zähler. Innerhalb der aktuellen Sitzung wird zusätzlich gespeichert, ob der Hinweis vorgesehen ist und bereits verwendet wurde. Diese Sitzungsdaten enden mit der Laravel-Sitzung.</p>
                        <p class="mt-2">Die Verarbeitung dient der Verbesserung und sicheren Weiterentwicklung des freiwillig genutzten Vereinsangebots sowie der Bearbeitung deiner Rückmeldung im Vereinskontext. Du kannst das Formular jederzeit ohne Übermittlung schließen.</p>
                    </section>

                    <section id="datenschutz-8" class="mx-article">
                        <h2>Deine Rechte gemäß DSGVO</h2>
                        <p>Du hast das Recht:</p>
                        <ul class="list-disc ml-6 mt-2 space-y-1">
                            <li>Auskunft über deine gespeicherten Daten zu verlangen (Art. 15 DSGVO).</li>
                            <li>die Berichtigung fehlerhafter Daten zu verlangen (Art. 16 DSGVO).</li>
                            <li>die Löschung deiner Daten zu verlangen, sofern keine gesetzlichen oder vertraglichen Verpflichtungen dagegen sprechen (Art. 17 DSGVO).</li>
                            <li>die Einschränkung der Verarbeitung zu verlangen (Art. 18 DSGVO).</li>
                            <li>auf Datenübertragbarkeit, sofern du uns deine Daten bereitgestellt hast (Art. 20 DSGVO).</li>
                            <li>der Verarbeitung deiner Daten zu widersprechen, sofern diese auf Grundlage eines berechtigten Interesses erfolgt (Art. 21 DSGVO).</li>
                        </ul>
                        <p class="mt-2">Zur Wahrnehmung deiner Rechte kannst du dich jederzeit an den oben angegebenen Verantwortlichen wenden.</p>
                    </section>

                    <section id="datenschutz-9" class="mx-article">
                        <h2>Beschwerderecht bei einer Aufsichtsbehörde</h2>
                        <p>Du hast gemäß Art. 77 DSGVO das Recht, dich bei einer Datenschutz-Aufsichtsbehörde über die Verarbeitung deiner personenbezogenen Daten durch uns zu beschweren. In der Regel kannst du dich hierfür an die Aufsichtsbehörde deines üblichen Aufenthaltsortes oder unseres Vereinssitzes wenden.</p>
                    </section>

                    <section id="datenschutz-10" class="mx-article">
                        <h2>Datensicherheit</h2>
                        <p>Zum Schutz deiner personenbezogenen Daten setzen wir technische und organisatorische Maßnahmen ein, die dem aktuellen Stand der Technik entsprechen. Dazu gehört beispielsweise die Verwendung von Verschlüsselungstechniken (z. B. SSL-Verschlüsselung bei der Übertragung der Daten über die Webseite), regelmäßige Sicherheitsupdates sowie Zugriffskontrollen und Zugriffsberechtigungen.</p>
                    </section>
                </div>
            </div>

            <div class="mx-prose-end">
                <x-ui.panel title="Kontakt zum Verantwortlichen" description="Für Datenschutzanfragen, Auskunftsersuchen oder Berichtigungen ist der Vorstand die erste Anlaufstelle.">
                    <div class="space-y-4 text-sm leading-relaxed sm:text-base">
                        <div class="rounded-xl border border-base-content/10 bg-base-100/72 px-4 py-3">
                            <p class="font-semibold">Offizieller MADDRAX Fanclub e. V.</p>
                            <p class="mt-2">Guido-Seeber-Weg 12<br>14480 Potsdam</p>
                        </div>

                        <div class="rounded-xl border border-base-content/10 bg-base-100/72 px-4 py-3">
                            <p><a href="mailto:omxfc.vorstand@gmail.com" class="link link-primary">E-Mail schreiben</a></p>
                        </div>
                    </div>
                </x-ui.panel>

                <x-ui.panel title="Kurzüberblick" description="Die Verarbeitung umfasst Vereinsverwaltung und ausdrücklich freiwillig aktivierte Online-Dienste mit klar benannten Rechtsgrundlagen.">
                    <ul class="grid gap-3 text-sm leading-relaxed text-base-content/76 sm:text-base">
                        <li class="rounded-xl border border-base-content/10 bg-base-100/72 px-4 py-3">Rechtsgrundlage: Art. 6 Abs. 1 lit. b DSGVO.</li>
                        <li class="rounded-xl border border-base-content/10 bg-base-100/72 px-4 py-3">Weitergabe nur im notwendigen Vereinskontext oder bei gesetzlicher Pflicht.</li>
                        <li class="rounded-xl border border-base-content/10 bg-base-100/72 px-4 py-3">Betroffenenrechte und Beschwerdemöglichkeiten sind vollständig benannt.</li>
                    </ul>
                </x-ui.panel>
            </div>
        </section>
    </div>
    <x-einschlag.more />
</x-app-layout>
