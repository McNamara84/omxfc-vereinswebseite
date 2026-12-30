# Unsichtbare und irreführende Anzeigen – Umsetzungsplan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Projektstand 30.12.2026** · `main` bei `3c5f3ca4d` · Status: wartet auf Freigabe

**Goal:** Fünf Bugs aus dem Nachtest vom 30.12.2026 in einem Pull Request beheben: [#977](https://github.com/McNamara84/omxfc-vereinswebseite/issues/977) und [#976](https://github.com/McNamara84/omxfc-vereinswebseite/issues/976) (P1) sowie [#971](https://github.com/McNamara84/omxfc-vereinswebseite/issues/971), [#970](https://github.com/McNamara84/omxfc-vereinswebseite/issues/970) und [#969](https://github.com/McNamara84/omxfc-vereinswebseite/issues/969) (P2).

**Architecture:** Ob eine Folge erschienen, überfällig oder unbesetzt ist, entscheidet künftig das Modell `AudiobookEpisode`. Die Übersicht gibt nur noch fertige Ja/Nein-Werte an den Filter im Browser. Das Ende der Zeitleiste kommt an jeder Stelle aus `throughYear`. MAPDRAX und Kommandozentrale brauchen CSS, etwas Markup und neue Abstände für die Freischalt-Schilder.

**Tech Stack:** Laravel 13, Livewire 4, maryUI, Alpine.js, Leaflet, Pest, Vitest, Playwright mit axe. Keine neue Abhängigkeit, keine Migration.

**Spec:** Die Abschnitte „Deine Entscheidungen“ bis „Nicht enthalten“ in dieser Datei und die fünf Issues.

## Deine Entscheidungen vom 30.12.2026

| Frage | Festgelegt |
| --- | --- |
| Welche Bugs? | Die fünf oben |
| #977: F29 und F30 | Beide sind erschienen. Du oder die AG stellt den Status von Hand um, siehe Checkliste am Ende |
| #977: Was zeigen die Kacheln? | „Unbesetzte Rollen“ und „Folgen mit offenen Rollen“ zeigen beide genau die Folgen mit mindestens einer offenen Rolle, unabhängig vom Status. Folgen mit 0/0 zählen nicht als unbesetzt |
| #977: Wer sieht „überfällig“? | Nur angemeldete Mitglieder, in Übersicht und Detailseite. Gäste nicht |
| #971: Schalter auf dem Handy | Schalter und Text nebeneinander, zwei Spalten. Auf sehr schmalen Geräten eine Spalte |
| #971: Schilder zum Freischalten | 132 statt 116 px breit, Name in bis zu zwei Zeilen |
| #969: Wie weit? | Alle sichtbaren Stellen. Alte Links auf 2557 zeigen weiter die Leermeldung |

## Geprüfte Ursachen

Am Code von `main` gelesen. Die Folgen stammen aus der öffentlichen Live-Übersicht vom 30.12.2026, Farben und Maße sind in Chromium mit dem gebauten CSS gemessen.

| Issue | Ursache |
| --- | --- |
| #977 | `isVisible()` vergleicht nur das Zieldatum mit heute. **Auf Live steht keine einzige Folge auf „Veröffentlichung“**, der Status wurde bisher nie gebraucht. Ohne die Umstellung von F29 und F30 gelten beide als überfällig |
| #977, Kacheln | „Folgen mit offenen Rollen“ nennt 16, der Klick filtert auf den Status „Rollenbesetzung“ und findet höchstens 14 (F46 und F49 fehlen). „Unbesetzt“ enthält zusätzlich 4 Folgen ohne angelegte Rollen (SE21, F42, F44, F48). Gesetzte Filter für Typ und Jahr bleiben beim Klick bestehen |
| #976, Text | `.hydritenorte` hat die feste Farbe `#0e3040`: 1,24:1. Mit `var(--ink)` sind es 15,83:1 |
| #976, X | `close.svg` ist `#30271f`, der Filter zum Aufhellen gilt nicht für Kopfbereiche: 1,18:1 |
| #971, Schalter | Unter 386 px dreht `column-reverse` die Reihenfolge um. Der Text der zweiten Zeile beginnt 1 px über dem Ende des Schalters der ersten Zeile |
| #971, Schilder | Für den Namen bleiben 69 px. Das ist **auf jeder Breite** zu wenig, auch für Washington, New Mexico, North und South Carolina, Britisch-Kolumbien, Yukon-Territorium und Nordwest-Territorien |
| #970 | `arrow.svg` ist `#100f0d` und als `<img>` eingebunden: 1,11:1. In `--color-primary` sind es 6,43:1 |
| #969 | „2557“ steht fest im Text: im Sprungknopf, im Zeitraum, in „Ende / 2557“, im Dialog, in der Fehlermeldung und über `TimelineParser::END` auch im Zeitraum des 26. Jahrhunderts („2501 – 2557“) |

**Der CSS-Vorschlag aus #976 hätte einen neuen Fehler erzeugt:** `.journey-panel header` trifft auch das helle Ortsblatt, denn es liegt in der Kartensteuerung. Dessen X wäre dort hell auf hell verschwunden (nachgestellt). Der Plan nutzt deshalb `.journey-panel > header`. Dieselbe Verwechslung gibt es heute schon beim Überfahren mit der Maus: Das X im Ortsblatt fällt dabei auf 1,07:1. Das wird mitbehoben.

### Meine Annahmen, die du ändern kannst

1. **Nächste Folge:** Tages- und Monatsangaben kommen immer vor reinen Jahresangaben, danach zählt das frühere Ende. Erschienene Folgen erscheinen nicht in der Kachel, auch nicht am Veröffentlichungstag.
2. **Zahlen auf den Kacheln** lassen erschienene Folgen aus, damit Zahl und Liste zusammenpassen.
3. **Klick auf eine Kachel** setzt alle Filter zurück, auch Typ und Jahr.
4. **Hinweis im Formular:** Unter dem Statusfeld steht künftig, dass eine Folge erst mit „Veröffentlichung“ als erschienen gilt. Sonst vergisst die AG die Umstellung leicht.
5. **Eine Spalte unter 360 px:** Bei 350 px bricht „Wiki-Städte“ bereits um, bei 360 px passt alles in eine Zeile.
6. **Gruppierung der Schilder:** Breitere Schilder werden früher zusammengefasst. Wären alle 32 Regionen gesperrt, ergäbe Zoomstufe 5 noch 22 statt 25 Schilder, ab Stufe 8 ändert sich nichts.

### Nicht enthalten

- #975 (Band 703 auf Test): Dafür müssen zuerst die Protokolle auf dem Server ausgewertet werden.
- #973 (Fotos der Romantauschbörse), #972 (technische Feldnamen in allen Formularen) und #928 (nur noch Texte in der Verwaltung).
- Nach einem Klick auf die Kachel der nächsten Folge führt nur eine andere Kachel oder Neuladen zurück zur ganzen Liste. Das ist mir beim Lesen aufgefallen und steht in keinem Issue.
- Reine Schmucksymbole in „Details“ und „Romanliste“ (2,1:1 bis 2,7:1), soweit sie nicht im Kopfbereich stehen.

## Global Constraints

- Eigener Git-Worktree mit Branch `fix/unsichtbare-und-irrefuehrende-anzeigen` von `origin/main`. Diese Plandatei dorthin verschieben, sie kommt in den ersten Commit.
- Commits und Pull Request ohne Attributionszeilen.
- Textkontrast mindestens 4,5:1, Symbole mindestens 3:1.
- Oberflächentexte deutsch, Code englisch.
- `/hoerbuecher` ist öffentlich. Für Gäste darf „überfällig“ weder im Text noch in einem Attribut stehen.
- Tests laufen im Testcontainer nach `tests/README.md`. `resources/maps` (3,5 GB) nicht über den Windows-Mount kopieren oder durchsuchen.
- Neue Karten-Browsertests gehören in `maddraxiversum-states.spec.js`. Nur diese Datei und `feature-lifecycle.spec.js` laufen in der CI in der Kartengruppe.

## Review Focus

1. Jahreswechsel: Eine Folge mit „2026“ ist am 31.12. um 23:59 Uhr nicht überfällig, ab 0 Uhr schon, und bleibt in beiden Fällen sichtbar → Tests in Aufgabe 1 und 2.
2. Jahr- oder Typfilter ist gesetzt, dann Klick auf eine Kachel: Die Liste zeigt so viele Folgen, wie die Kachel nennt → Browsertest in Aufgabe 1.
3. Das Ortsblatt ist offen: Sein X bleibt dunkel auf hell und auch unter der Maus sichtbar → Test in Aufgabe 3.
4. Lange und kurze Schilder liegen nah beieinander: Sie werden zusammengefasst statt sich zu überlappen → Test in Aufgabe 4.
5. Eine ältere Ausgabe der Zeitleiste ohne Jahresartikel: Zeitraum und Dialog bleiben sinnvoll, nirgends steht ein leeres Jahr → Test in Aufgabe 6.

## Dateien

| Datei | Zweck |
| --- | --- |
| `app/Models/AudiobookEpisode.php` | Erschienen, überfällig, offene Rollen, reine Jahresangabe |
| `app/Livewire/HoerbuchIndex.php`, `resources/views/livewire/hoerbuch-index.blade.php` | Nächste Folge, Kacheln, Filter, Hinweis |
| `resources/views/livewire/hoerbuch-show.blade.php`, `hoerbuch-form.blade.php` | Hinweis auf der Detailseite, Hilfetext am Status |
| `resources/css/mapdrax.css`, `maddraxiversum-places.css`, `maddraxiversum-countries.css` | Kontrast, Schalter, Schilder |
| `resources/js/maddraxiversum-countries.js` | Abstände der Schilder |
| `resources/views/components/dashboard/tasks-panel.blade.php`, `resources/css/kommandozentrale.css` | Pfeil |
| `app/Http/Controllers/TimelineController.php`, `app/Services/Timeline/TimelineWindow.php`, `resources/views/timeline/index.blade.php` | Letztes Jahr |
| `database/seeders/PlaywrightSuiteSeeder.php` | Folgen für den Filtertest |
| `tests/e2e/utils/readability.js` (neu) | Kontrastprüfung für Text und Symbole |

---

### Task 1: EARDRAX nach Status filtern (#977)

**Files:**
- Modify: `app/Models/AudiobookEpisode.php`, `app/Livewire/HoerbuchIndex.php:43-83`, `resources/views/livewire/hoerbuch-index.blade.php:50-93,143-151,243-253`, `resources/views/livewire/hoerbuch-form.blade.php` (Statusfeld), `database/seeders/PlaywrightSuiteSeeder.php:53`
- Test: `tests/Feature/AudiobookEpisodeModelTest.php`, `tests/Feature/HoerbuchLivewireTest.php`, `tests/e2e/lesbarkeit.spec.js`

**Interfaces (Produces, alle an `AudiobookEpisode`):**
- `isReleased(): bool` – Status ist `AudiobookEpisodeStatus::Veroeffentlichung`
- `isOverdue(): bool` – nicht erschienen und `planned_release_end` liegt vor `today()`. Ohne gültiges Datum `false`
- `hasOpenRoles(): bool` – mindestens ein Eintrag in `roles` ohne `user_id` und ohne `speaker_name`
- `hasYearOnlyReleaseDate(): bool`

- [ ] **Schritt 1: Modelltests schreiben.**

```php
test('only unreleased episodes become overdue after their planned period', function (string $now, string $date, string $status, bool $overdue): void {
    Carbon::setTestNow($now);
    $episode = new AudiobookEpisode(['planned_release_date' => $date, 'status' => $status]);
    expect($episode->isOverdue())->toBe($overdue)
        ->and($episode->isReleased())->toBe($status === 'Veröffentlichung');
})->with([
    'last second of the year' => ['2026-12-31 23:59:59', '2026', 'Rollenbesetzung', false],
    'new year' => ['2027-01-01 00:00:00', '2026', 'Rollenbesetzung', true],
    'released before new year' => ['2027-01-01 00:00:00', '2026', 'Veröffentlichung', false],
    'past month' => ['2026-12-30 09:30:00', '11.2026', 'Audiobearbeitung', true],
    'planning is not released' => ['2026-12-30 09:30:00', '09.09.2025', 'Veröffentlichungsplanung', true],
    'release day' => ['2026-12-30 09:30:00', '30.12.2026', 'Grafiken', false],
    'invalid date' => ['2026-12-30 09:30:00', 'not-a-date', 'Grafiken', false],
]);
```

  Dazu `hasOpenRoles()`: ohne Rollen `false`, eine Rolle nur mit `speaker_name` `false`, zwei Rollen mit einer freien `true`. `hasYearOnlyReleaseDate()`: `2027` `true`, `01.2027` und `14.01.2027` `false`.

- [ ] **Schritt 2: Übersichtstests schreiben** in `HoerbuchLivewireTest.php`:
  - Datensatz „next episode prefers the more precise date“ ergänzen: `2026-12-30 09:30:00` mit `2026` und `01.2027` → `01.2027`. `2026-12-30 09:30:00` mit nur `2026` → `2026`.
  - Neu: Eine erschienene Folge mit `14.01.2027` und eine Folge in Produktion mit `02.2027` → die Kachel nennt die zweite.
  - Neu, bei `2027-01-01 00:00:00`: Folge A (`11.2026`, „Korrekturlesung“, eine freie Rolle), B (`2026`, „Skripterstellung“, ohne Rollen), C (`09.09.2025`, „Veröffentlichung“, eine freie Rolle). Erwartet: `data-open-episodes="1"`, `data-unfilled-roles="1"`, Zeilenreihenfolge C, B, A mit `data-released` = `1, 0, 0` und `data-roles-open` = `1, 0, 1`.
  - In „next episode names the planned period instead of a day“ die Prüfung auf `data-planned-release-end` entfernen, das Attribut entfällt. `planned_release_end` ist im Modelltest abgedeckt.
  - Das Formular zeigt „Erst mit „Veröffentlichung“ gilt die Folge als erschienen.“
- [ ] **Schritt 3: Fehlschlag prüfen.** `vendor/bin/pest tests/Feature/AudiobookEpisodeModelTest.php tests/Feature/HoerbuchLivewireTest.php` → FAIL, `isOverdue()` ist nicht definiert.
- [ ] **Schritt 4: Modell und Komponente umsetzen.**
  - `nextEpisode()`: nicht erschienene Folgen mit `planned_release_end >= today()`, sortiert nach `[hasYearOnlyReleaseDate(), planned_release_end, ! hasExactReleaseDate()]`.
  - `episodesWithUnassignedRoles()` zählt mit `hasOpenRoles()`. Diese Zahl und `totalUnfilledRoles()` lassen erschienene Folgen aus.
- [ ] **Schritt 5: Ansicht umsetzen.**
  - Zeilenattribute `data-released` und `data-roles-open` mit `1` oder `0`. `data-planned-release-end` und `todayMs` entfallen.
  - `isVisible()`: `showUnfilled` verlangt `rolesOpen === '1'`, `hideReleased` blendet `released === '1'` aus. `data-roles-filled` bleibt für „Besetzt“.
  - `filterUnfilled()` verliert den Parameter. Beide Kacheln rufen es gleich auf. Es leert Status, Typ, Jahr, Rolle und Einzelfolge, setzt `showFilled = false`, `showUnfilled = true` und `hideReleased = true`.
  - `filterNextEvent()` leert zusätzlich Typ und Jahr.
  - Im Formular bekommt das Statusfeld `hint` mit dem Text aus Schritt 2.
- [ ] **Schritt 6: Tests grün.** Befehl aus Schritt 3 und `vendor/bin/pest tests/Feature/HoerbuchPublicAccessTest.php` → PASS.
- [ ] **Schritt 7: Browsertest schreiben.** Der Seeder legt zu F999 zwei Rollen an (eine besetzt) und drei weitere Folgen:

| Folge | Zieldatum | Status | Rollen |
| --- | --- | --- | --- |
| F998 | `now()->subMonthNoOverflow()->format('m.Y')` | Korrekturlesung | 1/2 |
| F997 | wie F998 | Veröffentlichung | 2/2 |
| F996 | `now()->addYear()->format('Y')` | Skripterstellung | 0/0 |

  Test in `lesbarkeit.spec.js` als Mitglied `playwright-reader@example.com`: Zu Beginn sind F996, F998 und F999 sichtbar, F997 nicht. Dann für `#card-unfilled-roles` und `#card-open-episodes` je einmal: Typ „Sonderedition“ wählen, Kachel anklicken. Jedes Mal sind genau F998 und F999 sichtbar, ihre Anzahl entspricht `data-open-episodes`. Nach Abwählen von „Unbesetzt“ und „Unveröffentlicht“ sind alle vier sichtbar.
- [ ] **Schritt 8: Browsertest ausführen.** `lesbarkeit.spec.js` in Chromium → PASS, auch die vorhandenen Tests zu F999.
- [ ] **Schritt 9: Commit** „Fix: EARDRAX-Folgen nach Status statt nach Zieldatum ausblenden (#977)“.

---

### Task 2: Überfällige Folgen kennzeichnen (#977)

**Files:**
- Modify: `resources/views/livewire/hoerbuch-index.blade.php:263`, `resources/views/livewire/hoerbuch-show.blade.php:26`
- Test: `tests/Feature/HoerbuchPublicAccessTest.php`, `tests/e2e/lesbarkeit.spec.js`

**Interfaces (Consumes):** `AudiobookEpisode::isOverdue()` aus Aufgabe 1. **Produces:** `data-testid="episode-overdue"`

- [ ] **Schritt 1: Test schreiben.** Datensatz über `hoerbuecher.index` und `hoerbuecher.show`, Testuhr `2027-01-01 00:00:00`, Folge mit `2026` und „Rollenbesetzung“:

```php
$this->get($url)->assertOk()->assertDontSee('überfällig')->assertDontSee('episode-overdue');
$this->actingMember('Mitglied');
$this->get($url)->assertOk()->assertSee('überfällig')->assertSee('episode-overdue');
$episode->update(['status' => 'Veröffentlichung']);
$this->get($url)->assertOk()->assertDontSee('überfällig');
```

- [ ] **Schritt 2: Fehlschlag prüfen.** `vendor/bin/pest tests/Feature/HoerbuchPublicAccessTest.php` → FAIL beim Mitglied.
- [ ] **Schritt 3: Badge einbauen.** `<x-badge value="überfällig" class="badge-warning badge-sm" icon="o-clock" data-testid="episode-overdue" />` hinter dem Ziel-EVT, innerhalb von `@can('access-dashboard')` und nur bei `isOverdue()`. Dieselbe Berechtigung wählt auf beiden Seiten schon das Layout.
- [ ] **Schritt 4: Tests grün.** Befehl aus Schritt 2 → PASS. `lesbarkeit.spec.js` in Chromium → PASS. Die vorhandenen Prüfungen für Kontrast und für überlaufende Zellen bei 320 und 375 px erfassen jetzt auch das Badge an F998.
- [ ] **Schritt 5: Commit** „Fix: Überfällige EARDRAX-Folgen für Mitglieder kennzeichnen (#977)“.

---

### Task 3: Kontrast in der Kartensteuerung (#976)

**Files:**
- Create: `tests/e2e/utils/readability.js`
- Modify: `resources/css/maddraxiversum-places.css:89`, `resources/css/mapdrax.css:63-72`, `tests/e2e/lesbarkeit.spec.js:22-32`
- Test: `tests/e2e/maddraxiversum-states.spec.js`

**Interfaces (Produces):**
- `expectReadableText(page, selector): Promise<void>` – unverändert aus `lesbarkeit.spec.js` hierher verschoben und dort importiert
- `iconContrast(locator): Promise<number>` – macht einen Screenshot des Symbols selbst (`img` oder `svg`, nicht des Knopfs). Die häufigste Farbe ist der Hintergrund, zurück kommt der höchste WCAG-Kontrast eines anderen Pixels dazu. Das PNG in der Seite per Canvas auslesen, keine neue Abhängigkeit

- [ ] **Schritt 1: Hilfsdatei anlegen**, `lesbarkeit.spec.js` darauf umstellen und dort in Chromium ausführen → PASS.
- [ ] **Schritt 2: Browsertest schreiben:** „map controls stay readable at every zoom level“, 1440 x 1000, `login(page)`, je Durchlauf `visitFogMap(page, 38.59, -74.84, zoom)` für Zoom 5 und 12. Bei Zoom 12 liegt Hykton im Bild.
  - Alle `details` in `[data-place-controls]` öffnen, soweit sichtbar. Bei Zoom 12 zuerst prüfen, dass „Verlassene Städte“ sichtbar ist. `expectReadableText(page, '[data-map-controls]')`.
  - Bei Zoom 12 „Romanliste“, „Etappen“, „Alle Zyklen“ und die Details eines Romans öffnen: `iconContrast` des Bilds in `[data-journey-close]` jeweils mindestens 3.
  - Hykton öffnen: `iconContrast` des Bilds in `[data-place-close]` mindestens 3, vor und nach `hover()`.
- [ ] **Schritt 3: Fehlschlag prüfen.** → FAIL mit 1,24:1 für die Hydritenorte. Jede weitere Prüfung einmal einzeln laufen lassen: Listen-X rund 1,2, Ortsblatt-X unter der Maus rund 1,1.
- [ ] **Schritt 4: CSS ändern.**
  - `.hydritenorte { color: var(--ink) }`.
  - In `mapdrax.css` `.journey-panel > header` in die Liste mit `filter: brightness(0) invert(.9)` aufnehmen. Das Kind-Zeichen `>` ist nötig, siehe „Geprüfte Ursachen“.
  - Die Regel mit `background: #302d28` von `.journey-panel header button:hover` auf `.journey-panel > header button:hover` einschränken.
- [ ] **Schritt 5: Tests grün** in Chromium und Firefox.
- [ ] **Schritt 6: Commit** „Fix: Beschriftungen und Schließen-Knöpfe in MAPDRAX sichtbar machen (#976)“.

---

### Task 4: Kartensteuerung auf dem Handy (#971)

**Files:**
- Modify: `resources/css/maddraxiversum-places.css:249-251`, `resources/css/maddraxiversum-countries.css:8-48`, `resources/js/maddraxiversum-countries.js:41-42,147-155,168`
- Test: `tests/Vitest/maddraxiversum-countries.test.js`, `tests/e2e/maddraxiversum-states.spec.js`

- [ ] **Schritt 1: Vitest erweitern.** `groupCountries` mit zwei Angeboten: Abstand 141/0 und 0/70 → eine Gruppe, 142/0 und 0/71 → zwei. Mit `notice` 0/84 → eine, 0/85 → zwei. Ein Angebot am linken oberen Rand steht bei `left: 69px; top: 34px`.
- [ ] **Schritt 2: Browsertests schreiben** als `fixture('country-admin')`:
  - Bei 320 und 375 px Breite: Für jedes Label in `.place-switches` weichen die senkrechten Mitten von Schalter und Text höchstens 4 px ab, der Text ist einzeilig, und der eigene Schalter ist der nächste. Bei 320 px stehen alle Schalter in einer Spalte, bei 375 px in zwei.
  - Bei 375 px `visitFogMap(page, 66.66667, 171, 5)`: Das Schild „Tschukotka“ ist zu sehen. Danach seinen Namen per `evaluate` nacheinander durch „Nordwest-Territorien“, „New York (Bundesstaat)“, „District of Columbia“ und „Washington“ ersetzen: `scrollWidth <= clientWidth`, Höhe des Schilds höchstens 62 px.
- [ ] **Schritt 3: Fehlschlag prüfen.** `npx vitest run tests/Vitest/maddraxiversum-countries.test.js` und die neuen Browsertests → FAIL.
- [ ] **Schritt 4: Schalter umsetzen.** Den Block `@media (max-width: 385px)` löschen, die Grundregel stellt Schalter und Text bereits nebeneinander. Neu: `@container map (width < 360px) { .place-switches { grid-template-columns: 1fr; } }`.
- [ ] **Schritt 5: Schilder umsetzen.**

| Wert | Bisher | Neu |
| --- | --- | --- |
| Breite, Innenabstand, Spaltenabstand | 116 px, `5px 10px`, 8 px | 132 px, `5px 9px`, 6 px |
| Name | einzeilig mit Auslassungspunkten | Umbruch, ohne `overflow` und `text-overflow` |
| Gruppieren unter | 126 / 58 px, mit Hinweis 76 px | 142 / 71 px, mit Hinweis 85 px |
| Halbe Höhe mit Rand | 27 px, mit Hinweis 37 px | 34 px, mit Hinweis 41 px |
| Rand links und rechts | 61 px | 69 px |
| Halbe Breite gegen Hindernisse | 58 px | 66 px |

  Die Sonderregel `.country-long-name` für den District of Columbia entfällt in CSS und JavaScript.
- [ ] **Schritt 6: Tests grün.** Befehle aus Schritt 3. Dazu alle Tests mit `freischalten` in `feature-lifecycle.spec.js` und `maddraxiversum-states.spec.js`. Findet einer ein Einzelschild nicht mehr, weil es jetzt in einer Gruppe steckt (am ehesten „Beljeq“, Stufe 5), im Test eine Stufe heranzoomen. Die Abstände nicht verkleinern.
- [ ] **Schritt 7: Commit** „Fix: MAPDRAX-Schalter und Regionsnamen auf dem Handy lesbar machen (#971)“.

---

### Task 5: Pfeil in „Zu erledigen“ (#970)

**Files:**
- Modify: `resources/views/components/dashboard/tasks-panel.blade.php:19-21`, `resources/css/kommandozentrale.css:135-136`
- Test: `tests/Feature/DashboardTest.php`, `tests/e2e/dashboard.spec.js`

**Interfaces (Consumes):** `iconContrast(locator)` aus Aufgabe 3

- [ ] **Schritt 1: Tests schreiben.** Pest: `dashboard-task-verification` enthält kein `img` und genau zwei `svg`. Browser, als `info@maddraxikon.com`: Für jeden Link in `dashboard-tasks` ist `iconContrast` des letzten `svg` mindestens 3, und dessen rechte Kante liegt höchstens 1 px von der rechten Kante der Zeile entfernt.
- [ ] **Schritt 2: Fehlschlag prüfen.** `vendor/bin/pest tests/Feature/DashboardTest.php` und `dashboard.spec.js` → FAIL.
- [ ] **Schritt 3: Umsetzen.** `<x-icon name="o-arrow-right" class="size-5" />` statt `<img>`. Aus `.mx-task img { margin-left: auto; }` wird `.mx-task > svg:last-child`. In der Regel darüber entfällt `img`. `arrow.svg` bleibt, die orangefarbenen Knöpfe nutzen es.
- [ ] **Schritt 4: Tests grün.** Befehle aus Schritt 2 → PASS.
- [ ] **Schritt 5: Commit** „Fix: Pfeil in der Kommandozentrale sichtbar machen (#970)“.

---

### Task 6: Letztes Jahr der Zeitleiste (#969)

**Files:**
- Modify: `app/Http/Controllers/TimelineController.php:58-75`, `app/Services/Timeline/TimelineWindow.php:41,77,85`, `resources/views/timeline/index.blade.php:65,130,154-155`
- Test: `tests/Feature/TimelineTest.php`

**Interfaces (Produces):**
- `TimelineWindow::build(array $events, array $input, ?int $throughYear = null): array`
- Ansichtsdaten `endLabel: string` (Jahr oder „10. Jahrhundert“) und `lastYear: int` (Jahr oder 1000)

- [ ] **Schritt 1: Tests schreiben.**

```php
test('the shown period ends with the last available year', function (?int $throughYear, array $input, string $range): void {
    $events = app(TimelineEditions::class)->snapshot('pending')['events'];
    expect((new TimelineWindow)->build($events, $input, $throughYear)['range'])->toBe($range);
})->with([
    'all epochs' => [2556, [], '3,5 Mrd. Jahre v. Chr. – 2556'],
    'without annual articles' => [null, [], '3,5 Mrd. Jahre v. Chr. – 10. Jahrhundert'],
    'last century' => [2556, ['stufe' => 'jahrhundert', 'jahr' => 2501], '2501 – 2556'],
    'earlier century' => [2556, ['stufe' => 'jahrhundert', 'jahr' => 2401], '2401 – 2500'],
    'century after the last year' => [2012, ['stufe' => 'jahrhundert', 'jahr' => 2501], '2501 – 2557'],
]);
```

  Dazu zwei Seitentests als Ehrenmitglied mit veröffentlichter Ausgabe:
  - Die Seite enthält kein „2557“, aber „Ende  /  2556“, „Stand bis 2556“ und `max="2556"`. Jeder Link in `.zt-jumps` mit `stufe=` liefert `total > 0`. `/zeitleiste?stufe=jahr&jahr=2557` bleibt bei 200 mit „noch keine Einträge“. `jahr=2558` ergibt die Fehlermeldung mit „und 2556 liegen“.
  - Die Ausgabe um eine Seite `2557` und eine Kopie eines Ereignisses der Stufe 3 aus 2556 mit `year` 2557 ergänzen: Der Knopf „2557“ und „Stand bis 2557“ erscheinen, der Link führt auf einen Eintrag.

  Im vorhandenen Test „the impact opens on the correct page …“ wird aus `assertSee('jahr=2557')` ein `assertDontSee`.
- [ ] **Schritt 2: Fehlschlag prüfen.** `vendor/bin/pest tests/Feature/TimelineTest.php` → FAIL. Alle anderen Sprungziele haben Einträge (am Datenbestand geprüft), der Linktest scheitert also nur an 2557.
- [ ] **Schritt 3: Umsetzen.**
  - Der Controller lädt die Ausgabe vor der Prüfung der Eingabe, damit auch die Fehlermeldung `endLabel` nennt. Die erlaubte Obergrenze bleibt `TimelineParser::END`.
  - Im Jahrhundert endet der Zeitraum bei `throughYear`, wenn das Jahr in oder nach diesem Jahrhundert liegt, sonst wie bisher.
  - Ansicht: „Ende / …“ mit `endLabel`, Dialogtext und `max` mit `lastYear`, Knopf 2557 in `@if($throughYear >= 2557)` wie bei 2556.
- [ ] **Schritt 4: Tests grün.** Befehl aus Schritt 2 → PASS.
- [ ] **Schritt 5: Commit** „Fix: Zeitleiste endet überall beim letzten Jahr mit Einträgen (#969)“.

---

### Task 7: Gesamtprüfung und Pull Request

- [ ] **Schritt 1: Testregister erneuern.** `npm run test:inventory`, nur Einträge der geänderten Testdateien übernehmen.
- [ ] **Schritt 2: Prüfungen.** Voneinander unabhängig, daher gleichzeitig: `vendor/bin/pint --test`, `composer test:types`, `composer test:rector`, `npm test`. Danach `vendor/bin/pest --parallel` und `lesbarkeit`, `dashboard`, `ux-pages`, `ux-roles` sowie die beiden Kartendateien in Chromium und Firefox. Zeitüberschreitungen der Kartentests im lokalen Container erst mit `main` vergleichen, bevor sie als Fehler gelten.
- [ ] **Schritt 3: Sichtprüfung** von `/maddraxiversum` bei 320, 375 und 1440 px, `/hoerbuecher` als Gast und als Mitglied, Kommandozentrale und Zeitleiste.
- [ ] **Schritt 4: Akzeptanzkriterien aller fünf Issues** einzeln abhaken.
- [ ] **Schritt 5: Pull Request nach deiner Freigabe.** Titel „Fix: Unsichtbare und irreführende Anzeigen korrigieren“, je eine Zeile `Closes #969`, `Closes #970`, `Closes #971`, `Closes #976`, `Closes #977`.
- [ ] **Schritt 6: Nach dem Merge** auf der Test-Instanz die fünf Seiten prüfen und die Checkliste unten abgleichen.

---

## Checkliste für dich

**EARDRAX-Status, am besten vor dem Release.** Die Umstellung geht sofort und hat auf dem heutigen Stand keine Nebenwirkung.

- [ ] Live: F29 „Die neue Macht“ auf „Veröffentlichung“ setzen
- [ ] Live: F30 „Die zweite Realität“ auf „Veröffentlichung“ setzen
- [ ] Beides auch auf der Test-Instanz, falls sie bis dahin keine neue Kopie der Live-Daten bekommt
- [ ] Der AG Fanhörbücher Bescheid geben: Ab jetzt entscheidet dieser Status, ob eine Folge als erschienen gilt

Danach sind nach heutigem Stand 10 Folgen als überfällig markiert: SE02, SE11 und F31 bis F38. Ab dem 01.01.2027 kommen SE15, SE16 und SE21 hinzu.
