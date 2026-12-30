# Lesbarkeit und Bedienbarkeit im Mitgliederbereich – Umsetzungsplan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Projektstand 30.12.2026** · `main` bei `0b563d7f6` · Status: am 30.12.2026 freigegeben

**Goal:** Sechs Bugs aus dem Website-Test vom 26.12.2026 in einem Pull Request beheben: [#937](https://github.com/McNamara84/omxfc-vereinswebseite/issues/937), [#938](https://github.com/McNamara84/omxfc-vereinswebseite/issues/938), [#941](https://github.com/McNamara84/omxfc-vereinswebseite/issues/941), [#942](https://github.com/McNamara84/omxfc-vereinswebseite/issues/942), [#946](https://github.com/McNamara84/omxfc-vereinswebseite/issues/946), [#947](https://github.com/McNamara84/omxfc-vereinswebseite/issues/947).

**Architecture:** Die Datumslogik wird im Modell `AudiobookEpisode` korrigiert, die Livewire-Komponente rechnet nur noch von Tag zu Tag. Balken und Kommentarfeld werden je eine Blade-Komponente, damit derselbe Fehler nicht an mehreren Stellen gepflegt wird. Badges, Datumszeile und Feedback-Button sind reine Markup- und CSS-Änderungen.

**Tech Stack:** Laravel 13, Livewire 4, maryUI, Tailwind CSS 4, Alpine.js, Pest, Playwright mit axe. Keine neue Abhängigkeit, keine Migration.

**Spec:** Die Abschnitte „Deine Entscheidungen“ bis „Nicht enthalten“ in dieser Datei und die sechs Issues.

## Deine Entscheidungen vom 30.12.2026

| Frage | Festgelegt |
| --- | --- |
| Welche Bugs? | Die sechs oben. #950 (P1, Bilder in Originalgröße) bekommt einen eigenen PR |
| #941: Was zeigt die Kachel bei „01.2027“ oder „2027“? | „Januar 2027“ oder „2027“ statt einer Tageszahl. Die Folge gilt bis zum Ende des Monats oder Jahres als unveröffentlicht |
| #942: Wie weit geht die Korrektur? | Vollständig: eindeutige IDs, anklickbares Label, Fehler nur am abgeschickten Feld, die übrigen Felder behalten ihren Text |
| #946: Feedback-Button auf dem Handy? | Runder Icon-Button mit 48 x 48 px, am Seitenende bleibt Platz frei |
| #937: Datumszeile beim Scrollen? | Läuft weiter mit, die ganze Zeile ist deckend |
| #947: Wo steht der Wert? | Rechts in der Zeile über dem Balken |
| Gleiche Fehler auf anderen Seiten? | Mitbeheben: Folgen-Detailseite (#947) und alle Badges in Kopfbereichen (#938) |

## Geprüfte Ursachen

Die Issues nennen teils Vermutungen. Am 30.12.2026 im PHP-8.6-Testcontainer nachgestellt oder am Code geprüft:

| Issue | Ursache |
| --- | --- |
| #941 | `d.m.Y` und `Y` werden ohne `!` geparst und übernehmen die aktuelle Uhrzeit. Bis zum Vergleich mit `now()` vergehen Mikrosekunden, aus 3 Tagen werden 2,9999967 und nach dem Abschneiden 2. Auch **taggenaue** Termine zeigen deshalb immer einen Tag zu wenig. Mit angehaltener Testuhr kommt 3 heraus, darum ist der vorhandene Test grün |
| #942 | maryUI bildet die ID aus den Eigenschaften, drei gleiche Felder ergeben dreimal dieselbe ID. Zusätzlich heißen alle Formulare gleich: Nach einem leeren Kommentar waren alle neun Felder `aria-invalid="true"`, und die Bearbeitungsfelder der eigenen Kommentare waren leer. Das sichtbare „Kommentar“ ist eine `<legend>`, ein Klick darauf setzt keinen Fokus |
| #947 | Weiße Schrift auf `hsl(…, 100%, 40%)`: 5,89:1 bei 0 %, 4,41:1 bei 20 %, 1,72:1 bei 50 %, 2,18:1 bei 100 % |
| #938 | `badge-outline` hat keinen Hintergrund. Auf deckendem `--color-base-200` erreichen Orange 7,05:1 und Weiß 17,37:1 |
| #937 | Nur das `<h3>` hat einen Hintergrund, das mitlaufende `<li>` ist durchsichtig |
| #946 | Der Button ist auf jeder Breite gleich groß. Am Ende der Kommandozentrale bleiben 4rem frei, genau so viel wie der neue Button samt Abstand braucht |

### Meine Annahmen, die du ändern kannst

1. **Am Veröffentlichungstag** bleibt die Folge in der Kachel und zeigt „Heute“. Bisher verschwindet sie an diesem Tag.
2. **Reihenfolge der Kachel:** Der genauere Termin gewinnt. Eine Folge mit „2027“ verdrängt also nicht das ganze Jahr über eine Folge mit „14.02.2027“.
3. **Nach einem fehlerhaften Kommentar** steht der Cursor im betroffenen Feld, bei Bearbeitungen ist das Formular wieder aufgeklappt. Sonst wäre der Fehler auf langen Seiten leicht zu übersehen.
4. **Prozentwerte** stehen mit Leerzeichen („45 %“).
5. Die drei Filter für Status, Typ und Jahr auf der EARDRAX-Übersicht bekommen einen zugänglichen Namen. Ohne den ist die in #947 geforderte axe-Prüfung nicht fehlerfrei.

### Nicht enthalten

- #950 und alle übrigen offenen Bugs.
- Anklickbare Labels in den anderen Formularen der Website. Dort ist das Label ebenfalls eine `<legend>`. Eine Änderung in `HasAccessibleLabel` träfe jedes Formular und braucht einen eigenen Test.
- Die Fanfiction-Kommentare. Sie nutzen eigenes Markup.
- `public/changelog.json`. Einträge kommen wie bisher mit dem Release.

## Global Constraints

- Eigener Git-Worktree mit Branch `fix/lesbarkeit-mitgliederbereich` von `origin/main`. Im Hauptordner liegen auf `feature/detailed-map-of-tschukotka` nicht committete Änderungen einer anderen Arbeit, dort nichts ändern und keinen Branch wechseln. Diese Plandatei in den Worktree verschieben, sie kommt in den ersten Commit.
- Commits und Pull Request ohne Attributionszeilen.
- Textkontrast mindestens 4,5:1.
- Oberflächentexte deutsch, Code englisch.
- Öffentliche EARDRAX-Seiten sind auch für Gäste erreichbar und nutzen `layouts.app`, nicht `layouts.member`.
- Tests laufen im Testcontainer nach `tests/README.md`. `resources/maps` (3,5 GB) nicht über den Windows-Mount kopieren oder durchsuchen.

## Review Focus

1. Eine Folge mit reiner Jahresangabe („2027“) steht neben einer mit „14.02.2027“: Die Kachel zeigt den genauen Termin → Test in Aufgabe 1.
2. Eine fehlgeschlagene Bearbeitung klappt das Formular zu und versteckt den Fehler: Das Formular ist nach dem Neuladen offen → Test in Aufgabe 3.
3. Langer Status mit hohem Wert („Veröffentlichungsplanung“, „100 %“) bei 320 px: Nichts läuft aus der Zelle → Test in Aufgabe 2.
4. Öffentliche Seite mit angemeldetem Mitglied: Der Button verdeckt die Footer-Links nicht → Test in Aufgabe 5.
5. Folge ohne Rollen („0/0“) oder mit 0 %: Der Wert ist lesbar, der Balken leer → Test in Aufgabe 2.

## Dateien

| Datei | Zweck |
| --- | --- |
| `app/Models/AudiobookEpisode.php` | Datum ohne Uhrzeit, Ende des Zeitraums, Beschriftung |
| `app/Livewire/HoerbuchIndex.php` | Nächste Folge und Tage bis dahin |
| `resources/views/livewire/hoerbuch-index.blade.php` | Kachel, Filterattribut, Balken, Filternamen |
| `resources/views/livewire/hoerbuch-show.blade.php` | Balken |
| `resources/views/components/ui/progress-meter.blade.php` (neu) | Balken mit Wert darüber |
| `resources/views/components/reviews/comment-field.blade.php` (neu) | Kommentarfeld mit Label, ID und Fehlerzuordnung |
| `resources/views/livewire/rezension-show.blade.php`, `resources/views/reviews/partials/comment.blade.php` | Nutzen das Kommentarfeld |
| `resources/views/dashboard/partials/activity-feed.blade.php` | Deckende Datumszeile |
| `resources/css/mitgliederbereich.css` | Badges in Kopfbereichen |
| `resources/views/livewire/website-feedback.blade.php`, `resources/css/app.css` | Icon-Button und Platz am Seitenende |
| `tests/e2e/lesbarkeit.spec.js` (neu) | Kontrast, Datumszeile, Balken, Feedback-Button |

---

### Task 1: Countdown und Monatsangaben (#941)

**Files:**
- Modify: `app/Models/AudiobookEpisode.php:102-136`, `app/Livewire/HoerbuchIndex.php:72-91`, `resources/views/livewire/hoerbuch-index.blade.php:73,106-127,236`
- Test: `tests/Feature/AudiobookEpisodeModelTest.php`, `tests/Feature/HoerbuchLivewireTest.php`

**Interfaces (Produces):**
- `planned_release_date_parsed: ?Carbon` – wie bisher Beginn des Zeitraums, jetzt immer 00:00 Uhr
- `planned_release_end: ?Carbon` – letzter Tag des Zeitraums, 00:00 Uhr
- `hasExactReleaseDate(): bool`
- `plannedReleasePeriodLabel(): ?string` – „Januar 2027“, „2027“, sonst `null`
- `HoerbuchIndex::daysUntilNextEvt(): ?int` – `null`, wenn der Termin nicht taggenau ist

- [ ] **Schritt 1: Modelltests schreiben.** Datensatz bei `Carbon::setTestNow('2026-12-29 09:30:00')`:

```php
test('planned release period ignores the current time', function (string $date, string $start, string $end, bool $exact, ?string $label): void {
    Carbon::setTestNow('2026-12-29 09:30:00');
    $episode = new AudiobookEpisode(['planned_release_date' => $date]);
    expect($episode->planned_release_date_parsed->toDateTimeString())->toBe($start)
        ->and($episode->planned_release_end->toDateTimeString())->toBe($end)
        ->and($episode->hasExactReleaseDate())->toBe($exact)
        ->and($episode->plannedReleasePeriodLabel())->toBe($label);
})->with([
    ['14.01.2027', '2027-01-14 00:00:00', '2027-01-14 00:00:00', true, null],
    ['01.2027', '2027-01-01 00:00:00', '2027-01-31 00:00:00', false, 'Januar 2027'],
    ['02.2028', '2028-02-01 00:00:00', '2028-02-29 00:00:00', false, 'Februar 2028'],
    ['2027', '2027-01-01 00:00:00', '2027-12-31 00:00:00', false, '2027'],
]);
```

Dazu ein Fall mit `not-a-date`: beide Daten und das Label sind `null`, `hasExactReleaseDate()` ist `false`. Testuhr in `afterEach` zurücksetzen.

- [ ] **Schritt 2: Fehlschlag prüfen.** `vendor/bin/pest tests/Feature/AudiobookEpisodeModelTest.php` → FAIL, `14.01.2027` liefert `09:30:00`.
- [ ] **Schritt 3: Modell umsetzen.** Alle drei Formate mit vorangestelltem `!` parsen. Damit entfallen die Sonderfälle für Tag und Monat. Das Label mit `translatedFormat('F Y')`.
- [ ] **Schritt 4: Komponententests schreiben** in `HoerbuchLivewireTest.php`:

| Jetzt | Folgen | Erwartung in der Antwort |
| --- | --- | --- |
| 2026-12-29 00:00:00, 09:30:00 und 23:59:59 | `01.01.2027` | `data-days-left="3"` |
| 2027-03-20 12:00:00 | `02.04.2027` (über die Zeitumstellung) | `data-days-left="13"` |
| 2027-10-25 12:00:00 | `05.11.2027` (über die Zeitumstellung) | `data-days-left="11"` |
| 2026-12-29 09:30:00 | `01.2027` | „Januar 2027“, `data-days-left=""`, `data-planned-release-end="2027-01-31"`, kein „01.01.2027“ |
| 2027-01-15 09:30:00 | `01.2027` | weiterhin „Januar 2027“ in der Kachel |
| 2027-02-01 00:00:00 | `01.2027` | „Kein Termin“ |
| 2027-01-02 09:30:00 | `2027`, `01.2027`, `14.01.2027` | `data-episode-id` der Folge mit `14.01.2027` |
| 2027-01-02 09:30:00 | `2027`, `14.02.2027` | `data-episode-id` der Folge mit `14.02.2027` |
| 2027-01-31 09:30:00 | `01.2027`, `31.01.2027` | `data-episode-id` der Folge mit `31.01.2027` |
| 2027-01-14 18:00:00 | `14.01.2027` | „Heute“, `data-days-left="0"` |

- [ ] **Schritt 5: Fehlschlag prüfen.** `vendor/bin/pest tests/Feature/HoerbuchLivewireTest.php` → die Monats-, Jahres- und „Heute“-Fälle schlagen fehl.
- [ ] **Schritt 6: `HoerbuchIndex` umsetzen.**
  - `nextEpisode()`: Folgen mit `planned_release_end >= today()`, sortiert nach `planned_release_end`, bei Gleichstand taggenaue zuerst.
  - `daysUntilNextEvt()`: ganze Tage von `today()` bis `planned_release_date_parsed`.
  - Die Sortierung der Tabelle bleibt unverändert.
- [ ] **Schritt 7: Ansicht umsetzen.**
  - Taggenau: Titel „Tage bis {Titel} veröffentlicht wird ({d.m.Y})“ wie bisher, Wert ist die Tageszahl.
  - Heute: Titel „{Titel} wird veröffentlicht ({d.m.Y})“, Wert „Heute“.
  - Monat oder Jahr: Titel „Geplant für „{Titel}““, Wert ist `plannedReleasePeriodLabel()`.
  - Das Zeilenattribut heißt jetzt `data-planned-release-end` und enthält `planned_release_end`. `isVisible()` liest `d.plannedReleaseEnd`, der Vergleich mit `todayMs` bleibt.
- [ ] **Schritt 8: Tests grün.** `vendor/bin/pest tests/Feature/AudiobookEpisodeModelTest.php tests/Feature/HoerbuchLivewireTest.php tests/Feature/HoerbuchPublicAccessTest.php` → PASS.
- [ ] **Schritt 9: Commit** „Fix: EARDRAX-Countdown tagesgenau berechnen und Monatsangaben anzeigen“.

---

### Task 2: Fortschrittsbalken (#947)

**Files:**
- Create: `resources/views/components/ui/progress-meter.blade.php`, `tests/e2e/lesbarkeit.spec.js`
- Modify: `resources/views/livewire/hoerbuch-index.blade.php` (Balken und drei Filter), `resources/views/livewire/hoerbuch-show.blade.php:27-43`
- Test: `tests/Feature/HoerbuchLivewireTest.php`

**Interfaces (Produces):** `<x-ui.progress-meter :label :value :percent :hue :description />`
- `label` und `value` stehen in einer Zeile über dem Balken, `value` rechts und ohne Umbruch.
- Der Balken ist 0,5rem hoch, enthält keinen Text und trägt `role="progressbar"`, `aria-valuenow="{percent}"`, `aria-valuemin="0"`, `aria-valuemax="100"` und `aria-label="{description}"`. Spur `bg-base-300`, Füllung `hsl({hue}, 100%, 40%)`.

| Stelle | label | value | description |
| --- | --- | --- | --- |
| Übersicht, Fortschritt | Status der Folge | `45 %` | „Fortschritt der Folge: {Status}, 45 % abgeschlossen“ |
| Übersicht, Rollen | „Besetzt“ | `3/12` | „Rollenbesetzung: 3 von 12“ |
| Detailseite | „Fortschritt“ und „Rollen besetzt“ | wie oben | wie oben |

- [ ] **Schritt 1: Pest-Test schreiben.** Auf Übersicht und Detailseite je Folge mit (0 %, 0/0), (5 %, 1/20) und (100 %, 12/12): Werte sichtbar, zwei Elemente mit `role="progressbar"` je Folge, deren Textinhalt leer ist. Den vorhandenen Test „admin can view index and episodes“ von `50%` auf `50 %` umstellen. „Rollen besetzt“ darf auf der Übersicht weiterhin nicht vorkommen (vorhandener Test).
- [ ] **Schritt 2: Fehlschlag prüfen**, dann Komponente anlegen und an allen vier Stellen einsetzen.
- [ ] **Schritt 3: Filter benennen.** `aria-label` „Nach Status filtern“, „Nach Typ filtern“ und „Nach Jahr filtern“ an `#status-filter`, `#type-filter` und `#year-filter`.
- [ ] **Schritt 4: E2E-Test schreiben** in `lesbarkeit.spec.js`, Konto `playwright-reader@example.com`:
  - `/hoerbuecher` und die Detailseite von F999: axe mit den Tags `wcag2a`, `wcag2aa`, `wcag21aa` und `wcag22aa` ohne Verstöße.
  - Bei 320 und 375 px: Status per `evaluate` auf „Veröffentlichungsplanung“ und den Wert auf „100 %“ setzen, dann `scrollWidth <= clientWidth` für jede Tabellenzelle.
- [ ] **Schritt 5: Tests grün.** Pest-Datei aus Schritt 1 und `npx playwright test tests/e2e/lesbarkeit.spec.js tests/e2e/ux-pages.spec.js --project=chromium` → PASS.
- [ ] **Schritt 6: Commit** „Fix: Werte der EARDRAX-Fortschrittsbalken lesbar über den Balken setzen“.

---

### Task 3: Kommentarfelder bei Rezensionen (#942)

**Files:**
- Create: `resources/views/components/reviews/comment-field.blade.php`
- Modify: `resources/views/livewire/rezension-show.blade.php:42-46`, `resources/views/reviews/partials/comment.blade.php:17-32,62-68`
- Test: `tests/Feature/ReviewCommentFormTest.php` (neu), `tests/e2e/ux-workflows.spec.js`

**Interfaces (Produces):** `<x-reviews.comment-field :id :value="null" :placeholder="null" />`

- Rendert ein verstecktes Feld `comment_form` mit dem Wert `{id}`, `<label for="{id}">Kommentar *</label>` und `<x-textarea :id name="content" rows="2" required>` ohne `label`-Eigenschaft.
- Aktiv ist das Feld, wenn `old('comment_form') === $id`. Nur dann zeigt es Fehler (`omit-error` ist sonst gesetzt), übernimmt `old('content')` und bekommt `autofocus`. Sonst steht dort `$value`.
- IDs: `comment-content-{review}`, `edit-content-{comment}`, `reply-content-{comment}`.
- `ReviewCommentController` bleibt unverändert: Laravel gibt `comment_form` nach einem Validierungsfehler von selbst zurück.

- [ ] **Schritt 1: Tests schreiben.** Ausgangslage: ein Buch mit drei Rezensionen, je ein eigener Kommentar „Eigener Kommentar 1“ bis „3“, angemeldet als Admin, `withoutVite()`.
  - `review page has unique ids and a label for every comment field`: keine `id` kommt doppelt vor, neun `textarea[name=content]`, zu jeder genau ein `label[for]`.
  - `blank comment marks only the submitted field` mit den Fällen Kommentar, Antwort und Bearbeitung. `content` ist `'   '`, `comment_form` die jeweilige ID. Nach der Weiterleitung hat genau dieses Feld `aria-invalid="true"` und `autofocus`, die Fehlermeldung kommt einmal vor, und die nicht abgeschickten Bearbeitungsfelder enthalten weiter ihren Text.
  - `failed edit keeps the edit form open`: Nur das `x-data` des betroffenen Kommentars beginnt mit `editing: true`.
- [ ] **Schritt 2: Fehlschlag prüfen.** `vendor/bin/pest tests/Feature/ReviewCommentFormTest.php` → FAIL, die ID `mary…` kommt dreimal vor.
- [ ] **Schritt 3: Komponente anlegen und an den drei Stellen einsetzen.** Der Platzhalter „Kommentieren...“ bleibt beim Hauptfeld. `editing` in `comment.blade.php` aus `old('comment_form') === $editId` ableiten.
- [ ] **Schritt 4: E2E ergänzen.** Am Ende von „review editing protects unsaved text …“ auf `label[for^="comment-content-"]` klicken, `textarea[id^="comment-content-"]` hat danach den Fokus.
- [ ] **Schritt 5: Tests grün.** `vendor/bin/pest tests/Feature/ReviewCommentFormTest.php tests/Feature/ReviewCommentControllerTest.php tests/Feature/RezensionLivewireTest.php` und `npx playwright test tests/e2e/ux-workflows.spec.js --project=chromium` → PASS.
- [ ] **Schritt 6: Commit** „Fix: Kommentarfelder bei Rezensionen eindeutig zuordnen“.

---

### Task 4: Datumszeile und Badges (#937, #938)

**Files:**
- Modify: `resources/views/dashboard/partials/activity-feed.blade.php:28-29`, `resources/css/mitgliederbereich.css` (nach Zeile 81)
- Test: `tests/e2e/lesbarkeit.spec.js`

- [ ] **Schritt 1: E2E-Tests schreiben.**
  - Badges: Auf `/statistiken`, `/kompendium` und `/downloads` hat jedes `.omxfc-header-actions .badge-outline` den Hintergrund `rgb(17, 17, 16)`. axe mit `include('.omxfc-header-actions')` meldet `color-contrast` weder unter `violations` noch unter `incomplete`. Ohne deckenden Hintergrund landet die Regel wegen des Titelbilds unter `incomplete`.
  - Datumszeile: Auf `/dashboard` als `ux-mitglied@example.com` nach dem Laden des Feeds hat jedes `activity-day-heading` den Hintergrund `rgb(17, 17, 16)` und dieselbe Breite wie die umgebende Liste.
- [ ] **Schritt 2: Fehlschlag prüfen.** `npx playwright test tests/e2e/lesbarkeit.spec.js --project=chromium` → FAIL, Hintergrund ist `rgba(0, 0, 0, 0)`.
- [ ] **Schritt 3: Umsetzen.**
  - `li`: `bg-base-200` ergänzen. `h3`: `bg-base-100/95` durch `bg-base-100` ersetzen.
  - `.mx-workspace .omxfc-header-actions .badge-outline { background: var(--color-base-200); }`. Eine Regel für alle Seiten, die Vorlagen bleiben unverändert. Gefüllte Badges sind schon deckend.
- [ ] **Schritt 4: Tests grün**, danach Kommandozentrale beim Scrollen und die drei Kopfbereiche bei 1440 und 375 px ansehen.
- [ ] **Schritt 5: Commit** „Fix: Datumszeilen und Badges in Kopfbereichen deckend hinterlegen“.

---

### Task 5: Feedback-Button auf dem Handy (#946)

**Files:**
- Modify: `resources/views/livewire/website-feedback.blade.php:18-30`, `resources/css/app.css` (bei Zeile 245)
- Test: `tests/e2e/lesbarkeit.spec.js`

- [ ] **Schritt 1: E2E-Test schreiben.** Bei 375 x 812 px als `ux-mitglied@example.com`:
  - Der Button ist 48 x 48 px groß, das Wort „Feedback“ ist unsichtbar, der zugängliche Name lautet weiter „Feedback zur Vereinswebsite geben“.
  - Auf `/dashboard`, `/bereiche`, `/hoerbuecher`, `/statistiken` und `/?ansicht=oeffentlich` ans Seitenende scrollen: Kein sichtbares `a[href]`, `button`, `input`, `select`, `textarea` oder `summary` außerhalb von `.website-feedback-root` überschneidet sich mit dem Button.
  - Bei 1280 px ist „Feedback“ als Text sichtbar.
- [ ] **Schritt 2: Fehlschlag prüfen** → FAIL, der Button ist breiter als 48 px.
- [ ] **Schritt 3: Button umsetzen.** Unter 640 px (`max-sm:`) 3rem breit und hoch ohne Innenabstand, `<span>` ausgeblendet. `aria-label`, Position und Fokusverhalten bleiben.
- [ ] **Schritt 4: Platz am Seitenende schaffen**, nur unter 640 px und nur mit `body:has(.website-feedback-root)`:
  - `.mx-footer`: unten `calc(5rem + env(safe-area-inset-bottom))`
  - `body.mx-member .omxfc-app-shell`: unten `calc(1rem + env(safe-area-inset-bottom))`, zusätzlich zu den vorhandenen 4 bis 4,5rem
- [ ] **Schritt 5: Tests grün.** `npx playwright test tests/e2e/lesbarkeit.spec.js tests/e2e/website-feedback.spec.js tests/e2e/ux-pages.spec.js --project=chromium` und `vendor/bin/pest tests/Feature/WebsiteFeedbackTest.php` → PASS.
- [ ] **Schritt 6: Commit** „Fix: Feedback-Button auf schmalen Displays auf das Icon verkleinern“.

---

### Task 6: Gesamtprüfung und Pull Request

- [ ] **Schritt 1: Testregister erneuern.** `node tools/testing/inventory.mjs tests/test-suite-inventory.json`, nur die Einträge der geänderten Testdateien übernehmen.
- [ ] **Schritt 2: Prüfungen parallel ausführen.** `vendor/bin/pint --test`, `composer test:types`, `npm test`, `vendor/bin/pest --parallel` sowie `lesbarkeit`, `ux-pages`, `ux-workflows`, `ux-roles` und `website-feedback` in Chromium und Firefox. Erwartet: alles grün.
- [ ] **Schritt 3: Akzeptanzkriterien aller sechs Issues** einzeln abhaken.
- [ ] **Schritt 4: Pull Request nach deiner Freigabe.** Titel „Fix: Lesbarkeit und Bedienbarkeit im Mitgliederbereich verbessern“. Im Text je eine Zeile `Closes #937`, `Closes #938`, `Closes #941`, `Closes #942`, `Closes #946` und `Closes #947`, damit GitHub alle sechs schließt.
- [ ] **Schritt 5: Nach dem Merge** auf der Testinstanz die Kachel auf `/hoerbuecher` mit dem Kalender vergleichen und die Kommandozentrale auf einem echten Handy öffnen.
