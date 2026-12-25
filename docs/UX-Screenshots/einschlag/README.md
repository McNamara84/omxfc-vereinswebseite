# Abnahme des Redesigns „Einschlag“

25. Dezember 2026 · [Etappe 8](../../plans/redesign-umsetzungsplan.md#8--abnahme-und-veröffentlichung) · [Testinstanz und Releases](../../../README.md#testinstanz-und-releases)

**Die Produktionsfreigabe steht aus.** Der Vergleich bezieht sich auf den lokalen Stand von Etappe 8 auf Basis von `8aa0c0c11`. Die Bilder stammen aus einer isolierten Playwright-Datenbank. Sie enthalten keine Daten der Testinstanz. Auf dem Testserver ist der Stand nach dem Merge gesondert abzunehmen.

## Sichtvergleich

Die Links öffnen die Aufnahmen in Originalgröße. Die Spalten nennen die Größe des Browserfensters in CSS-Pixeln. Beim Passwortwechsel ist jeweils nur der betroffene Abschnitt abgebildet.

| Ansicht | 1440 × 900 | 390 × 844 | Vergleich mit dem Entwurf |
| --- | --- | --- | --- |
| Startseite | [Desktop](start-1440.jpg) | [Mobil](start-390.jpg) | [Desktop](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=41-1114) und [Mobil](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=41-2052) zeigen beide Logos und Waashton. Die Suche bleibt erreichbar. Bei reduzierter Bewegung steht das Jahr auf 2557. |
| Antrag | [Desktop](antrag-1440.jpg) | [Mobil](antrag-390.jpg) | [Online-Antrag](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=41-1911) als Abschnitt auf der Mitgliedschaftsseite. Nach dem Sprung ist der Fokus sichtbar. Ab 1100 px hat das Formular die breitere Spalte. Darunter folgen die Eingaben auf die Anleitung. |
| Anmeldung | [Desktop](login-1440.jpg) | [Mobil](login-390.jpg) | [Desktop](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=130-3780) und [Mobil](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=130-3826) mit leeren Feldern, sichtbarem Fokus und Schalter für die Passwortanzeige. Waashton und Jahr stehen auch im mobilen Bild. |
| Kommandozentrale | [Desktop](kommandozentrale-1440.jpg) | [Mobil](kommandozentrale-390.jpg) | [Desktop](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=113-3635) und [Mobil](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=113-4133) mit einem Mitglied ohne offene Aufgaben. Termine, Guthaben und Freischaltungen hängen vom Konto ab. Der frühere Designschalter entfällt überall. |
| Passwort ändern | [Desktop](passwort-1440.jpg) | [Mobil](passwort-390.jpg) | Im [Profil](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=136-44184) bleiben Auge und Eingabe in derselben Zeile. Der Hinweis steht unter dem Feld. Die Eingaben sind maskiert. |
| MAPDRAX | [Desktop](mapdrax-1440.jpg) | [Mobil](mapdrax-390.jpg) | [Desktop](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=133-26397) und [Mobil](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=133-26647) zeigen die Karte bis zum unteren Fensterrand. Ausschnitt, Ortsnamen und Steuerung richten sich nach den geladenen Kartenebenen und den Rechten des Mitglieds. |
| Verwaltung | [Desktop](../verwaltung-1440.png) | [Mobil](../verwaltung-390.png) | [Desktop](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=136-51293) und [Mobil](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=136-51557) aus Etappe 7. Die Anwendung zeigt erlaubte Aktionen für die aktuelle Rolle. Die Rollenwahl gehört zum Figma-Prototyp. |

### Aufnahmen wiederholen

Der [Entwicklungsstack](../../../README.md) benötigt die lokalen Testabhängigkeiten und Kartendaten. Die Auswahl beschränkt sich auf Chromium und die fünf Testfälle, die die Bilder erzeugen. Das Testkonto „Mara Mitglied“ und das gleichnamige Kartenkonto sind getrennt. Das Passwortkonto wird pro Durchlauf neu angelegt. Uhrzeiten und automatisch erzeugte Namen im Aktivitätsfeed können abweichen.

```powershell
$env:UX_CAPTURE_SCREENSHOTS = '1'
try {
    npm run test:e2e:docker -- tests/e2e/ux-roles.spec.js tests/e2e/ux-workflows.spec.js tests/e2e/feature-lifecycle.spec.js tests/e2e/verwaltung.spec.js --project=chromium --workers=1 --grep 'keyboard entry|profile keeps|MAPDRAX fills|management opens'
} finally {
    Remove-Item Env:UX_CAPTURE_SCREENSHOTS
}
```

## Was lokal geprüft wurde

- **Antrag und Zugang.** [Der Antragstest](../../../tests/e2e/mitglied-werden.spec.js) korrigiert die Adresse vor dem Absenden und verwendet den Link aus der gerenderten Antragsmail. Ohne Signatur erscheint HTTP 403 mit Kontaktweg. Der vollständige Link führt zur E-Mail-Bestätigung. Ein [PHP-Test](../../../tests/Feature/CustomEmailVerificationControllerTest.php) prüft den Ablauf nach sieben Tagen. Die lokale Mailumgebung versendet keine Nachrichten.
- **Passwort.** [Die Browserprüfung](../../../tests/e2e/ux-workflows.spec.js) vergleicht die Grenzen aller drei Eingaben und Schaltflächen bei 1440, 390 und 320 px. Sie prüft Einblenden, Verbergen, fehlerhafte Bestätigung, Korrektur und erneutes Anmelden in einer frischen Sitzung. [Der Livewire-Test](../../../tests/Feature/UpdatePasswordTest.php) prüft auch das falsche aktuelle Passwort und die Zuordnung der Fehlertexte.
- **Navigation und Zugriff.** [Rollentests](../../../tests/e2e/ux-roles.spec.js) prüfen Sprunglink, Tastatur, mobile Navigation und die Rückkehr aus einer verweigerten Verwaltung. Ein Mitglied sieht keinen Verwaltungslink und erhält beim direkten Aufruf HTTP 403. [Die Verwaltungstests](../../../tests/Feature/VerwaltungTest.php) prüfen Entscheidungen und den Wechsel der aktiven Gruppe. [Der Browsertest](../../../tests/e2e/verwaltung.spec.js) öffnet Bestätigungsdialoge und bricht ab.
- **MAPDRAX.** [Freischaltung und Rückkehr](../../../tests/e2e/feature-lifecycle.spec.js) wurden mit synthetischen Konten geprüft, einschließlich gesperrter Zugänge, Zurück, Neuladen, Livewire-Navigation und Wiederholung nach Ladefehlern. Kartenbeschriftungen und Reiserouten kommen asynchron. Die betroffenen Prüfungen warten auf die Antwort der angeforderten Ebene.
- **Bedienung.** [Die Layouttests](../../../tests/e2e/ux-pages.spec.js) prüfen unter anderem 320, 390, 720, 768, 1023/1024, 1099/1100 und 1279/1280 px. Ein langer Vorname und zehn Stellen beim Baxx-Guthaben dürfen die Klickflächen nicht überlappen. axe-core ergänzt die Tastaturprüfungen. Ein auf 420 px verkürzter Bildausschnitt simuliert den verfügbaren Platz bei geöffneter Tastatur. Die Prüfung mit einer echten Bildschirmtastatur steht aus.

### Ergebnis der lokalen Prüfungen

Der PHP-Filter des [Umsetzungsplans](../../plans/redesign-umsetzungsplan.md#gezielte-prüfungen-für-die-umsetzung) umfasste vor der Ergänzung um Passwort und Navigation 964 erfolgreiche Tests. Der gesonderte Lauf für Passwort und Navigation bestand mit 63 Tests. Alle 865 Vitest-Tests, der Produktionsbuild mit Größenprüfung, Pint, Rector, PHPStan und die Kompatibilitätsprüfung der kompilierten Ansichten bestanden.

Beim breiten Chromium-Durchlauf bestanden zunächst 85 von 88 Fällen. Die drei betroffenen Kartenfälle bestanden nach der Anpassung an die asynchron geladenen Daten im Nachlauf. Die abschließende Auswahl mit zehn Fällen je Browser bestand in Chromium, Firefox und WebKit. Der vollständige Passwortwechsel bestand außerdem zweimal je Browser. Maßgeblich sind die vom Server geleerten Felder und die Anmeldung mit dem neuen Passwort. Die kurz eingeblendete Erfolgsmeldung war beim automatisierten Abfragen zeitweise schon wieder verschwunden.

## Messung im lokalen Chromium

Das Browserfenster hatte zunächst 1440 × 900 CSS-Pixel. Bei 200 % Browserzoom meldete Chromium für alle unten genannten Aufrufe eine Breite von 720 CSS-Pixeln und eine Dokumentbreite von ebenfalls 720 Pixeln. Die drei Passworteingaben blieben innerhalb ihres Rahmens.

Die Messung verwendet den Vite-Produktionsbuild bei abgeschaltetem Browsercache. Die Startseite lädt auch die Galeriebilder. Die Spalten zeigen den Abschluss von `DOMContentLoaded` und die über die Performance-API gemessene Übertragungsmenge. Einzelmessungen hängen von Auslastung und Testdaten ab. Die [Ausgangswerte](../../plans/redesign-umsetzungsplan.md#messwerte-für-den-ersten-pr) stammen aus Etappe 0.

| Ansicht | DOM geladen | Transfer | Ausgangswert |
| --- | ---: | ---: | ---: |
| Startseite | 1.217 ms | 4.066 KiB | 3.984 KiB |
| Mitglied werden | 477 ms | 3.078 KiB | 2.963 KiB |
| Verein | 207 ms | 1.850 KiB | 2.262 KiB |
| Baxx | 177 ms | 2.863 KiB | 2.794 KiB |
| Kontakt | 178 ms | 1.628 KiB | 1.567 KiB |
| Login | 135 ms | 1.555 KiB | 1.239 KiB |
| Kommandozentrale | 518 ms | 2.210 KiB | 905 KiB |
| Profil | 885 ms | 1.691 KiB | – |
| Mitgliederliste | 2.722 ms | 2.150 KiB | 890 KiB |
| MAPDRAX gesperrt | 326 ms | 1.479 KiB | 890 KiB |
| MAPDRAX freigeschaltet | 6.582 ms | 4.384 KiB | 3.245 KiB |
| Verwaltung | 369 ms | 1.578 KiB | – |
| Umfrageverwaltung | 543 ms | 1.604 KiB | 890 KiB |

Das komprimierte JavaScript-Einstiegspaket hat 51.067 Byte (+93 gegenüber Etappe 0). Das gemeinsame CSS umfasst 68.381 Byte (+8.477 gegenüber Etappe 0, +144 gegenüber Etappe 7). Die zusätzlichen Regeln gestalten die internen Bereiche und korrigieren Formulare und Kopfzeile. Zum Transfer der internen Seiten kommen unter anderem die neuen Bildmotive, Schriften und die Daten der jeweiligen Ansicht hinzu. Die gesperrte Karte lädt ein Vite-JavaScript-Paket, die freigeschaltete Karte drei sowie die Kartenkacheln des Ausschnitts. Der erste Aufruf der freigeschalteten Karte dauerte weiterhin über sechs Sekunden. Bei der Abnahme auf dem Smartphone deshalb auch die Wartezeit und das Nachladen über Mobilfunk beurteilen.

## Testinstanz und Freigabe

Nach dem erfolgreichen [Testdeployment von `8aa0c0c11`](https://github.com/McNamara84/omxfc-vereinswebseite/actions/runs/51716298042) waren Startseite, Antrag, Login, Kommandozentrale, Menüsuche, Profil, Belohnungen, MAPDRAX, Verwaltung und Antragsübersicht erreichbar. Auf dem Desktop und in der mobilen Chromium-Emulation blieben die Kartensteuerung, der Rückweg aus der Antragsübersicht und der Wechsel zwischen öffentlicher und interner Ansicht benutzbar. MAPDRAX öffnete sich nach Zurück, Vorwärts und Neuladen jeweils einmal. Auf den geprüften Wegen traten keine JavaScript-Ausnahmen oder HTTP-Fehler bei lokalen Skripten, Bildern, Schriften und Stylesheets auf.

**Befund im Profil.** Alle drei Eingaben ragten auf dem Testserver 23 px unter den Feldrahmen. Mit dem gebauten Stylesheet dieser Änderung, ausschließlich im Browser eingebunden, blieben sie bei 320, 390, 768, 1023, 1024, 1279, 1280 und 1440 px vollständig im Rahmen. Bei 1440 px sind im Mitgliedsantrag nun 824 px für das Formular und 360 px für die Anleitung verfügbar.

Auf der Testinstanz wurden weder das Passwort geändert noch Anträge abgeschickt, Entscheidungen getroffen oder Baxx ausgegeben. Die folgenden Felder gelten für die abschließende Prüfung **nach** dem Merge von Etappe 8.

### Vor dem Release

- [ ] Den übernommenen Commit und alle erforderlichen erfolgreichen Prüfungen auf `main` bestätigen. Nach dem Testdeployment die drei Passwortfelder und den Sprung zum Antrag ohne lokale Stilvorschau nachprüfen.
- [ ] Dieselben Wege auf Desktop und echtem Smartphone mit Testkonten abschließen. Gerät, Browser, Datum, geprüften Commit und Ergebnis vermerken. Keine personenbezogenen Daten oder echten Buchungen in den Nachweis übernehmen.

| Ablauf | Erwartetes Ergebnis | Desktop | Smartphone |
| --- | --- | --- | --- |
| Antrag bis E-Mail-Bestätigung | Korrektur möglich, genau ein Antrag, ungültiger Link mit Hilfe, gültiger Link bestätigt die E-Mail. Die Testinstanz protokolliert die Mail lokal. | offen | offen |
| Anmeldung und Profil | Menü, Fokus und Tastatur benutzbar. Alle drei Passworteingaben bleiben innerhalb des Rahmens. Nur ein dafür vorgesehenes Testkonto ändern. | offen | offen |
| Belohnung und Karte | Freischaltung per Testguthaben, genau eine Buchung, Karte bleibt nach Zurück und Neuladen zugänglich. | offen | offen |
| Verwaltung | Zuständiges Konto kann einen Vorgang öffnen und abbrechen, ohne eine Entscheidung auszulösen. Normales Mitglied erhält keinen Zugriff. | offen | offen |

- [ ] Texte, Beitrag, Zeitangaben und Umfang des Kompendiums redaktionell bestätigen. Fehler bei Zugriffsrechten, Buchungen oder Datenerhalt blockieren die Freigabe.
- [ ] Rückweg am Server prüfen. Als zuletzt regulär veröffentlichten Stand nennt GitHub [v1.22.0](https://github.com/McNamara84/omxfc-vereinswebseite/releases/tag/v1.22.0) mit [erfolgreichem Deployment](https://github.com/McNamara84/omxfc-vereinswebseite/actions/runs/51558804583). Unmittelbar vor dem Release den tatsächlich laufenden Stand, die zugehörigen Images und das Codevolume mit passenden Assets sowie das private Backup unter `.deployment/backups/` bestätigen.

### Veröffentlichung und Rückweg

1. Nach Freigabe ein reguläres GitHub-Release für genau den abgenommenen Commit veröffentlichen. Der [Deployment-Workflow](../../../.github/workflows/deploy.yml) prüft den Commit vor der Umschaltung.
2. Nach dem Wechsel Healthcheck, Startseite, Login, Navigation, Asset-Antworten, Fehlerprotokolle und Warteschlangen prüfen. Für die Funktionskontrolle keine Käufe, Anträge oder Buchungen auslösen.
3. Bei einem Abbruch während der Umschaltung den automatischen Rückweg des Workflows prüfen. Bei später entdeckten kritischen Fehlern Schreibzugriffe und Warteschlangen anhalten, den aktuellen Datenstand sichern und die vorherige kompatible Anwendung samt Assets wieder einsetzen. Neuere Anträge und Buchungen erhalten. Keine ungeprüfte Wiederherstellung eines älteren Datenbestands.
4. Ergebnis protokollieren. Erst nach erfolgreicher Abnahme verbleibende Übergangsstile und nicht mehr benötigte Vorlagen entfernen.
