# Umsetzungsplan für das Redesign „Einschlag“

**Projektstand 25.12.2026** · `main` bei `8aa0c0c11` · [Figma-Prototyp und Einstiege](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=151-78953) · [Projektübersicht](../../README.md)

Ziel ist eine durchgängige Vereinswebsite, auf der Gäste die Vorteile der Mitgliedschaft verstehen und ihren Antrag abschließen können. Nach der Anmeldung finden Mitglieder ihre offenen Aufgaben, Neuigkeiten und freigeschalteten Bereiche auf Anhieb. Die Fachfunktionen der bestehenden Laravel-Anwendung bleiben erhalten.

**Erster sichtbarer Meilenstein** ist die Startseite mit beiden Logos, Waashton, Vorteilen, Vereinszahlen und funktionierendem Weg zum Antrag. Danach folgen der vollständige öffentliche Bereich, der Zugang, die Kommandozentrale und die internen Funktionen.

[PR #886](https://github.com/McNamara84/omxfc-vereinswebseite/pull/886), [PR #889](https://github.com/McNamara84/omxfc-vereinswebseite/pull/889), [PR #890](https://github.com/McNamara84/omxfc-vereinswebseite/pull/890) und [PR #891](https://github.com/McNamara84/omxfc-vereinswebseite/pull/891) sind in `main`. Die [Abnahme für Etappe 8](../UX-Screenshots/einschlag/README.md) unterscheidet den lokal geprüften Stand von der Testinstanz und der Produktionsfreigabe.

| Etappe im ersten PR | Ergebnis |
| --- | --- |
| 0 · Bestand und Tests | Referenzbilder, Rollen und Testfälle für den Weg von der Startseite bis zum Antrag |
| 1 · Gestaltung | Lokale Schriften und Bilder, feste Farbwerte, Kopf- und Fußzeile, Schaltflächen und Vereinszahlen |
| 2.1 · Öffentlicher Einstieg | Startseite, Verein, Baxx und Kontakt mit Links zum Antrag |
| 2.2 · Mitgliedsantrag | Vorteile, Antrag, Prüfansicht, Fehler, Antragseingang und E-Mail-Bestätigung |

**Festgelegt am 24.12.2026** — „Einschlag“ ist das einzige Design für öffentliche Seiten, Anmeldung und Mitgliederbereich. Farbschalter, die separate Einstellung zur Darstellung in Figma und die Auswertung der Systempräferenz entfallen. Frühere Browserwerte bleiben wirkungslos. Das gilt auch beim Seitenwechsel mit `wire:navigate`.

## So arbeiten wir mit dem Entwurf

- Die [öffentlichen Seiten](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=151-79285), [Gastzugänge](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=151-79471), [internen Bereiche](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=137-67964) und [Rollen](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=151-79770) bilden den Umfang. Die Abschnitte `01` bis `03` liefern die Ansichten, `S.01` bis `S.04` die Bausteine. Die mit `R` bezeichneten Langansichten und früheren Entwürfe dienen als Referenz.
- Pro Arbeitspaket die Desktop- und Mobilansicht, zugehörige Dialoge und Prototypverbindungen ansehen. Vor der Umsetzung Figma-Version, Route, Rolle, Datenquelle und zu prüfende Zustände im jeweiligen Pull Request festhalten. Die Zuordnung unten dient als Startpunkt.
- Ein Figma-Frame kann eine Seite, einen Sprung zu einem Abschnitt, einen geöffneten Dialog oder einen Formularzustand zeigen. Bestehende URLs, Lesezeichen und Berechtigungen bleiben gültig. Neue Funktionen, die nur als Simulation vorliegen, getrennt ausweisen und fachlich prüfen.
- Figma bestimmt Gestaltung und Bedienung. Laravel liefert Rollen, Preise, Daten, Freischaltungen und Validierung. Beispieldaten wie „Holger“, 125 Baxx und konkrete Termine gehören nur in Testdaten.

## Arbeitsannahmen und redaktionelle Prüfung

| Punkt | Vorschlag für die Umsetzung | Prüfen vor |
| --- | --- | --- |
| Öffentliche Ziele | `/verein`, `/baxx` und `/kontakt` als neue öffentliche GET-Seiten vorsehen. Auf der Startseite springen „Der Verein“ und „Fanprojekte“ direkt zum Abschnitt. Von anderen Seiten führt „Der Verein“ zur vollständigen Vereinsseite. | Öffentliche Navigation |
| Mitgliedsantrag | `/mitglied-werden#antrag` öffnet dasselbe Livewire-Formular wie der Einstieg über die Vorteile. Die Prüfansicht vor dem Absenden wird ein Zustand dieses Formulars. Den bestehenden POST-Endpunkt separat auf Kompatibilität prüfen. | Antragsablauf |
| Serienzeit und Inhalt | Startseite und Kommandozentrale zeigen Waashton 2557. MAPDRAX nennt den tatsächlichen Kartenstand, derzeit Ende 2556. Zeitabhängige Aussagen, Beiträge, Vorteilstexte und die Angabe „800+ Veröffentlichungen“ vor Freigabe abgleichen. | Redaktionelle Abnahme |

## 0 · Ausgangsstand sichern

Die ersten Vergleichsbilder stammen aus der lokalen Testumgebung mit synthetischen Konten auf `afc5f26d0`. Nach dem Fast-Forward auf `30ec801dd` nutzt der Antrag auch die aktualisierte gemeinsame Fehleranzeige. Die Freigabe der folgenden internen Ansichten erfolgt mit den jeweiligen Etappen.

| Konto und Einstieg | Erwartetes Verhalten im ersten PR | Prüfstelle |
| --- | --- | --- |
| Gast über `/` | Vorteile, zwölf Kennzahlen und öffentliche Projekte sind sichtbar. Das Formular legt erst nach der Prüfung eine Anwartschaft an. | [Startseite](../../resources/views/pages/home.blade.php), [Antrag](../../resources/views/livewire/mitglied-werden-form.blade.php) |
| Anwärter im öffentlichen Bereich | Kein Sprung ins Dashboard. Der signierte Link in der Bestätigungsmail bleibt sieben Tage gültig. | [NavigationContext](../../app/Support/Navigation/NavigationContext.php), [Bestätigung](../../tests/Feature/CustomEmailVerificationControllerTest.php) |
| Mitglied oder Ehrenmitglied | Öffentliche Ansicht unter `/?ansicht=oeffentlich` mit Rückweg ins Dashboard, sofern die Mitgliedsrolle und das Zugriffsrecht vorliegen. | [Navigation](../../config/navigation.php), [Rollenprüfung](../../tests/e2e/ux-roles.spec.js) |
| Mitglied mit oder ohne Freischaltung | Öffentliche Vorschauen bleiben statisch. Mitgliederkarte, MAPDRAX, Kompendium und Statistiken behalten ihre Zugangsprüfungen. | [Webrouten](../../routes/web.php), [Kartenfreigaben](../../app/Services/MaddraxiversumAccess.php) |
| AG-Leitung, Spielleitung, Kassenwart, Vorstand, Admin | Individuelle Rechte bleiben an Team, Rolle und Freigabe gebunden. Die gemeinsame Kopfzeile ändert keine Berechtigung. | [Navigationsregeln](../../config/navigation.php), interne Tests je Fachbereich |

- [x] [Webrouten](../../routes/web.php), [Menüdefinitionen](../../config/navigation.php) und Ansichten abgleichen. Im lokalen Testprofil liefert `php artisan route:list --json` 320 registrierte Routen, darunter 187 mit GET. Darin sind technische Endpunkte enthalten. Die 34 internen Link- und Sprungziele der neuen öffentlichen Seiten wurden direkt geprüft. Die Sitemap übernimmt verlinkte Seiten über den vorhandenen [Crawler](../../app/Console/Commands/GenerateSitemap.php).
- [x] Einstieg und Zugriff nach Rolle, Team und Freischaltung trennen. Die Tabelle erfasst den Umfang des ersten PR. Die internen Menüs von Mitglied, Kassenwart, Vorstand und Admin wurden mit `UxPreviewSeeder` durchlaufen.
- [x] Mit synthetischen Konten Aufnahmen bei 1440 × 900 und 390 × 844 erstellen. Für Startseite, Antrag, Login, Dashboard und Mitgliederliste liegen Vergleichsbilder vor. MAPDRAX zeigt beim Testkonto den gesperrten Zugang. Bei der Umfrageverwaltung wurde die Breite der Hilfetexte zusätzlich geprüft.
- [x] Die freigeschaltete Karte mit dem vorhandenen [Testkonto für Kartenfunktionen](../../tests/e2e/create-feature-lifecycle-fixture.php) und den geöffneten Dialog „Belohnung bearbeiten“ in der [Modalvorschau](../../resources/views/testing/modal-preview.blade.php) vor und nach der Umstellung aufnehmen. Das interne Layout und die Kartensteuerung folgen in ihren eigenen Etappen.
- [x] Übertragene Ressourcen, JavaScript und DOM-Ladezeit der lokalen Ansichten messen.

### Messwerte für den ersten PR

Ein lokaler Chromium-Lauf mit Testdaten und vorab geladenen Galeriebildern liefert die folgenden Vergleichswerte. Die Zeiten geben den Abschluss von `DOMContentLoaded` an. Sie hängen von Testrechner und Auslastung ab. Der Transfer umfasst alle im Lauf erfassten Ressourcen einschließlich Schriften und Hintergrundbildern.

| Desktopansicht | DOM geladen | Transfer |
| --- | ---: | ---: |
| Startseite | 904 ms | 3.984 KiB |
| Mitglied werden | 342 ms | 2.963 KiB |
| Verein | 228 ms | 2.262 KiB |
| Baxx | 144 ms | 2.794 KiB |
| Kontakt | 209 ms | 1.567 KiB |
| Login | 160 ms | 1.239 KiB |
| Dashboard | 436 ms | 905 KiB |
| Mitgliederliste | 3.495 ms | 890 KiB |
| MAPDRAX ohne Freischaltung | 422 ms | 890 KiB |
| MAPDRAX mit Freischaltung | 6.599 ms | 3.245 KiB |
| Umfrageverwaltung | 390 ms | 890 KiB |
| Dialogvorschau | 526 ms | 601 KiB |

Auf der bisherigen Startseite wurden unter denselben Bedingungen 44.326 KiB übertragen. Die Verkleinerung der Chronikfotos und Cover für das Web macht den größten Unterschied. Der komprimierte Vite-Einstieg für JavaScript sinkt von 51.505 auf 50.974 Byte. Das komprimierte Stylesheet wächst durch das neue Design von 54.893 auf 59.904 Byte. Die Startseite lädt ein JavaScript-Paket über Vite, die freigeschaltete Karte drei. Die Übertragungswerte der Karte hängen auch von Ausschnitt, Cache und Zoomstufe ab.

**Direkt erreichbare Ziele für die Folgeetappen** — Neben den Menüzielen die alten Fantreffen-URLs und Bestätigungsseiten, `/fanfiction-teaser`, Hörbuchfolgen und den Umfragezugang berücksichtigen. Fortify und Jetstream liefern unter anderem `/register`, `/login`, `/forgot-password`, `/reset-password/{token}`, `/two-factor-challenge`, `/user/confirm-password`, `/email/verify`, `/team-invitations/{invitation}`, `/user/profile` und die Teamverwaltung. Die Bestätigung der E-Mail-Adresse unter `/email/bestaetigen/{id}/{hash}` gehört zum Mitgliedsantrag. Allgemeine Fehlerseiten für 403, 404 und 500 folgen in Etappe 3.

**Abnahme** — Für jeden Bereich sind Einstieg, verantwortliche Vorlage, Testrolle und Zielansicht bekannt. Abweichungen zwischen Anwendung und Figma sind als konkrete Aufgaben erfasst.

## 1 · Gestaltung und gemeinsame Bausteine

[Marken und Grundelemente](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=7-46) · [Navigation und Bilder](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=128-3724) · [Komponenten](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=108-3484) · [Mitgliederzeilen und mobile Karten](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=186-82563)

- [x] Laravel 13, Blade, Livewire 4, Alpine.js, Tailwind CSS 4, daisyUI, maryUI und Vite weiterverwenden. [app.css](../../resources/css/app.css) um semantische Farb-, Schrift-, Abstands- und Fokusregeln ergänzen. Während der Umstellung neue Stile auf migrierte Layouts begrenzen. Auch Dialoge außerhalb des Seitencontainers testen.
- [x] Die dunklen Grundfarben aus Figma zentral hinterlegen. Hintergrund `#111110`, Fläche `#1C1B18`, Text `#FAF5E9`, Begleittext `#C5C0B6`, Linie `#46433E` und Akzent `#FF752F`. Kontrast für Text, Rahmen, Fokus und Zustände prüfen.
- [x] Figtree für Lesetext weiterverwenden. Anton, Barlow Condensed und IBM Plex Mono in den benötigten Schnitten lokal einbinden. Bestehende Verwendung von Space Grotesk und darauf bezogene Tests beim Wechsel berücksichtigen.
- [x] `resources/images/omxfc-logo.png` mit dem Vereinswappen abgleichen. Aktuelles MADDRAX-Logo `LogoMX14.png`, freigegebenes Waashton-Motiv und Projektbilder aus den Originalquellen lokal bereitstellen. Auf Mobilgeräten müssen Matt in aktueller Uniform und Aruula mit Rückenkralle im Bild bleiben. Bildgrößen, Ausschnitte, Alternativtexte und feste Seitenverhältnisse prüfen.
- [x] Die [vorhandenen UI-Komponenten](../../resources/views/components/ui) für Formulare, Fehlerübersicht, Suche und Sprunglinks weiterverwenden. Vereinszahlen als gemeinsamen Baustein gestalten. Listen, Tabellen, Ladeanzeigen und Dialoge erben die feste Palette. „Challenges & Baxx“ erhält das Kreditkartensymbol. Die Detailgestaltung der einzelnen internen Ansichten folgt ab Etappe 4.
- [x] [Öffentliches Layout](../../resources/views/layouts/app.blade.php), [Gastlayout](../../resources/views/layouts/guest.blade.php) und [Mitgliederlayout](../../resources/views/layouts/member.blade.php) schrittweise umstellen. Die Palette bereits im ausgelieferten HTML setzen. Seitenwechsel, alte Browserwerte sowie helle und dunkle Systemvorgaben prüfen.

**Abnahme** — Je eine öffentliche und interne Beispielansicht belegt, dass Schriften, Farben, Tastaturfokus, Formularfehler und Dialoge auf beiden Zielgrößen funktionieren. Noch nicht umgestellte Seiten bleiben benutzbar.

### Umsetzung bis zum ersten PR

- Das [Stylesheet](../../resources/css/einschlag.css) und die [Blade-Bausteine](../../resources/views/components/einschlag) teilen die Navigation, Vorschauen, Vereinszahlen und Aktionsflächen. Die bisherigen internen Ansichten behalten ihre Struktur. Die Sortierauswahl der Mitgliederliste, der Hinweis auf die gesperrte Karte und die Dashboard-Beschriftung sind für die neue Palette kontrastreicher gesetzt. Ihre bisherigen `dark:`-Hilfsklassen greifen auf der festen Palette unabhängig vom System.
- Beide Logos, das Waashton-Motiv, Projektbilder, Vorschaubilder und Icons liegen [lokal](../../public/images/einschlag). Die Fotos stammen aus der Vereinschronik. Die Startseite und der Antrag verwenden für den Bildschirm optimierte WebP-Kopien.
- Im Vergleich zum Figma-Prototyp bleiben die bestehende Suche, aktuelle Veranstaltungen, öffentliche Umfragen und die letzten Rezensionen erreichbar. Die Prüfansicht hält den Passwort-Hash nur für den laufenden Antrag in der Sitzung. Nach „Angaben ändern“ ist das Passwort erneut einzugeben. Die Bestätigung erfolgt über den signierten Link der E-Mail.

## 2 · Startseite und Mitgliedergewinnung

### 2.1 · Startseite, Verein und Baxx

[Startseite Desktop](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=41-1114) · [Startseite mobil](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=41-2052) · [Der Verein](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=85-2623) · [Baxx](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=41-1762)

- [x] Kopfzeile, Mobilmenü und Fußzeile mit beiden Logos, Anmeldung, Mitgliedschaft, öffentlicher Navigation und einem Rückweg für angemeldete Mitglieder umsetzen. Neue Ziele in `PageController`, Navigation, Seitentiteln, Brotkrumen und gegebenenfalls Sitemap ergänzen.
- [x] [Startseite](../../resources/views/pages/home.blade.php) mit Waashton, „Ab 12 € pro Jahr“, Vorteilen, Fanprojekten, „Die Fans hinter den Romanen“, Vereinszahlen und klarem Weg zum Antrag aufbauen. Metadaten, strukturierte Daten und die öffentliche Ansicht `/?ansicht=oeffentlich` erhalten.
- [x] Direkte Vorteile wie zweiwöchentliche Online-Treffen, Autorenkontakt, Fantreffen, Rezensionen, EARDRAX und Cover-Bewertungen von den mit Baxx freischaltbaren Angeboten unterscheiden. Kompendium mit Volltextsuche, Bildersuche, Statistiken und MAPDRAX als Vorschauen zeigen. Geschützte Inhalte bleiben hinter der jeweiligen Freischaltung.
- [x] Für Startseite und Vereinsseite dieselben zwölf Kennzahlen aus [HomeStatisticsService](../../app/Services/HomeStatisticsService.php) und [content.php](../../config/content.php) verwenden. Die überregionalen Fantreffen sind derzeit ein redaktioneller Wert. Zahlen deutsch formatieren und auch Nullwerte testen. Auf der Vereinsseite Lucy Guth und Michael Edelbrock als Gründungsmitglieder nennen.
- [x] `/kontakt` mit den abgestimmten Vorstandsangaben aus dem Impressum, Telefon-, E-Mail-, Social-Media- und AG-Links gestalten. Zuständigkeiten der bestehenden AG-Formulare beibehalten.

**Abnahme** — Gast und angemeldetes Mitglied finden von Startseite und Unterseiten zu Verein, Terminen und Antrag. Die zwölf Werte stimmen auf beiden Seiten überein. Alle sichtbaren Links haben ein erreichbares Ziel.

### 2.2 · Mitglied werden und Antrag abschließen

[Mitgliedschaft](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=41-1402) · [Online-Antrag](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=41-1911) · [Prüfung und Bestätigung](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=144-72275)

- [x] Vorteile, Baxx, häufige Fragen und Antrag als direkt erreichbare Abschnitte anlegen. Einstiege aus der Navigation und von der Baxx-Seite auf denselben Antragsablauf führen.
- [x] [MitgliedWerdenForm](../../app/Livewire/MitgliedWerdenForm.php) erweitern. Persönliche Angaben, Zugang, Jahresbeitrag von 12 bis 120 €, freiwillige Angaben und Satzungszustimmung erhalten. Bei abgelaufenem oder unvollständigem Bestätigungslink eine 403-Seite mit Kontakt zum Vorstand anzeigen. Bei Fehlern zur Zusammenfassung und von dort zum Feld führen.
- [x] Vor dem verbindlichen Absenden eine korrigierbare Zusammenfassung ohne Passwort anbieten. Bei Rückkehr und Validierungsfehlern zulässige Eingaben erhalten. Mehrfachklicks abfangen und das Konto erst beim finalen Absenden anlegen.
- [x] Antragseingang, Bestätigungslink, abgelaufenen Link und ausstehende Aufnahme prüfen. Den separaten [MitgliedschaftController](../../app/Http/Controllers/MitgliedschaftController.php) mit seinen bestehenden Aufrufern und Tests abgleichen. Keine zweite Registrierung aus der neuen Ansicht auslösen.

**Abnahme** — Ein gültiger Antrag erzeugt genau eine Anwartschaft und einen Mailauftrag. Die PHP-Tests prüfen die fehlende Zustimmung, doppelte E-Mail-Adressen, den zulässigen Jahresbeitrag, die abgelaufene Sitzung und ungültige Bestätigungslinks. Die Browser durchlaufen Eingabe, Prüfung, Korrektur und Absenden bei 390 und 1440 Pixeln.

### Stand für den ersten Pull Request

- **Branch** — `feature/redesign-einschlag` auf Basis von `main` bei `30ec801dd`. Keine Änderung des Datenbankschemas. Die zusätzlichen lokalen Schriftpakete stehen in `package-lock.json`.
- **Automatisiert geprüft** — Produktionsbuild mit Größenkontrolle, Pint für 20 geänderte PHP-Dateien, 482 gezielte PHP-Tests mit eigenem Vorlagenverzeichnis, die ergänzenden MAPDRAX-Prüfungen und alle 862 Vitest-Fälle. Im umfangreichen, parallel zum Browser ausgeführten PHP-Lauf mit 551 bestandenen Fällen erschienen zusätzlich Hinweise zu Nullwerten in der Fehlerausgabe. Der getrennte PHP-Lauf blieb ohne diese Hinweise. Die Testmengen überschneiden sich.
- **Browser** — 74 Prüfungen in Chromium, außerdem 27 Durchläufe zu Breiten, Navigation und Antrag über Chromium, Firefox und WebKit. Die Messung berücksichtigt den asynchronen Umbruch in WebKit. Geprüfte Breiten reichen von 320 bis 1920 Pixeln. Die Prüfungen nutzen synthetische Konten und Testmails. Die 30 lokalen Vergleichsaufnahmen gehören zum Review und werden nicht als öffentliche Website-Dateien ausgeliefert.
- **Manuelle Abnahme** — Vor Freigabe auf einem echten Smartphone, mit Bildschirmtastatur und bei 200 % Browserzoom prüfen. Die Angaben zu Jahresbeitrag, Veröffentlichungen und Mitgliedsvorteilen mit dem Vorstand abgleichen. Die anschließende Etappe beginnt mit den übrigen öffentlichen Seiten und den Zugängen.

## 3 · Übrige öffentliche Seiten und Zugang

**Umgesetzt.** Die Seiten verwenden den gemeinsamen [Seitenkopf](../../resources/views/components/einschlag/banner.blade.php) und das [Zugangslayout](../../resources/views/components/einschlag/access.blade.php). Die [Anmeldung](../../resources/views/auth/login.blade.php) hat eine eigene Ansicht mit Waashton.

| Paket | Umsetzung | Abnahme |
| --- | --- | --- |
| [Termine und Mobilmenü](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=60-1639) | Google-Kalender im gestalteten Rahmen belassen. Monatsansicht am Desktop, Agenda auf kleinen Geräten, beschriftetes iframe und externer Kalenderlink. | Tastaturbedienung und Ausweichlink funktionieren auch bei blockierter Einbettung. |
| [Chronik und Großansichten](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=61-1950) | Chronik, Bilder, Bildunterschriften und Galerie mit Vor, Zurück und Schließen umsetzen. | Fokus kehrt zur geöffneten Aufnahme zurück. Kein automatischer Bildwechsel. |
| [Kontakt und Rechtliches](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=72-10055) | Satzung, Impressum und Datenschutz aus den vorhandenen Inhalten setzen. Inhaltsverzeichnis, Sprungmarken und lange Texte für schmale Geräte prüfen. | Überschriften, Verweise und vollständige Texte bleiben erhalten. |
| [Vereinsseiten](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=99-7906) und [AG-Kontakt](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=99-11340) | Ehrenmitglieder, Arbeitsgruppen, Spenden, Changelog und dynamisches Formular je Team umsetzen. | Die Nachricht geht im Test an die richtige AG. Fehler, Versandbegrenzung und Erfolg sind nachvollziehbar. |
| [Veranstaltungen](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=144-72275) | Detail, Gast- und Mitgliederanmeldung, Optionen, Prüfung, Bestätigung und geschlossene Anmeldung gestalten. | Slugs und alte Fantreffen-Links bleiben gültig. Preis und Verfügbarkeit kommen vom Server. |
| [Gastangebote](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=144-74441) | Gastumfrage mit ihren Freigaben, Fanfiction-Vorschau und öffentliche EARDRAX-Folgen abbilden. | Ohne aktive Umfrage bleibt die Navigation stimmig. Volltexte und nicht gelistete Angebote behalten ihre Zugriffs- und Sichtbarkeitsregeln. |
| [Zugang und Fehler](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=144-77049) sowie [Anmeldung](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=130-3771) | Registrierung, Login, Passwortbestätigung und -reset, zweiter Faktor samt Ersatzcode, E-Mail-Bestätigung, Einladungen, ausstehende Freigabe und Fehlerseiten gestalten. | Gültige, abgelaufene und abgewiesene Zugriffe sowie die Rückkehr zum vorgesehenen Ziel funktionieren. |

### Hinweise zur Abnahme von Etappe 3

- Der Google-Kalender wechselt unter 768 Pixeln zur Agenda. Bei blockierter Einbettung bleibt der externe Link bedienbar. Die Darstellung im eingebetteten Kalender bestimmt Google.
- [Veranstaltungsanmeldung](../../resources/views/veranstaltungen/anmeldung.blade.php) und Bestätigung verwenden die Preise und Optionen der konkreten Veranstaltung. Die Vorschau zeigt die Eingaben, der Server prüft und berechnet die Bestellung beim Absenden erneut. Ohne veröffentlichte Veranstaltung führt `/veranstaltungen/aktuell` zum Kalenderhinweis.
- Neue Teameinladungen führen über eine signierte Vorschau zur bisherigen Jetstream-Bestätigung. Bereits versandte Einladungslinks bleiben gültig.
- [EARDRAX](../../resources/views/livewire/hoerbuch-index.blade.php) bleibt ein nicht gelistetes Angebot. Folgen, Produktionsstand und Besetzung stammen aus den vorhandenen Daten. Für den Player im [Figma-Entwurf](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=144-74441) fehlen öffentliche Audioquellen je Folge. Er bleibt zurückgestellt.

## 4 · Mitgliederbereich und Kommandozentrale

### 4.1 · Navigation zuerst

[Menü und Bereiche](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=131-3979) · [Navigation im Projekt](../../app/Support/Navigation)

- [x] Breite und eingeklappte Seitenleiste, mobile Navigation, Kopfleiste, Profilmenü, Baxx-Guthaben und „Alle Bereiche“ aus derselben gefilterten Menüstruktur erzeugen. Die fünf Bereiche Community, Lesen & Entdecken, Termine & Treffen, Projekte & Mitmachen und Verein erhalten.
- [x] `NavigationContext`, `NavigationBuilder`, `NavigationSearch` und `PageNavigation` weiterverwenden. „Kommandozentrale“ und „MAPDRAX“ als sichtbare Namen mit den bisherigen Suchbegriffen „Dashboard“ und „Maddraxiversum“ verbinden. Freigeschaltete Direktziele aus echten Berechtigungen ableiten.
- [x] Menüsuche über Strg/Cmd + K, Treffer ab zwei Zeichen, leere Trefferliste, Escape und Fokusrückgabe prüfen. Derselbe Zugriff gilt für Menü, Suche, `/mary/spotlight` und direkte Seitenaufrufe.
- [x] Auf jeder internen Seite Menü, aktiven Bereich, Rückweg und mobile Bedienung nach direktem Aufruf, Livewire-Navigation, Zurück und Teamwechsel prüfen. `/` führt berechtigte Mitglieder weiterhin zum Dashboard.

### 4.2 · Dashboard als erste vollständige Mitgliederseite

[Desktop](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=113-3635) · [Mobil](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=113-4133) · [DashboardController](../../app/Http/Controllers/DashboardController.php) · [Blade-Vorlage](../../resources/views/dashboard.blade.php)

- [x] „Wudan zum Gruße, {Vorname}!“ mit geeignetem Ersatz bei fehlendem Namen anzeigen. „Zu erledigen“, „Neues im Verein“, nächster Termin, Baxx, Umfrage und Vereinszahlen mit vorhandenen Diensten verbinden. Für fehlende Daten sinnvolle Leerzustände vorsehen.
- [x] Aufgaben, Aktivitätsfilter und Nachladen mit `DashboardActivityFeed` erhalten. Rollenabhängige Anträge und Prüfungen, Kontohinweise, Sonderaktionen, Maddraxikon-Serie und offene Rollenspielaktionen erreichbar halten. Vor dem Verschieben eines Moduls sein neues Ziel absichern.
- [x] „Schnellstart“ und „Dein Fortschritt“ entfernen. Kein Sparziel und keine Reihenfolge für Belohnungen voraussetzen. Nicht mehr benötigte Dashboard-Abfragen erst nach Prüfung weiterer Aufrufer entfernen.
- [x] [DashboardTest](../../tests/Feature/DashboardTest.php), [Dashboard im Browser](../../tests/e2e/dashboard.spec.js), [UX-Seitentests](../../tests/e2e/ux-pages.spec.js), [Rollentests](../../tests/e2e/ux-roles.spec.js) und [Ablauftests](../../tests/e2e/ux-workflows.spec.js) auf die neue Begrüßung, tatsächliche Aufgaben, Navigation, Schriften und mobile Lesbarkeit umstellen.

**Abnahme** — Nach dem Login sieht jede Rolle die vorgesehenen Aufgaben. Menü, Suche und Direktaufrufe stimmen überein. Das Dashboard funktioniert auch ohne offene Aufgaben, nächste Veranstaltung oder aktive Umfrage.

Der [Bereichsüberblick](../../resources/views/navigation/areas.blade.php) liegt unter `/bereiche`. Die Menüsuche findet auch die früheren Bezeichnungen. Beim Teamwechsel gelten die jeweiligen Zugriffsregeln der Zielseite. Die Veranstaltungsverwaltung folgt der Vereinsrolle, die Umfrageverwaltung der Rolle im aktiven Team. Der [Navigationstest](../../tests/Feature/UxNavigationTest.php) vergleicht Direktaufruf, Bereiche und Suche.

Der nächste Termin ist die erste laufende oder kommende veröffentlichte Veranstaltung. Ohne Termin führt die Kommandozentrale zum Kalender. Die [Browserprüfungen](../../tests/e2e/ux-pages.spec.js) decken die Menüziele der vier Rollen und schmale Ansichten ab. Die endgültige Freigabe auf einem echten Smartphone steht vor dem Release an.

## 5 · Interne Funktionen in fachlichen Paketen

Die internen Seiten teilen sich den [Rahmen mit Bereichsmotiv](../../resources/views/layouts/member.blade.php) und [responsive Stile](../../resources/css/mitgliederbereich.css). Die folgenden Abnahmepunkte umfassen auch die bestehenden fachlichen Abläufe.

| Figma-Bereich | Umsetzung und wichtigste Prüfung |
| --- | --- |
| [02d · Challenges und Baxx](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=131-7039) | Challenge übernehmen, zurückgeben, Nachweis einreichen, Prüfung, Kontobewegungen, Belohnung auswählen und Kauf bestätigen. Guthaben nach Kauf aktualisieren. Abbruch, Doppelklick, bereits erworbenes Ziel und fehlende Baxx testen. |
| [02j · Profil](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=136-44184) und [02k · Daten und Kontakte](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=144-78569) | Profilbild, Sichtbarkeit, Kontaktdaten, Beitrag, Serien- und Autorenprofil, Benachrichtigungen, Maddraxikon-Verknüpfung, Kontosicherheit, Sitzungen und Hilfetouren. Bestehende Tourziele und einmalige Baxx-Vergaben prüfen. |
| [02e · Community](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=132-10079) | Mitgliederliste, Profile, getrennt freischaltbare Mitgliederkarte, Romantauschbörse mit Einzel- und Stapelangeboten, Gesuchen und Tauschbestätigung sowie Auktionen mit Geboten. |
| [02f.1 · Lesen und Entdecken](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=133-13119) | Rezensionen und Kommentare inklusive Entwurf, Vorschau und Schutz ungespeicherter Änderungen, Fanfiction sowie Cover-Bewertungen mit Runden und Ergebnissen. |
| [02f.2 · Kompendium und Bildersuche](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=133-19825) | Volltextsuche, Filter, Fundstellen und Cover-Suche mit Bewertung. Gesperrt, lädt, keine Treffer, Abbruch, Fehler und Wiederholung prüfen. |
| [02g · Statistiken und Medien](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=133-26388) | Freischaltungen je Auswertung, Diagramme, Downloads und 3D-Modelle mit echten Zugriffskontrollen. Diagramme zugänglich erläutern und große Module erst bei Bedarf laden. MAPDRAX folgt in Etappe 6. |
| [02h · Vereinsleben](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=134-22107) | CHATDRAX, weitere Online-Treffen, Veranstaltungen, Fotos, Umfragen, Newsletter-Archiv, Protokolle und Kassenstand. Gemeinsame öffentliche Ziele mit Etappe 3 abstimmen. |
| [02i.1 · Arbeitsgruppen und EARDRAX](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=136-26896) | Eigene Gruppen, Teamwechsel, Folgen, Besetzung, Sprecherrollen und Aufnahmemeldung. Gastansicht und interne Bearbeitungsrechte getrennt prüfen. |
| [02i.2 · Rollenspiel](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=136-31424) | Charakter-Editor, Speicherplätze, Charakterbogen, Ausrüstung, Historie, Verbesserungen, Abenteuer, Proben und Übungskämpfe. Entwürfe, laufende Abfragen und Rückkehr vom Dashboard testen. |

**Abnahme der Mitgliederliste** — [MitgliederIndex](../../app/Livewire/MitgliederIndex.php) bleibt maßgeblich. Alle erlaubten Daten aus den Desktopzeilen müssen auch mobil erreichbar sein. „Nur online“, Sortierung nach Name, Rolle, Beitrag, Eintritt und letzter Aktivität samt Richtung und URL-Zustand prüfen. Verwaltungsdaten ausschließlich für berechtigte Rollen ausgeben. Die Mitgliederkarte bleibt unter `/mitglieder/karte` mit eigener Freischaltung erreichbar. In der Liste entfällt ein Karten-Tab.

### Stand der Mitgliederfunktionen

- **Challenges und Belohnungen** zeigen den tatsächlichen Kontostand. Die 20 neuesten Buchungen des Vereinskontos umfassen Gutschriften, Käufe und Erstattungen. Die Bestätigung zeigt den Preis und die Auswirkung auf das Guthaben. Es gibt keine angenommene Reihenfolge der Freischaltungen.
- **Mitgliederliste** lädt zuerst 15 Einträge. Die Schaltflächen am Ende laden weitere oder alle Treffer. Suche, Onlinefilter und Sortierung erfassen die gesamte Liste. Durchsuchbar sind nur die für die eigene Rolle sichtbaren Angaben. Die Karte behält ihre eigene Berechtigung. Der administrative Export bleibt unabhängig vom sichtbaren Ausschnitt.
- **Profil und Gruppen** lassen sich über Sprunglinks erreichen. „Meine Gruppen“ nutzt den bestehenden Teamwechsel. EARDRAX und die aktuelle Umfrage verwenden für angemeldete Mitglieder die interne Navigation. Gäste behalten die öffentliche Ansicht.
- **Lesen und Statistiken** nutzen die vorhandenen Daten. Das Regal unter Rezensionen zeigt bis zu drei verfügbare Cover passend zum Filter und zur Berechtigung. Freigeschaltete Diagramme bieten die Werte auch als aufklappbare Liste.
- **Startseite** wechselt alle vier Sekunden mit einer kurzen Bildstörung zwischen 2557 und 2027. Klick oder Leertaste auf der fokussierten Zahl hält den Wechsel bei 2557 an und startet ihn wieder. Bei reduzierter Bewegung bleibt die Anzeige auf 2557. Die zugängliche Überschrift und der Platzbedarf bleiben unverändert.

## 6 · MAPDRAX als eigenständige Abnahme

[Desktop](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=133-26397) · [Mobil](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=133-26647) · [Reiserouten und Ortspläne](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=255-87134) · [Kartenansichten](../../resources/views/maddraxiversum) · [Kartenlogik](../../resources/js/maddraxiversum.js)

- [x] `/maddraxiversum` nutzt die verfügbare Fläche unter der Kopfleiste. Keine zusätzliche Suche oder Einleitung. Höhe aus dem Layout ableiten, Leaflet nach Größenänderung der Seitenleiste neu vermessen. Menü, Steuerung, Zoom, Feedback und Quellen dürfen sich nicht verdecken.
- [x] Bestehende Leaflet-Karte mit den echten Kacheln, Zoomstufen, Koordinatenlinks und individuellen Nebelmasken weiterbetreiben. Die Figma-Ausschnitte dienen dem Vergleich. Öffentliche Vorschauen bleiben statisch.
- [x] Kartensteuerung am Desktop geöffnet, mobil zunächst eingeklappt. Beschriftungen, Ortsarten, Bunker, Hydritenorte, Techno-Gemeinschaften, Matt und Aruula, Transportmittel, Zyklen, [Romanliste und Etappen](../maddraxiversum-reiserouten.md) mit den vorhandenen Einstellungen verbinden.
- [x] Grundzugang, [Länder](../maddraxiversum-laender.md) und Reisezyklen getrennt über [MaddraxiversumAccess](../../app/Services/MaddraxiversumAccess.php) und die bestehenden Kaufaktionen behandeln. Eine gekaufte Route legt gesperrtes Land nicht frei. Besondere Kartenrechte nur für berechtigte Konten anzeigen.
- [x] Ortsblätter und Pläne von Millan, Züri, Coellen, Bryssels, Parii, Landán, den Dreizehn Inseln und Waashton einschließlich Detailansichten prüfen. Beim Schließen zum vorherigen Kartenausschnitt zurückkehren. Kartenfeedback mit tatsächlich markierter Position und Zoomstufe versenden.
- [x] Freischaltungen mit der Tabelle unter `/belohnungen` abgleichen. Quellenangaben, alle vorhandenen Orte und weitere Zoomstufen erhalten. Über [den JavaScript-Lebenszyklus](../../resources/js/features/index.js) Karte und Listener beim Seitenwechsel sauber abbauen und neu initialisieren.

**Abnahmepfad** — Mit Testguthaben Sveedi freischalten, über Kalskroona oder den Schriftzug zu den [Dreizehn Inseln](../maddraxiversum-inseln.md) wechseln, Königsfestung und Schnittansicht öffnen, zurück zur Karte. Danach einen Zyklus unabhängig erwerben. Mit zu wenig Guthaben, nach Neuladen und als anderes Mitglied gegenprüfen.

### Gemeinsame Prüfung der Etappen 5 und 6

- [Startseite](../../tests/e2e/homepage.spec.js), [Mitgliederliste](../../tests/e2e/mitglieder.spec.js) und [Kartenabläufe](../../tests/e2e/feature-lifecycle.spec.js) verwenden die echte Anwendung mit synthetischen Testkonten. Der Browser prüft unter anderem die Tastaturpause, die Kartenhöhe beim Umschalten der Navigation und die Rückkehr über den Browserverlauf.
- Bei 1440 × 900 und 390 × 844 sowie 320 Pixel Breite wurden die wichtigsten Einstiege mit echten Komponenten verglichen. MAPDRAX füllt bei einer 65 Pixel hohen Kopfleiste auf dem Desktop 835 und auf dem Telefon 779 Pixel Höhe. Unter 780 Pixel **Kartenbreite** startet die Steuerung eingeklappt. Eine fehlgeschlagene Routenabfrage macht den erneuten Versuch direkt erreichbar.
- Die Umsetzung benötigt keine Datenbankmigration. Das gemeinsame Stylesheet wächst durch die Bereichsstile und die Jahresanimation auf 67.075 Byte nach gzip-Komprimierung. Die zwölf Motive liegen lokal als WebP vor. Die Kartenstile werden mit dem Leaflet-Modul geladen.
- Im lokalen Chromium-Test sank die Ladezeit der Mitgliederliste mit 60 Testmitgliedern und Verwaltungsrechten von 23 auf 2,6 Sekunden bis zum Ereignis `DOMContentLoaded`. Das ist eine Einzelmessung im Testcontainer. Das Nachladen und die Suche über alle Ergebnisse sind zusätzlich durch [Livewire-Tests](../../tests/Feature/MitgliederIndexLivewireTest.php) abgesichert.
- Der Produktionsbuild, die Größenprüfung, Pint, Rector, PHPStan, der PHP-8.6-Check der kompilierten Ansichten und alle 865 Vitest-Tests einschließlich Abdeckungsvergleich bestanden. Für die acht oben genannten Ortspläne liefen die Browserprüfungen mit lokalen Kacheln.
- Vor der Freigabe bleiben die Bedienung auf einem echten Telefon mit geöffneter Tastatur und die gemeinsame Sichtprüfung der Ergebnisse in Figma und auf der Testinstanz offen.

## 7 · Verwaltung, Rollen und Teams

Die Verwaltung nutzt den [gemeinsamen Mitgliederrahmen](../../resources/views/layouts/member.blade.php) und die [Stile für die Verwaltungsseiten](../../resources/css/verwaltung.css). Bestehende Menüziele und Berechtigungsprüfungen bleiben erhalten.

| Paket | Umfang | Abnahme mit Testdaten |
| --- | --- | --- |
| [03a · Aufgaben und Rollen](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=136-51284) | Rollenübersicht, Mitgliedsanträge, Challenge-Nachweise und Rückfragen | Annehmen, ablehnen, nachbessern und einmalige Gutschrift prüfen. |
| [03b · Kasse und Mitglieder](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=136-59991) | Kassenbuch, Beiträge, Korrekturen, Mitgliederverwaltung, Statistik und Exporte | Antrag und Freigabe trennen. Rollenwechsel, vertrauliche Felder und CSV-Zugriff prüfen. |
| [03c · Redaktion und Vorstand](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=136-67001) | Veranstaltungen, Auktionen, Umfragen, Fanfiction, Hilfetouren, Newsletter und Archiv | Entwurf, Vorschau, Veröffentlichung und Abbruch ohne reale Zustellung testen. Bei Newsletterfehlern den konkreten Grund und den Hinweis zur erneuten Bildauswahl erhalten. |
| [03d · Projekte und Administration](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=136-83495) | Challenges, EARDRAX, Modelle, Hinweise, AGs, Belohnungen, Treffen, Maddraxikon, Kompendium und Datenbankwerkzeuge | Rollenrechte, Suche, Downloads und Bestätigungen prüfen. Wiederherstellung nur in einer isolierten Testumgebung erproben. |
| [03e · Spielleitung](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=136-91754) | Abenteuer, Figuren, Gegenstände, Inventare, Proben und Verbesserungen | Fachregeln, Versionierung, gleichzeitige Änderungen und Rückmeldung an Spielende erhalten. |
| [03f · Teams und Rollen](https://www.figma.com/design/2jPxrRryKJS0HTtILbJoHe/OMXFC-Vereinswebsite?node-id=144-82991) | Einladungen, Mitgliedschaften, Zuständigkeiten, Austritt und Löschung | Nach Änderung stehen nur noch die zulässigen Aktionen zur Verfügung. Abbruch bleibt ohne Wirkung. |

### Umsetzungsstand für Etappe 7

[PR #891](https://github.com/McNamara84/omxfc-vereinswebseite/pull/891) · [Desktop mit 1440 × 900 Pixeln](../UX-Screenshots/verwaltung-1440.png) · [Mobil mit 390 × 844 Pixeln](../UX-Screenshots/verwaltung-390.png)

- **03a** — Der Einstieg `/verwaltung` zeigt die Aufgaben des angemeldeten Kontos. Die Rollenwahl in Figma dient der Vorschau. Die Vereinsrolle bestimmt die Antragsprüfung, das aktive Team unter anderem die Kassenrechte. Offene Anträge lassen sich einzeln aufklappen, annehmen und ablehnen. Die Entscheidung erfordert eine Bestätigung.
- **03b** — Kontostand, die letzten drei Buchungen und offene Freigaben stehen vor den vollständigen Tabellen. Für Buchungen und Beiträge stehen auf schmalen Bildschirmen die Feldnamen an den Werten. Die Mitgliederliste behält ihre Filter, Sortierung, Rollenbearbeitung und Exporte. Die Statistik bietet zusätzlich eine Liste der Seitenaufrufe je Route.
- **03c** — Veranstaltungen verlinken Anmeldungen, VIP-Autoren, Programm und Merchandise. Redaktion, Auktionen, Umfragen und Hilfetouren nutzen den gemeinsamen Seitenrahmen. Die Newsletter-Vorschau zeigt Zielgruppen, Markdown-Quelltext und Bildnamen. Der Versand erfordert eine separate Bestätigung. Bei Fehlern bleiben die konkrete Meldung und der Hinweis zur erneuten Bildauswahl erhalten.
- **03d** — Projekte, Online-Treffen, Belohnungen, Kurznachrichten, Arbeitsgruppen, Maddraxikon und Kompendium sind über die Verwaltung erreichbar. Die Datenbankwerkzeuge bleiben an die vorhandene Konfiguration und die Adminrolle gebunden. Die Wiederherstellung zeigt vor der Bestätigung den ausgewählten Dateinamen.
- **03e und 03f** — Die aktive Leitung der AG Rollenspiel findet unter `/verwaltung/spielleitung` die Werkzeuge und die ältesten offenen Verbesserungsanträge. Die Teamverwaltung verlinkt Einladungen, Rollen und Löschung entsprechend den bestehenden Rechten.
- **Abgrenzung zum Prototyp** — Ein Nachweis ist der bisherige Abschluss einer Challenge. „Nachbesserung anfragen“ öffnet eine E-Mail an das zuständige Mitglied. Der Abschluss bleibt bis zur Gutschrift offen. Für eigene Nachweisdateien, einen internen Rückfragedialog oder einen weiteren Status wäre eine gesonderte fachliche Entscheidung nötig. Etappe 7 kommt ohne Datenbankmigration aus.

Die [Rollentests](../../tests/Feature/VerwaltungTest.php) prüfen unter anderem den Wechsel der aktiven AG, den Entzug der Spielleitung und den Zugriff auf Mitgliedsanträge. Der [Browsertest](../../tests/e2e/verwaltung.spec.js) verwendet die Testkonten aus dem vorhandenen Playwright-Setup. Mit `UX_CAPTURE_SCREENSHOTS=1` lassen sich die beiden Vergleichsbilder in Chromium neu erzeugen.

Lokal bestanden 1.472 PHP-Tests für die betroffenen Bereiche und alle 865 Vitest-Tests. Der Produktionsbuild einschließlich Größenkontrolle, Pint, Rector, PHPStan und die PHP-8.6-Prüfung der kompilierten Ansichten waren erfolgreich. Das gemeinsame CSS umfasst nach gzip-Komprimierung 68.237 Byte, 1.162 Byte mehr als nach Etappe 6.

Die gemeinsame Sichtprüfung auf der Testinstanz sowie die Bedienung auf einem echten Telefon mit geöffneter Tastatur bleiben Teil der Abnahme. Die PHP-Tests simulieren Newsletter-Zustellung und Datenbankimport. Die Abbruchtests im Browser lösen weder Versand noch Import aus.

## 8 · Abnahme und Veröffentlichung

[Änderungen für Etappe 8](https://github.com/McNamara84/omxfc-vereinswebseite/pulls?q=is%3Apr+head%3Afeature%2Feinschlag-abnahme) · [Vergleichsbilder, Messwerte und Freigabe](../UX-Screenshots/einschlag/README.md)

Die lokale Prüfung deckt den Antrag bis zur E-Mail-Bestätigung, die Anmeldung, Profil und Passwortwechsel, die rollenabhängige Navigation, Freischaltungen, MAPDRAX und Verwaltung ab. Die Testinstanz übernimmt diese Änderungen erst mit dem Merge auf `main`. Die Freigabe bleibt bis zur Geräteabnahme und Prüfung dieses Stands auf der Testinstanz offen.

### Checkliste je Pull Request

- [x] Figma-Vergleich für **1440 × 900** und **390 × 844** mit reproduzierbaren Testdaten beilegen. Zusätzlich 320 px, Tablet, Übergänge bei 1023/1024 und 1279/1280 px sowie 200 % Browserzoom prüfen. Seitenhöhe bleibt abhängig vom Inhalt.
- [x] Auf unbeabsichtigtes horizontales Scrollen, lange Namen, große Zahlen, leere Listen, Ladefehler und gesperrte Zustände prüfen.
- [ ] Auf dem Smartphone mit geöffneter Bildschirmtastatur prüfen. Die lokale Prüfung simuliert die verkürzte Höhe.
- [x] Tastatur, sichtbarer Fokus, Sprunglink, Überschriften, Formularbeschriftungen, Fehlerzuordnung, Dialogfokus, Kontraste und reduzierte Bewegung mit Playwright, axe-core und Sichtvergleich prüfen.
- [ ] Fehleransagen, Fokus und Bedienung in der manuellen Geräteabnahme bestätigen.
- [ ] Je geschützter Aktion einen erlaubten und einen verweigerten Zugriff testen. URL, Formular und Livewire-Aktion berücksichtigen. Nach Zurück, Neuladen und `wire:navigate` stimmen Zustand und Berechtigungen.
- [x] Passende PHP-, Vitest- und Browserfälle aktualisieren. Veraltete Prüfungen durch fachlich gleichwertige ersetzen. Build und Größenkontrolle der JavaScript-Pakete bestehen. Unterschiede zur Ausgangsmessung erklären.
- [x] Betroffenes Paket im Plan mit dem Pull Request und Abnahmeergebnis verknüpfen. Offene Abweichungen mit Figma-Referenz und erwartetem Verhalten dokumentieren.

### Gezielte Prüfungen für die Umsetzung

Die Beispiele setzen den eingerichteten [Entwicklungs- und Teststack](../../README.md) voraus. Für jedes Paket die betroffenen Tests auswählen. Die folgenden Befehle decken insbesondere Einstieg, Navigation und MAPDRAX ab.

~~~powershell
npm run build
npm run docker:dev:test:php -- --filter='UpdatePassword|NavigationMenu|HomePage|HomeStatistics|MitgliedWerden|MitgliedschaftController|CustomEmailVerification|UxNavigation|NavigationSearch|Dashboard|MitgliederIndex|BelohnungenIndex|TodoLivewire|RezensionLivewire|HoerbuchLivewire|Statistik|Maddraxiversum|Verwaltung|Kassenbuch|Newsletter|TeamPolicy|RpgProgressionHttp'
npm run test:vitest -- tests/Vitest/ux.test.js tests/Vitest/theme-bootstrap.test.js tests/Vitest/dashboard-accessibility.test.js tests/Vitest/mitglieder-accessibility.test.js tests/Vitest/statistik.test.js tests/Vitest/maddraxiversum
npm run test:e2e:docker -- tests/e2e/homepage.spec.js tests/e2e/mitglieder.spec.js tests/e2e/mitglied-werden.spec.js tests/e2e/mitglied-werden-form.spec.js tests/e2e/navigation-search.spec.js tests/e2e/dashboard.spec.js --project=chromium
npm run test:e2e:docker -- tests/e2e/verwaltung.spec.js tests/e2e/ux-pages.spec.js tests/e2e/ux-roles.spec.js tests/e2e/ux-workflows.spec.js tests/e2e/feature-lifecycle.spec.js --project=chromium
~~~

Bei Änderungen an Buchungen oder parallelen Freischaltungen die einschlägigen MariaDB-Tests auf einer isolierten Testdatenbank ergänzen. Die gezielten Prüfungen ergänzen die regulären CI-Läufe.

### Einführung und Rückweg

1. **Nach Etappe 2 den ersten PR einreichen.** Die folgenden Etappen in fachlich zusammenhängende Änderungen aufteilen. Jede Änderung muss mit noch unveränderten Seiten funktionieren. Unfertige Navigationseinträge erst mit der zugehörigen Seite anzeigen.
2. **Auf der Testinstanz abnehmen.** Der [Deployment-Workflow](../../.github/workflows/deploy.yml) veröffentlicht Änderungen an `main` auf der Testinstanz. Sie enthält echte Mitgliederdaten. Vergleichsbilder ausschließlich mit synthetischen Konten und Inhalten erzeugen. Mailversand und externe Synchronisation sind dort eingeschränkt.
3. **Vor Veröffentlichung prüfen.** Antrag bis Bestätigung, Login bis Dashboard, Freischaltung bis Nutzung, Kartenrückkehr und mindestens einen Verwaltungsablauf auf echtem Smartphone und Desktop durchspielen. Abweichungen bei Zugriff, Buchungen oder Datenverlust blockieren die Freigabe.
4. **Reguläres Release veröffentlichen.** Nach Abnahme den vorgesehenen Produktionsweg über ein veröffentlichtes GitHub-Release nutzen. Startseite, Anmeldung, Menü, Fehlerprotokolle und Asset-Ladevorgänge kontrollieren. Keine echten Käufe oder Buchungen für die Kontrolle auslösen.
5. **Rückweg sichern.** Vorherige Anwendungsversion und passende gebaute Assets gemeinsam bereithalten. Bei kritischen Fehlern über den vorhandenen Deployment-Rückweg auf den letzten funktionierenden Stand zurückgehen. Neue Anträge und Buchungen bewahren. Alte Stile und Übergangslösungen nach erfolgreicher Abnahme entfernen und die README aktualisieren.

**Fertig** ist das Redesign, wenn alle erreichbaren Website-Ansichten den neuen Rahmen verwenden, die Kernabläufe für die jeweiligen Rollen abgenommen sind, keine unbeabsichtigten Funktionsverluste bestehen und die öffentlichen wie internen Wege auf Desktop und Smartphone funktionieren.
