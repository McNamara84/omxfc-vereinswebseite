# Falsche Anzeigen und widersprüchliche Termine korrigieren – Umsetzungsplan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Projektstand 30.12.2026** · `main` bei `50dfd8ac5` · Status: am 30.12.2026 freigegeben

**Goal:** Die sechs offenen Bugs in einem Pull Request beheben: [#928](https://github.com/McNamara84/omxfc-vereinswebseite/issues/928), [#929](https://github.com/McNamara84/omxfc-vereinswebseite/issues/929), [#931](https://github.com/McNamara84/omxfc-vereinswebseite/issues/931), [#932](https://github.com/McNamara84/omxfc-vereinswebseite/issues/932), [#936](https://github.com/McNamara84/omxfc-vereinswebseite/issues/936), [#948](https://github.com/McNamara84/omxfc-vereinswebseite/issues/948). Gemeinsames Thema: Die Website zeigt etwas Falsches, Veraltetes oder Widersprüchliches an. Alle sechs haben Priorität P2, einen offenen P1-Bug gibt es nicht.

**Architecture:** Jede Angabe bekommt genau eine Quelle: Online-Treffen kommen aus der Tabelle `meetings`, die Version aus `public/changelog.json`, die Jahreszahlen aus dem aktuellen Datum. Die 404-Seite erhält über eine Fallback-Route Zugriff auf die Sitzung. Der Rest sind Textkorrekturen und eine kleine Datenmigration.

**Tech Stack:** Laravel 13, Livewire 4, maryUI, Pest, Playwright. Keine neue Abhängigkeit, keine Schemaänderung.

**Spec:** Die Abschnitte „Deine Entscheidungen“ bis „Nicht enthalten“ in dieser Datei und die sechs Issues.

## Deine Entscheidungen vom 30.12.2026

| Frage | Festgelegt |
| --- | --- |
| #948: Führende Quelle für Online-Treffen? | Die Treffen-Verwaltung der Website. Google liefert alle anderen Termine, doppelte Treffen werden ausgeblendet |
| #948: Welche Treffen stehen öffentlich in `/termine`? | Alle aktiven, nur mit Titel und Uhrzeit. Zoom-Links bleiben im Mitgliederbereich |
| #931: Altwerte löschen oder ausblenden? | Einmalig per Migration löschen |
| #929: Jahreszahlen auf der Startseite? | Beide automatisch: aktuelles Jahr und aktuelles Jahr plus 530 |
| Version auf der Testinstanz? | 2.0.0 vom 31.12.2026, als neuer Eintrag in `public/changelog.json` |
| #928: Texte aus der Verwaltung? | Du korrigierst sie mit der Checkliste am Ende dieser Datei |

## Geprüfte Ursachen

Am Code gelesen, den Google-Kalender am 30.12.2026 abgerufen. Die Fehler sind noch nicht in einer laufenden Instanz nachgestellt, das übernimmt der jeweils erste Schritt jeder Aufgabe.

| Issue | Ursache |
| --- | --- |
| #948 | `/termine` kennt nur Google. Dort endet die Serie CHATDRAX am 31.12.2026. Die AG Fanhörbücher steht nur mit Einzelterminen darin, der letzte war am 30.11.2026. Nur die AG Maddraxikon ist eine Serie ohne Enddatum (am 3. jedes Monats, 19 Uhr) |
| #936 | Ohne passende Route läuft die `web`-Gruppe nicht, also gibt es keine Sitzung. Die Vorlage selbst ist richtig |
| #932 | Der Changelog wurde vor dem Release v1.22.0 ergänzt, der Standardwert in `config/app.php` nicht. Auch der Release-Tag enthält noch 1.21.0. Zusätzlich hält die Changelog-Seite ihre Liste eine Stunde im Cache |
| #931 | Bis #896 zählte die Statistik jede Anfrage. Die Übernahme-Migration behielt jeden Abschnitt, zu dem eine Route existiert, also auch `/livewire-…` und `/mary`. Neue Aufrufe zählen nur noch bei HTML-Seiten |
| #929, #928 | Feste Texte, englische Pluralregel und ausgegebene Datenbankwerte |

### Meine Annahmen, die du ändern kannst

1. **Doppelte Treffen:** Ein Google-Termin wird nur ausgeblendet, wenn er am selben Tag liegt und sein Titel zum Treffen passt („CHATDRAX“ zu „CHATDRAX 2.0 …“). Weicht der Tag ab, bleiben beide sichtbar. So verschwindet kein Sondertermin unbemerkt.
2. **Ausfälle:** Die Verwaltung kann einzelne Termine nicht absagen. Ein Ausfall wäre wie bisher auf `/treffen` weiter zu sehen, jetzt auch auf `/termine`.
3. **Jahreszahlen:** Die Bildunterschrift der Startseite sowie die Schriftzüge „Waashton / 2557“ auf Login und Kommandozentrale ziehen mit. Sonst widersprächen sie ab 2028 der Überschrift. Die Zeitleiste bleibt bei 2557, weil dort Inhalte dahinterstehen. Vor Neujahr zeigt die Startseite 2026 und 2556.
4. **Version:** Quelle ist der neueste Eintrag in `public/changelog.json`. `APP_VERSION` und die Ermittlung über Git entfallen.
5. **Aufruf per GET auf reine POST-Adressen:** Die Fallback-Route macht daraus 404 statt 405. Unbekannte Adressen liefern bei jeder Methode 404. Der Test zu den Admin-Exporten wird angepasst, abgewiesen wird weiterhin.
6. **Gleiche Fehler daneben** werden mitbehoben: „Erstveroeffentlicht“ in Kompendium-Suche und -Verwaltung, das zweite Status-Badge der Umfragen, „Reward-Status“.
7. **Attributionszeilen:** Dein letzter Plan schloss sie in Commits und Pull Request aus. In diesem Projekt sind sie Standard. Sag Bescheid, wenn sie auch hier fehlen sollen.

### Nicht enthalten

- Titel und Beschreibungen der Statistik-Belohnungen in `config/rewards.php` und in der Datenbank („Bewertungen der Die Abenteurer-Heftromane“). #929 nennt nur `/statistiken`.
- API-Meldungen mit „Kompendium-Rewards“.
- Verlängern der Serien im Google-Kalender. Wer den externen Link öffnet, sieht dort weiter nur Googles Stand.

## Global Constraints

- Branch `chore/project-thread-dzj9h8` von `origin/main`.
- PHP 8.6. Tests laufen im Testcontainer nach `tests/README.md`.
- Oberflächentexte deutsch, Code englisch. Zeitzone `Europe/Berlin`.
- Zoom-Links und `rhythm_note` erscheinen nie auf `/termine`.
- Die Tabelle `meetings` ist in Tests nie leer: Ihre Migration legt vier Treffen an.

## Review Focus

1. Google ist nicht erreichbar oder der Cache leer: Die Online-Treffen stehen trotzdem in `/termine`, der Hinweis zu Google bleibt → Test in Aufgabe 1.
2. Ein Treffen läuft gerade oder endet nach Mitternacht: Es bleibt bis zum Ende sichtbar → Test in Aufgabe 1.
3. Zeitumstellung: Ein Treffen um 19 Uhr bleibt im Sommer bei 19 Uhr → Test in Aufgabe 1.
4. Admin ohne Zwei-Faktor-Schutz ruft eine unbekannte Adresse auf: Weiterleitung zur Einrichtung, keine Fehlerseite → Test in Aufgabe 2.
5. `changelog.json` fehlt oder ist defekt: Die Website startet und zeigt 0.0.0 → Test in Aufgabe 3.

## Dateien

| Datei | Zweck |
| --- | --- |
| `app/Services/MeetingScheduleService.php` | Alle Termine eines Zeitraums, Text „Monatlich am 3.“ |
| `app/Services/PublicCalendar.php`, `resources/views/pages/termine.blade.php` | Treffen und Google-Termine zusammenführen |
| `resources/views/livewire/meeting-admin.blade.php` | Hinweis auf die öffentliche Anzeige |
| `routes/web.php` | Fallback-Route |
| `app/Support/ReleaseNotes.php` (neu) | Liest Changelog und aktuelle Version |
| `config/app.php`, `app/Providers/AppServiceProvider.php`, `app/Livewire/Changelog.php`, `.env.example` | Nutzen diese Quelle |
| `database/migrations/2026_12_31_180000_remove_technical_visit_sections.php` (neu) | Löscht die Altwerte |
| `app/Support/StoryYear.php` (neu) | Aktuelles Jahr plus 530 |
| `app/Enums/PollStatus.php` | Deutsche Bezeichnungen |
| Vorlagen aus #928 und #929 | Texte |
| `README.md` | Führende Quelle für Termine |

---

### Task 1: Online-Treffen in `/termine` (#948)

**Files:**
- Modify: `app/Services/MeetingScheduleService.php`, `app/Services/PublicCalendar.php`, `resources/views/pages/termine.blade.php`, `resources/views/livewire/meeting-admin.blade.php:5`, `README.md` („Vereinskalender und Nutzungsstatistik“)
- Test: `tests/Integration/MeetingScheduleServiceTest.php`, `tests/Feature/TerminePageTest.php`

**Interfaces (Produces):**
- `MeetingScheduleService::occurrencesBetween(Meeting $meeting, CarbonImmutable $from, CarbonImmutable $until): array` – `list<CarbonImmutable>`, beide Grenzen eingeschlossen, leer bei `NoteOnly`
- `PublicCalendar::__construct(private readonly MeetingScheduleService $schedule)`
- `PublicCalendar::agenda()` behält die Schlüssel `calendarLink`, `months`, `updated`, `stale`

- [ ] **Schritt 1: Tests für `occurrencesBetween` schreiben.**
  - `everyNWeeks(2, '2026-01-13')`, 20:00, vom 30.12.2026 bis 31.01.2027 → 12.01.2027 20:00 und 26.01.2027 20:00.
  - `monthlyDayOfMonth(3)`, 19:00, vom 01.03. bis 30.04.2027 → 03.03. 19:00 (+01:00) und 03.04. 19:00 (+02:00).
  - `noteOnly()` → `[]`.
- [ ] **Schritt 2: Tests für `/termine` schreiben.** Testzeit 30.12.2026, 12:00. Zuerst `Meeting::query()->delete()`, dann eigene Treffen anlegen.
  - Leerer Cache und „AG Fanhörbücher“ alle 4 Wochen ab 29.12.2026, 19:00–20:00: Seite zeigt „AG Fanhörbücher“, „26.01.2027“ und weiter „Die Terminliste ist derzeit nicht verfügbar“.
  - Google mit „CHATDRAX“ am 12.01.2027 um 19:30 und „CHATDRAX Sondertreffen“ am 15.01.2027, dazu Treffen „CHATDRAX 2.0 - Der MADDRAX-Online-Stammtisch“ alle 2 Wochen ab 13.01.2026 um 20:00: Am 12.01. steht genau ein Eintrag mit 20:00, das Sondertreffen bleibt.
  - Treffen 23:00–00:30 am 30.12.2026, Testzeit 31.12.2026, 00:15: Der Termin ist sichtbar. Um 00:31 nicht mehr.
  - Inaktive Treffen, `zoom_url` und `rhythm_note` erscheinen nicht.
  - Der erste Folgetermin auf `/termine` entspricht für jedes Treffen `nextOccurrence()`, also der Angabe auf `/treffen`.
- [ ] **Schritt 3: Fehlschlag prüfen.** `vendor/bin/pest tests/Integration/MeetingScheduleServiceTest.php tests/Feature/TerminePageTest.php` → FAIL, Methode fehlt, Treffen fehlen auf der Seite.
- [ ] **Schritt 4: `occurrencesBetween` umsetzen.** `nextOccurrence()` wiederholt aufrufen, nach jedem Treffer eine Minute weiter. Keine zweite Terminberechnung.
- [ ] **Schritt 5: `agenda()` umsetzen.**
  - Treffen bei jedem Aufruf berechnen, nicht cachen. Zeitraum: gestern 0 Uhr bis heute plus sechs Monate (`addMonthsNoOverflow(6)`). „Gestern“ hält Treffen sichtbar, die über Mitternacht laufen.
  - Eintrag wie bei Google: `title`, `location` leer, `start`, `end`, `allDay` false. Ende ist `time_to`, ohne Angabe der Beginn. Liegt es vor dem Beginn, einen Tag addieren.
  - Google-Termin weglassen, wenn er nicht ganztägig ist, am selben Berliner Tag wie ein Treffen beginnt und die Titel zusammenpassen: beide klein geschrieben, gleich oder einer beginnt mit dem anderen plus Leerzeichen.
  - Danach wie bisher filtern, sortieren und nach Monat gruppieren.
- [ ] **Schritt 6: Vorlage anpassen.** Der Hinweis „nicht verfügbar“ ersetzt die Liste nicht mehr, sondern steht darüber. „Zuletzt aktualisiert“ wird zu „Google-Termine zuletzt aktualisiert am …“. „Keine öffentlichen Termine“ erscheint nur, wenn beide Quellen leer sind und Google geladen wurde. Unter dem Einleitungssatz ergänzen: „Die regelmäßigen Online-Treffen stehen vollständig nur in dieser Liste.“
- [ ] **Schritt 7: Verwaltungshinweis und README.** In „Treffen verwalten“: „Titel und Zeiten aktiver Treffen erscheinen auch öffentlich unter /termine, außer beim Rhythmus „Nur als Hinweistext“.“ Im README: Die Tabelle `meetings` führt für Online-Treffen, Google für alles andere, samt Regel für doppelte Termine.
- [ ] **Schritt 8: Bestehende Tests anpassen.** In `TerminePageTest.php` die vorbelegten Treffen per `beforeEach` löschen, damit Zählungen und „keine öffentlichen Termine“ weiter gelten.
- [ ] **Schritt 9: Tests grün.** Befehl aus Schritt 3 und `npx playwright test tests/e2e/termine.spec.js --project=chromium --trace off` → PASS.
- [ ] **Schritt 10: Commit** „Fix: Online-Treffen aus der Verwaltung in der Terminliste zeigen“.

---

### Task 2: 404-Seite für Angemeldete (#936)

**Files:**
- Modify: `routes/web.php` (letzter Eintrag), `tests/Feature/AdminSecurityTest.php:51`
- Create: `tests/Feature/NotFoundPageTest.php`

- [ ] **Schritt 1: Tests schreiben**, jeweils mit `/gibt-es-nicht/unterseite`.
  - Mitglied: 404, „Zur Kommandozentrale“ und `route('profile.show')` im Menü, kein „Zum Login“.
  - Gast: 404, „Zum Login“, kein „Zur Kommandozentrale“.
  - Admin ohne Zwei-Faktor-Schutz: Weiterleitung auf `route('admin.two-factor.setup')`.
  - `getJson()`: 404 mit JSON.
  - Nach dem Aufruf als Mitglied ist `visit_counters` leer.
- [ ] **Schritt 2: Fehlschlag prüfen.** `vendor/bin/pest tests/Feature/NotFoundPageTest.php` → FAIL, das Mitglied sieht „Zum Login“.
- [ ] **Schritt 3: Umsetzen.** Außerhalb aller Gruppen eine Fallback-Route mit `abort(404)` für GET, POST, PUT, PATCH und DELETE ohne CSRF-Prüfung. Ein reiner GET-Fallback machte bei der Umsetzung aus 404 per POST ein 405. Die Vorlagen bleiben unverändert.
- [ ] **Schritt 4: Test zu den Exporten anpassen.** `assertStatus(405)` wird `assertNotFound()`. Die übrigen Prüfungen dort bleiben.
- [ ] **Schritt 5: Tests grün.** `vendor/bin/pest tests/Feature/NotFoundPageTest.php tests/Feature/AdminSecurityTest.php` und `php artisan route:cache && php artisan route:clear` → PASS, kein Fehler.
- [ ] **Schritt 6: Commit** „Fix: 404-Seite erkennt angemeldete Mitglieder“.

---

### Task 3: Version aus dem Changelog (#932)

**Files:**
- Create: `app/Support/ReleaseNotes.php`
- Modify: `config/app.php:17-29`, `app/Providers/AppServiceProvider.php:173-198`, `app/Livewire/Changelog.php`, `.env.example:7`
- Test: `tests/Feature/FooterVersionTest.php`, `tests/Feature/ChangelogTest.php`

**Interfaces (Produces):**
- `ReleaseNotes::read(string $path): array` – Einträge nach `pub_date` absteigend, `[]` bei fehlender oder defekter Datei
- `ReleaseNotes::currentVersion(string $path): string` – `version` des ersten Eintrags, sonst `0.0.0`

- [ ] **Schritt 1: Tests schreiben.**
  - `ReleaseNotes::currentVersion()` mit einer temporären Datei: 1.23.0 vom 05.01.2027 steht hinter 1.22.0 vom 24.12.2026 → `1.23.0`. Fehlende Datei und ungültiges JSON → `0.0.0`.
  - `config('app.version')` entspricht `ReleaseNotes::currentVersion(public_path('changelog.json'))`.
  - Startseite und Seitenleiste eines Mitglieds zeigen `Version` plus diesen Wert. Der Test nennt keine feste Nummer, sonst bräuchte das nächste Release doch einen zweiten Handgriff.
- [ ] **Schritt 2: Fehlschlag prüfen.** `vendor/bin/pest tests/Feature/FooterVersionTest.php tests/Feature/ChangelogTest.php` → FAIL, Klasse fehlt.
- [ ] **Schritt 3: Umsetzen.**
  - Klasse ohne Laravel-Helfer, weil `config/app.php` sie vor dem Start der Anwendung aufruft. Pfad dort: `dirname(__DIR__).'/public/changelog.json'`.
  - Kommentar in `config/app.php` anpassen, `APP_VERSION` aus `.env.example` entfernen.
  - Im `AppServiceProvider` bleibt `View::share('appVersion', config('app.version'))`. Der Git-Aufruf und ungenutzte Importe entfallen.
  - `Changelog::releases()` nutzt `ReleaseNotes::read()`. Den Stundencache entfernen, sonst zeigen Footer und Changelog nach einem Release bis zu eine Stunde Verschiedenes.
- [ ] **Schritt 4: Tests grün.** Befehl aus Schritt 2 → PASS. Danach `php artisan config:cache && php artisan config:clear` ohne Fehler.
- [ ] **Schritt 5: Commit** „Fix: Angezeigte Version aus dem Changelog lesen“.

---

### Task 4: Technische Altwerte löschen (#931)

**Files:**
- Create: `database/migrations/2026_12_31_180000_remove_technical_visit_sections.php`
- Test: `tests/Feature/AdminPageTest.php`

- [ ] **Schritt 1: Test schreiben.** In `visit_counters` anlegen: Metrik `section` mit `/livewire`, `/livewire-1a2b3c4d`, `/mary`, `/rezensionen`, `/sonstige`, dazu `day` mit `2026-12-21`. Migration per `require database_path(…)` ausführen, zweimal `up()`. Übrig sind genau `/rezensionen`, `/sonstige` und der Tageswert, alle mit unveränderter Summe.
- [ ] **Schritt 2: Fehlschlag prüfen.** `vendor/bin/pest tests/Feature/AdminPageTest.php` → FAIL, Datei fehlt.
- [ ] **Schritt 3: Migration schreiben.** Nur Metrik `section`, Werte `/livewire`, `/mary` und `LIKE '/livewire-%'`. `down()` bleibt leer mit dem Hinweis, dass die Werte nicht wiederherstellbar sind.
- [ ] **Schritt 4: Tests grün.** Befehl aus Schritt 2 → PASS.
- [ ] **Schritt 5: Commit** „Fix: Altwerte technischer Routen aus der Statistik löschen“.

---

### Task 5: Jahreszahlen (#929)

**Files:**
- Create: `app/Support/StoryYear.php`
- Modify: `resources/views/pages/home.blade.php:7,16`, `resources/views/auth/login.blade.php:9`, `resources/views/dashboard.blade.php:12`
- Test: `tests/Feature/HomePageTest.php`, `tests/Feature/DashboardHomeRedirectTest.php:17,35,56`, `tests/e2e/homepage.spec.js`

**Interfaces (Produces):** `StoryYear::current(): int` – `now()->year + 530`

- [ ] **Schritt 1: Tests schreiben.** Mit `travelTo('2026-12-31 23:59:00')` zeigt die Startseite „Willkommen im Jahr 2556“ und 2026, mit `travelTo('2028-01-01 00:01:00')` 2558 und 2028. Geprüft werden Text, `aria-label`, beide `data-echo` und die Bildunterschrift. Login und Kommandozentrale zeigen 2028 „2558“.
- [ ] **Schritt 2: Fehlschlag prüfen.** `vendor/bin/pest tests/Feature/HomePageTest.php` → FAIL, es steht 2557 da.
- [ ] **Schritt 3: Umsetzen.** In den Vorlagen `StoryYear::current()` und `now()->year`. Bilddateinamen mit „2557“ bleiben.
- [ ] **Schritt 4: Vorhandene Tests vom Datum lösen.** `HomePageTest` reist auf den 01.11.2026 und erwartet dann 2556. `DashboardHomeRedirectTest` erwartet `StoryYear::current()`. Der E2E-Test berechnet beide Jahre aus dem aktuellen Datum in `Europe/Berlin`.
- [ ] **Schritt 5: Tests grün.** `vendor/bin/pest tests/Feature/HomePageTest.php tests/Feature/DashboardHomeRedirectTest.php` und `npx playwright test tests/e2e/homepage.spec.js --project=chromium --trace off` → PASS.
- [ ] **Schritt 6: Commit** „Fix: Jahreszahlen der Startseite mitlaufen lassen“.

---

### Task 6: Texte, Plurale und Rohwerte (#928, #929)

**Files:** siehe Tabelle. Tests in den vorhandenen Dateien zur jeweiligen Seite, sonst dort ergänzen.

| Stelle | Neu |
| --- | --- |
| `pages/chronik.blade.php:63` | „2. Vorsitzenden“ |
| `pages/ehrenmitglieder.blade.php:49` | Leserpreis „Goldene Taratze“ |
| `pages/downloads.blade.php:43` | `trans_choice`: „1 Datei“, „2 Dateien“, jeweils „in diesem Bereich“ |
| `livewire/belohnungen-index.blade.php:93` | `trans_choice`: „1 Belohnung“, „2 Belohnungen“ |
| `livewire/kompendium-suche.blade.php:71,225` | „Erstveröffentlichung“, „Erstveröffentlicht: …“ |
| `livewire/kompendium-admin-dashboard.blade.php:248,418` | „Erstveröffentlicht“, „Erstveröffentlicht am“. Feldnamen und `data-testid` bleiben |
| `pages/kompendium.blade.php:106,117,118,128` | „Freischaltungsstatus“ statt „Reward-Status“, „Die Kompendium-Belohnung kann aktuell verwendet werden.“, „Die Kompendium-Belohnung ist derzeit nicht aktiv.“, „… über die Kompendium-Belohnung im Bereich Belohnungen oder über die Mitgliedschaft in der AG Maddraxikon.“ |
| `admin/veranstaltungen/index.blade.php:28` | „Entwurf“, „Veröffentlicht“, „Archiviert“, dieselben Texte wie in `form.blade.php:58` |
| `livewire/umfragen/umfrage-verwaltung.blade.php:41,96` | `PollStatus::label()`: „Entwurf“, „Aktiv“, „Archiviert“ |
| `StatistikController.php:82,83,89,90` und `statistik/index.blade.php:778,797,854,873` | „Bewertungen der Heftromane „Die Abenteurer““, „Heftromane „Die Abenteurer“ je Autor:in“, ebenso für „Das Volk der Tiefe“. IDs bleiben |
| `timeline/review.blade.php:7` | „vom 25.12.2026, 16:56 Uhr“ |
| `MaddraxikonStreakSummary.php:70,71` | `d.m.Y, H:i` und `d.m.Y`, ergibt „12.12.2026, 13:30 Uhr“ und „11.12.2026“ |
| `MeetingScheduleService.php:20` | „Monatlich am 3.“ |
| `livewire/changelog.blade.php` | Badge-Text: `New`/`Added` → „Neu“, `Improved` → „Verbessert“, `Changed` → „Geändert“, `Fixed` → „Behoben“, Unbekanntes unverändert. Farben und JSON bleiben |

**Interfaces (Produces):** `PollStatus::label(): string`

- [ ] **Schritt 1: Tests schreiben oder anpassen.** Je Zeile eine Prüfung auf den neuen Text und das Fehlen des alten. Für Plurale je ein Fall mit 1 und 2 Einträgen. Bestehende Erwartungen ändern in `StatistikTest.php:615-641` und `MeetingScheduleServiceTest.php:38`.
- [ ] **Schritt 2: Fehlschlag prüfen.** Nur die geänderten Testdateien mit `vendor/bin/pest <Dateien>` → FAIL bei jedem neuen Text.
- [ ] **Schritt 3: Texte nach der Tabelle ändern.**
- [ ] **Schritt 4: Reste suchen.** `grep -rnE "Erstveroeffentlichung<|Kompendium-Reward|der Die |der Das |Vorsitznden|Goldenen Taratze|d\.m\.Y\." resources/views app` → kein sichtbarer Text mehr, Treffer nur in Kommentaren und den API-Meldungen aus „Nicht enthalten“.
- [ ] **Schritt 5: Tests grün.** Befehl aus Schritt 2 → PASS.
- [ ] **Schritt 6: Commit** „Fix: Umlaute, Plurale und Rohwerte in der Oberfläche korrigieren“.

---

### Task 7: Gesamtprüfung und Pull Request

- [ ] **Schritt 1: Testregister erneuern.** `npm run test:inventory`, nur Einträge der geänderten Testdateien übernehmen.
- [ ] **Schritt 2: Prüfungen.** `vendor/bin/pint --test`, `composer test:types`, `npm test`, `vendor/bin/pest --parallel` sowie `termine`, `homepage` und `ux-pages` in Chromium und Firefox. Erwartet: alles grün.
- [ ] **Schritt 3: Akzeptanzkriterien aller sechs Issues** einzeln abhaken.
- [ ] **Schritt 4: Pull Request nach deiner Freigabe.** Titel „Fix: Falsche Anzeigen und widersprüchliche Termine korrigieren“. Je eine Zeile `Closes #929`, `Closes #931`, `Closes #932`, `Closes #936` und `Closes #948`. Für #928 nur `Refs #928`, weil noch Texte in der Verwaltung offen sind.
- [ ] **Schritt 5: Nach dem Merge** auf der Testinstanz `/termine` mit `/treffen` vergleichen, eine falsche Adresse angemeldet aufrufen und „Seitenaufrufe nach Route“ prüfen. Steht dort noch eine technische Route, die #931 nicht nennt, vor dem Release melden.

---

## Checkliste für dich

**Texte in der Verwaltung (#928).** Danach kannst du das Issue schließen.

- [ ] AG Rollenspiel: „melde ich einfach!“ → „melde dich einfach!“
- [ ] AG Maddraxikon: „3. Tag jeden Monat“ → „am 3. jedes Monats“
- [ ] Herbsttreffen 2026: „Alle die Ihre Handynummer“ → „Alle, die ihre Handynummer“
- [ ] Fantreffen 2026, Satz löschen: „Die Anmeldedaten bleiben im System archiviert und sind intern weiter auswertbar.“
- [ ] Newsletter-Entwürfe: „Herbstreffen“ → „Herbsttreffen“

**Treffen verwalten (#948), vor dem Release.**

- [ ] CHATDRAX: Der Rhythmus muss „Alle X Wochen ab Startdatum“ sein, 2 Wochen ab 13.01.2026, 20 Uhr. Das entspricht der bisherigen Google-Serie, der nächste Termin ist dann der 12.01.2027. Steht dort noch „Nur als Hinweistext“ wie bei der Ersteinrichtung, kann die Website keine Termine berechnen.
- [ ] AG Maddraxikon: Uhrzeit prüfen. Google nennt 19 Uhr, die Ersteinrichtung der Website 20 Uhr. Prüfe auch den Rhythmus: Google nennt den 3. jedes Monats, die Ersteinrichtung den dritten Montag. Weichen die Tage ab, erscheinen beide Termine.
