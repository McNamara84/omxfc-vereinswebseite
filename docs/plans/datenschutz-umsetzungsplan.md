# Umsetzungsplan für Vereinskalender und Datenschutz

Stand 26. Dezember 2026 · Umfang sind die beiden Datenschutz-Issues der Vereinswebsite. Die Umsetzung und Prüfung erfolgen lokal. Deployment und Änderungen an Produktivdaten sind ausgeschlossen.

## 1. Termine ohne Google-Aufruf im Browser

- [x] Die bestehende öffentliche Kalender-ID für den iCalendar-Abruf und den gekennzeichneten externen Link verwenden. Der öffentliche Feed war beim Vorabtest erreichbar und enthält Serien und geänderte Einzeltermine.
- [x] Den Feed serverseitig mit festem Ziel, Zeit- und Größenlimit einlesen. Nur die benötigten öffentlichen Angaben übernehmen. Wiederholungen, Ausnahmen, Absagen, Zeitzone Europe/Berlin und ganztägige Termine berücksichtigen.
- [x] Ergebnisse zwischenspeichern, bei Störungen den letzten brauchbaren Stand kennzeichnen und bei fehlenden Daten einen verständlichen Hinweis zeigen. Die Seite bleibt auch ohne JavaScript benutzbar.
- [x] Das `iframe` in [Termine](../../resources/views/pages/termine.blade.php) durch eine chronologische Liste ersetzen. Der Browser ruft Google erst bei bewusstem Öffnen des externen Links auf.

## 2. Statistik ohne Mitgliedsbezug

Die namentliche Auswahl dient nur der Verwaltungsstatistik. Für die Beurteilung von Nutzung und Geräteunterstützung reichen Aufrufzahlen. Die gesonderten Funktionen für Sitzungen, Fehlermeldungen, Vereinsaktivitäten und Baxx bleiben erhalten.

- [x] [Middleware](../../app/Http/Middleware/LogPageVisit.php) und Speicherung auf getrennte Summen für Seitenbereiche, Zeiträume und grobe Browser- und Geräteklassen umstellen. Keine Mitglieds-ID, IP-Adresse, vollständigen Pfade, Browserkennungen oder Einzelzeitpunkte in der Statistik ablegen.
- [x] Historische Summen aus `page_visits` und `member_client_snapshots` in einer Migration übernehmen und prüfen, erst danach die Einzelprotokolle entfernen. Bisherige Browserbestände und neue Aufrufzahlen sind unterschiedliche Messgrößen. Eine Rückmigration kann die Einzelprotokolle nicht wiederherstellen.
- [x] In der [Verwaltungsstatistik](../../resources/views/admin/index.blade.php), Controller und Diagrammen die Mitgliedsauswahl samt Daten entfernen. Zeitverläufe zeigen Aufrufe. Die Berechtigungen bleiben bestehen.

## 3. Datenschutzerklärung und Hinweise bei der Eingabe

- [x] Die [Datenschutzerklärung](../../resources/views/pages/datenschutz.blade.php) nach Verarbeitungsvorgängen gliedern. Jeweils Zweck, Daten, Empfänger, Rechtsgrundlage und Speicherdauer oder Löschkriterien erläutern. Den Kontakt aus derselben Konfiguration wie im Impressum beziehen.
- [x] Hosting bei [netcup GmbH](https://www.netcup.com/de/kontakt/impressum), Emmy-Noether-Straße 10, 76131 Karlsruhe, Deutschland, Standort Karlsruhe und Löschung der Server-Logfiles nach 14 Tagen gemäß Vereinsangabe aufnehmen. Anwendungsprotokolle, E-Mail, Cookies und Browserspeicher getrennt beschreiben.
- [x] Antrag, Mitgliedskonto, Beiträge, AG-Kontakt, Veranstaltungen, Newsletter, PayPal, Zoom, Kalender, Mitgliederkarte einschließlich Nominatim und Kartenkacheln, Statistik und Umfragen einschließlich IP-Hash und möglicher Konto-ID erklären. Bestehende Informationen zu Maddraxikon, Baxx, Feedback und Betroffenenrechten beibehalten und ergänzen.
- [x] Hinweise mit direkten Sprungzielen innerhalb des Antrags und des AG-Formulars ergänzen. Auch Veranstaltung und Abstimmung am Eingabeort erläutern. Beim Lesen sollen Eingaben erhalten bleiben. Die Satzungsbestätigung bleibt separat.
- [x] Die Suchstatistik des Kompendiums ebenfalls auf Tageszähler umstellen. Suchbegriffe, Eingabebestandteile, Konten, Rollen und Einzelzeitpunkte dürfen weder in den Zählern noch im Verwaltungsbereich erscheinen. Vor Übernahme alter Suchvorgänge nach Quelle und Ergebnis die möglichen Kategorien begrenzen.
- [x] Die Summen für Suchanfragen, Nulltreffer, fehlerhafte Ausdrücke, technische Fehler, hybride und langsame Suchen prüfen. Danach die alten Suchprotokolle entfernen. Suchfeld, Datenschutzerklärung, Verwaltungsansicht sowie Tests für Livewire und die API entsprechend anpassen.

## 4. Abnahme und Betrieb

- [x] Automatisierte Tests für Kalenderdaten und Fehlerfälle, ausbleibende Browseranfragen an Google, Kontakt und Sprungziele, Zugriffsrechte, Datenübernahme und Zähler ohne Personenbezug durchführen. Oberfläche mit schmalem und breitem Browserfenster prüfen.
- [x] Änderungen, Testergebnisse und Grenzen dokumentieren. Eine spätere produktive Umstellung benötigt ein Wartungsfenster ohne parallele Schreibzugriffe auf die alten Tabellen. Rückfall und Aufbewahrung von Sicherungen vorab klären.

Vor Veröffentlichung sollte der Vorstand die tatsächlichen Maildienstleister, Löschpraxis bei Postfächern, offenen Anträgen und archivierten Umfragen, Interessenabwägungen insbesondere zur Mitgliederkarte sowie die Vertrags- und Übermittlungsgrundlagen der externen Dienste prüfen. Der Entwurf ersetzt keine rechtliche Prüfung.

Zur Prüfung der Informationspflichten dienen die [DSGVO, insbesondere Art. 5, 6, 12, 13 und 21](https://eur-lex.europa.eu/eli/reg/2016/679/oj/deu), [§ 25 TDDDG](https://www.gesetze-im-internet.de/ttdsg/__25.html) und die [Hinweise des BayLDA für Vereine](https://www.lda.bayern.de/de/thema_vereine.html).

### Spätere Inbetriebnahme

1. Den fachlichen Abgleich durch den Vorstand abschließen. Für das Release die Abhängigkeiten aus `composer.lock` einschließlich `sabre/vobject` installieren und die Frontend-Dateien bauen. Webserver und Scheduler brauchen Zugriff auf denselben persistenten Cache.
2. Die Migrationen für [Seitenaufrufe](../../database/migrations/2026_12_26_120000_aggregate_visit_statistics.php) und [Kompendium](../../database/migrations/2026_12_26_120100_aggregate_kompendium_search_statistics.php) im Wartungsfenster ohne parallele Schreibzugriffe ausführen. Unbekannte Seitenbereiche werden unter `/sonstige` zusammengefasst. Seitenaufrufe ohne Zeitstempel zählen nur für den Seitenbereich. Die Suchstatistik zeigt undatierte Altbestände bei leerem Startdatum. Sie fasst Rollen zusammen und übernimmt keine Suchtexte, Filterwerte oder genauen Laufzeiten. Beide Migrationen prüfen die Summen vor dem Entfernen der jeweiligen Quelldaten. Bei Abweichungen die Ursache klären, bevor der Betrieb weiterläuft.
3. Die alten Tabellen werden nach erfolgreichem Abgleich entfernt. Bestehende Sicherungen bleiben unverändert. Sobald Zähler vorhanden sind, bricht ein Rollback ab, da die Summen keine Rückrechnung auf Einzelbesuche erlauben.
4. Mit `php artisan calendar:refresh` den Cache initial füllen und mit `php artisan app:verify-schedule` die Registrierung prüfen. Der [Scheduler](../../routes/console.php) aktualisiert die kommenden sechs Monate alle 15 Minuten. Der letzte gültige Stand trägt nach 30 Minuten einen Warnhinweis und verfällt nach 24 Stunden.
5. Als Gast die Netzwerkanfragen von `/termine` und die Sprungziele der Formulare prüfen. Mit berechtigtem Konto unter `/admin/statistiken` die Summen und den Wochentagsfilter kontrollieren. Unter `/kompendium/admin/suchstatistik` Zeitraum, Quellen und Ergebnisse filtern. Die Tageszähler erfassen auch hybride Suchen und Laufzeiten ab einer Sekunde.

### Lokale Abnahme

- 380 ausgewählte PHP-Tests mit SQLite und 2.100 Assertions bestanden. Sie decken unter anderem Serientermine und Ausnahmen, Zeitumstellung, beschädigte und übergroße Feeds, Cache-Ablauf, Formularhinweise, Rollen, Suchprotokolle und die getrennten Zähler ab.
- Alle 855 Vitest-Fälle, der Vite-Build, die Paketprüfungen von npm und Composer, die strikte Composer-Validierung, Pint für die geänderten PHP-Dateien, PHPStan im konfigurierten Projektumfang und die Scheduler-Prüfung bestanden.
- 28 unterschiedliche Playwright-Fälle bestanden jeweils in Chromium und Firefox, darunter der Netzwerktest für Google Kalender, der Erhalt einer angefangenen AG-Nachricht, beide Schritte des Mitgliedsantrags, die Hinweise vor Anmeldung und Abstimmung sowie die Diagramme ohne Mitgliedsauswahl. Die Prüfungen zum Kompendium decken die für Screenreader zugängliche Beschreibung des Suchfelds, das Linkziel und die Filter der Suchstatistik ab.
- Die Browserprüfung mit dem öffentlichen Feed ergab sieben Termine in deutscher Darstellung. Bei 320, 390 und 1440 Pixeln passten Terminliste, Datenschutzerklärung und Mitgliedsantrag ohne horizontales Scrollen ins Fenster. Bei den drei Seitenbesuchen gab es keine externen Browseranfragen. Der externe Link öffnet die öffentliche Ansicht des Vereinskalenders.
- 23 Tests für die Statistik und beide Migrationen bestanden mit einer eigens angelegten MariaDB. Der Fehlerfall mit abweichenden Summen beließ die Quelldaten in der Testdatenbank. Nach Korrektur des Testwerts lief die Übernahme ohne Doppelzählung durch.
- Die Prüfungen fanden in lokalen Testumgebungen statt. Es gab kein Deployment und keine Änderung von Produktivdaten.
