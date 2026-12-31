# Ladezeiten verkürzen (Issues #973, #974, #968, #940) – Umsetzungsplan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Romantausch-Fotos, MAPDRAX, Logo, Rezensionen, Profil, Kassenbuch und Belohnungsverwaltung übertragen nur noch, was gerade gebraucht wird.

**Architecture:** Romantausch-Fotos nutzen den vorhandenen Dienst `UploadImageVariants`. MAPDRAX lädt Regionspläne als fertiges HTML-Fragment und Orte als JSON über eigene, einzeln geprüfte Routen nach. Lange Listen werden je nach Seite erst beim Aufklappen gerendert, durchsucht oder in Seiten geteilt.

**Tech Stack:** Laravel 13, Livewire 4, Alpine.js, maryUI 2.9, Leaflet, Pest, Vitest, Playwright.

**Spec:** [#973](https://github.com/McNamara84/omxfc-vereinswebseite/issues/973), [#974](https://github.com/McNamara84/omxfc-vereinswebseite/issues/974), [#968](https://github.com/McNamara84/omxfc-vereinswebseite/issues/968), [#940](https://github.com/McNamara84/omxfc-vereinswebseite/issues/940) und die Entscheidungen des Nutzers vom 31.12.2026 (nächster Abschnitt). Codestellen geprüft auf `origin/main`, Stand `ac3b2e9b5`.

## Priorität

| Rang | Issue | Begründung | Aufgaben |
|---|---|---|---|
| 1 | #973 (Bug) | 3,6 MB für drei Vorschaubilder, die Lösung ist seit #961 vorbereitet | 1 |
| 2 | #974 | Seite wuchs in vier Tagen von 0,7 auf 4,0 MB, jede neue Region vergrößert sie weiter | 2–4 |
| 3 | #968 | 302 KB auf jeder Seite, kleiner Eingriff | 5 |
| 4 | #940 | vier Seiten, davon zwei nur für die Verwaltung | 6–9 |

## Entscheidungen des Nutzers

| Frage | Entscheidung |
|---|---|
| Umfang | alle vier Issues in einem Pull Request, #33 (Vorausladen beim Überfahren) nicht |
| Suchfelder im Profil | Figur, Thema, Schauplatz, Einstiegsroman, Lesestand, Lieblingsroman, Lieblingscover. Autor, Zyklus und Hardcover bleiben Auswahllisten |
| Kassenbuch | Mitglieder und Buchungen mit je 25 Zeilen pro Seite und je einem Suchfeld |
| Vergrößertes Romantausch-Foto | 1600 px, kein Link zum Original |

## Im Plan getroffene Festlegungen

- **Regionspläne kommen als HTML, nicht als JSON.** Die Blade-Vorlagen und `mountCityPlan()` bleiben so unverändert. Reines JSON hätte alle Sondervorlagen (Texx, Tennessee, North Carolina …) nach JavaScript verlagert.
- **Eigenes Suchfeld statt `x-choices` von maryUI.** `x-choices` hat weder `role="combobox"` noch angekündigte Treffer. Vorbild ist die Ortssuche in `maddraxiversum-search.js`.
- **Suchbegriffe im Kassenbuch stehen nicht in der URL.** Namen und E-Mail-Adressen landeten sonst in den Server-Protokollen. Nur die Seitenzahl steht dort, deshalb führt `back()` nach dem Speichern auf dieselbe Seite zurück.
- **Kassenbuch: zusätzlicher Schalter „Nur mit Anfrage oder Freigabe“.** Freigegebene Korrekturen lassen sich nur in ihrer Tabellenzeile bearbeiten und wären sonst auf einer hinteren Seite kaum zu finden.
- **Belohnungsverwaltung:** Nur der geöffnete Reiter wird gerendert, Belohnungen und Freischaltungen bekommen 25 Zeilen je Seite. Freischaltungen über Nummer 100 werden damit erstmals erreichbar.

## Global Constraints

- Branch `fix/ladezeiten-verkuerzen` von `origin/main`. Der lokale Branch `chore/update-dependencies-2026-12-30` ist bereits gemergt.
- Ein Commit je Aufgabe, Commits und Pull Request ohne Attributionszeilen.
- Oberflächentexte auf Deutsch, helles und dunkles Design, Bedienung per Tastatur.
- Keine Migration, keine neue Abhängigkeit.
- Grenzwerte: Vorschaubild < 51.200 Byte, Logo < 40.960 Byte, `/user/profile` und `/rezensionen` < 512.000 Byte HTML, `/maddraxiversum` < 1.048.576 Byte HTML.
- Antworten mit Kartendaten bleiben `private`. Jede neue Kartenroute prüft die Freischaltung selbst.
- `resources/maps` (3,5 GB) bei Suchen und Kopien ausnehmen.

## Review Focus

1. Wer eine Region nicht freigeschaltet hat, bekommt ihren Plan auch über die direkte Adresse nicht, und die Seite verrät keine Namen daraus. → Aufgaben 2 und 3
2. Ein Mitglied wählt bei langsamer Verbindung einen anderen Ort, bevor der Plan da ist: Es öffnet sich kein Plan zum alten Ort. → Aufgabe 3
3. Eine freigegebene Korrektur liegt auf einer hinteren Seite des Kassenbuchs und ist trotzdem direkt erreichbar. → Aufgabe 8
4. Getippter Text im Profil ohne gewählten Treffer überschreibt die gespeicherte Angabe nicht, ein geleertes Feld löscht sie. → Aufgabe 7
5. Ein defektes neues Foto im Romantausch kostet beim Bearbeiten kein vorhandenes Foto. → Aufgabe 1

Aufgaben 2 bis 4 bauen aufeinander auf. Alle anderen sind voneinander unabhängig.

Testaufruf, sofern nicht anders genannt: `php vendor/bin/pest <Datei> --compact` und `npx vitest run --config vitest.config.js <Datei>`.

---

### Task 1: Romantausch-Fotos verkleinern (#973)

**Files:**
- Modify: `app/Enums/UploadImageType.php`, `app/Services/Romantausch/BookPhotoService.php`, `app/Models/BookOffer.php`, `app/Console/Commands/CreateUploadImageVariants.php`
- Modify: `resources/views/livewire/romantausch-{index,show-offer,offer-form,bundle-form}.blade.php`, `README.md` (Abschnitt „Hochgeladene Bilder“)
- Test: `tests/Integration/Services/Romantausch/BookPhotoServiceTest.php`, `tests/Feature/RomantauschPhotoAndSwapIntegrityTest.php`, `tests/Feature/RomantauschLivewireTest.php`, `tests/Feature/CreateUploadImageVariantsCommandTest.php`

**Interfaces – Produces:**
- `UploadImageType::BookOffer` mit `Large` 1600 × 1600 ohne Zuschnitt, `Medium` 800 × 800 ohne Zuschnitt, `Small` 320 × 320 mit Zuschnitt, in dieser Reihenfolge
- `BookOffer::photoUrl(string $path, ImageVariant $variant): string` wie `Fanfiction::photoUrl()`
- `BookPhotoService::__construct(private readonly UploadImageVariants $variants)`

- [ ] **Step 1:** Tests schreiben. `BookPhotoServiceTest` erzeugt den Dienst künftig mit `app(BookPhotoService::class)`.
  - `uploaded offer photos get all variants`: Foto mit 3213 × 2400 px. Alle drei Fassungen existieren, die große ist 1600 px breit, `Small` ist 320 × 320 und kleiner als 51.200 Byte.
  - `deleting a photo removes its variants`
  - `variants stay while another offer of the bundle uses the photo`: zwei Angebote mit demselben Pfad, eines löschen. Original und Fassungen bleiben, bis auch das zweite weg ist.
  - `unreadable photo names the file and keeps existing photos`: Angebot mit einem Foto bearbeiten, dieses zum Entfernen markieren und eine defekte Datei hochladen. Erwartet: Fehler am Feld `photos` mit dem Dateinamen, vorhandenes Foto liegt in Datenbank und Speicher, von der defekten Datei bleibt nichts zurück.
  - `offer list uses small previews and large enlargements`: Vorschaubilder im Einzel- und Stapelangebot enden auf `-small.webp`, die Quellen der Vergrößerung auf `-large.webp`. Kein `src` zeigt auf das Original.
  - Befehl: `existing offer photos get variants once`. Zwei Angebote eines Stapels mit demselben Foto zählen einmal als „erstellt“, ein zweiter Lauf erstellt nichts.
- [ ] **Step 2:** Die vier Testdateien ausführen – erwartet: nur die neuen Tests schlagen fehl.
- [ ] **Step 3:** Umsetzen.
  - `uploadSinglePhoto()` ruft nach `storeAs()` `create('public', $path, UploadImageType::BookOffer)` auf und löscht bei einem Fehler das gerade gespeicherte Original.
  - Eine `UploadImageException` gelangt mit der Meldung `„{Dateiname}“: {Meldung}` bis zur `WorkflowFailure` am Feld `photos`. Alle anderen Fehler behalten den heutigen Text.
  - `deletePhoto()` nutzt `UploadImageVariants::delete()`.
  - `Small` für Vorschauen in der Übersicht, `Large` für die Vergrößerung, `Medium` für die Angebotsseite und die Bearbeiten-Formulare.
  - Der Befehl verarbeitet `BookOffer` mit gesetztem `photos` per `lazyById(100)` und überspringt bereits behandelte Pfade. Bezeichnung in der Ausgabe: `Tauschangebot {id}`.
- [ ] **Step 4:** Testdateien und `tests/Feature/RomantauschWorkflowTest.php`, `tests/Feature/BundleOfferTest.php`, `tests/Integration/RomantauschPhotoCommitTest.php`, `tests/Integration/RomantauschRetryTest.php` ausführen – erwartet: grün. Commit.

### Task 2: Regionspläne über eine eigene Route (#974)

Die Seite selbst bleibt in dieser Aufgabe unverändert.

**Files:**
- Create: `app/Support/MaddraxiversumRegionPlan.php`
- Modify: `app/Http/Controllers/MaddraxiversumController.php`, `routes/web.php`
- Modify: `resources/views/maddraxiversum/{north-carolina-plans,tennessee-plans,texx-sections}.blade.php`
- Modify: `tests/Feature/MaddraxiversumControllerTestFixtures.php`
- Test: neu `tests/Feature/MaddraxiversumRegionPlanTest.php`

**Interfaces – Produces:**
- `enum MaddraxiversumRegionPlan: string` mit den 22 Werten, die `index.blade.php` heute als `atlas` übergibt (`waashton` … `nordwest-territorien`), und den Methoden
  - `country(): string` – `district-of-columbia` für `waashton`, sonst der eigene Wert
  - `label(): string` und `title(): string` – unverändert `name` und `title` aus `index.blade.php`, Zeilen 110 bis 175
- `GET /maddraxiversum/plan/{atlas}` → `maddraxiversum.region-plan`, liefert `maddraxiversum.city-plan` als HTML-Fragment
- `GET /maddraxiversum/plan/{atlas}/zeichnung/{drawing}` → `maddraxiversum.region-plan-drawing`, liefert `resources/maps/maddraxiversum/{atlas}/{drawing}.svg`
- Testhilfe `regionPlan(string $atlas, string $query = ''): array`, gibt `viewData('plan')` der Planroute zurück

- [ ] **Step 1:** Tests schreiben:
  - `a member gets only unlocked region plans`: ohne Freischaltung 403 für jeden der 22 Werte, mit Freischaltung von `arizona` 200 für `arizona` und weiter 403 für `nevada`. Ohne Anmeldung Weiterleitung zum Login, ohne Grundzugang 403.
  - `admins get every region plan`
  - `cycle locks apply to the plan route`: `oklahoma` und `arizona` ohne passenden Zyklus enthalten die gesperrten Abschnitte und Orte nicht, mit Zyklus schon.
  - `review links open only the reviewed regions`: mit `?review=` 200 für die geprüfte Region, 403 für eine andere. Das Fragment enthält dann kein `data-plan-fog`.
  - `drawings follow the plan access`: `north-carolina/dorf` ist gesperrt 403, freigeschaltet 200 mit `image/svg+xml`. Unbekannte Zeichnung 404.
  - `plans no longer embed drawings`: Fragmente von `north-carolina`, `tennessee` und `texx` enthalten kein `;base64,`.
  - `plan requests are not counted as page visits`: Die Besuchsstatistik bleibt nach einem Abruf unverändert.
- [ ] **Step 2:** Ausführen – erwartet: Fehlschlag, weil die Routen fehlen.
- [ ] **Step 3:** Umsetzen.
  - Zugriff wie heute in `index()`: `mapContext()`, 403 ohne Nebel, danach `allows($plan->country()) || canRevealWorld`.
  - Alle Pläne laufen über `planCatalog($atlas, $cycles, $canRevealWorld)`. Die elf Pläne, die heute direkt aus der Datei kommen, haben keine Sperrfelder und ändern sich dadurch nicht.
  - Beide Routen mit `withoutMiddleware(LogPageVisit::class)`, weil HTML-Antworten sonst als Seitenaufruf zählen. Header `Cache-Control: private, no-store` wie bei den Kartenbildern.
  - `drawing` auf `[a-z-]+` beschränken. Die Adressen der Zeichnungen enthalten `reviewQuery`. `<img>` bekommt `loading="lazy"`. Die beiden Nummernzeichen in den CSS-Variablen von Tennessee nutzen dieselbe Route.
- [ ] **Step 4:** Ausführen – erwartet: grün. Commit.

### Task 3: Pläne erst beim Öffnen laden (#974)

**Files:**
- Create: `resources/js/maddraxiversum-region-plans.js`
- Modify: `resources/js/maddraxiversum-places.js`, `resources/views/maddraxiversum/{index,place-card}.blade.php`, `app/Http/Controllers/MaddraxiversumController.php`
- Test: neu `tests/Vitest/maddraxiversum-region-plans.test.js`, `tests/Vitest/maddraxiversum-places.test.js`, `tests/e2e/maddraxiversum-states.spec.js`, die Kartentests unter `tests/Feature/Maddraxiversum*Test.php`

**Interfaces:**
- Consumes: Routen und Testhilfe aus Aufgabe 2, `mountCityPlan(dialog, labelsToggle, fogToggle, signal)` unverändert
- Produces:
  - `#map` trägt `data-region-plans` (JSON-Liste der verfügbaren Werte) und `data-region-plan-url` (mit Platzhalter `__atlas__`, gegebenenfalls samt `?review=`)
  - `mountRegionPlans(root, labelsToggle, fogToggle, signal)` → `{ has(atlas): boolean, dialog(atlas): HTMLDialogElement | undefined, load(atlas): Promise<void>, open(place, fog): void, setFog(active): void }`

- [ ] **Step 1:** Vitest-Tests schreiben:
  - `loads a plan once and reuses it`: zweimal `load('arizona')` direkt nacheinander ergibt eine Anfrage und einen Dialog im Dokument.
  - `opening a place card preloads its plan`: Ein Klick auf den Ort löst die Anfrage aus, der Klick auf „Zum vergrößerten Ortsplan“ öffnet ohne weitere Anfrage.
  - `does not open a plan after the place changed`: Plan anfordern, anderen Ort wählen, dann antworten. Kein Dialog ist offen. Dasselbe beim Schließen der Karte.
  - `uses the current fog when the plan arrives`: Nebel während des Ladens umschalten, der Dialog öffnet im neuen Zustand.
  - `failed plan offers a retry`: Nach einem Fehler erscheint in der Ortskarte „Der Plan konnte nicht geladen werden.“ mit `role="alert"`. Der nächste Klick startet eine neue Anfrage und öffnet den Plan.
  - `leaving the page removes loaded dialogs`: Nach `abort` sind keine nachgeladenen Dialoge im Dokument.
  - In `maddraxiversum-places.test.js` liefert `openCityPlan()` dasselbe HTML künftig über den vorhandenen `http.get`-Mock.
- [ ] **Step 2:** Feature-Tests anpassen. `viewData('<region>')` wird zu `regionPlan('<atlas>')`. Prüfungen auf Inhalte eines Plans (`assertSee`, `assertDontSee`, `data-atlas`, `data-city-plan`) wandern auf die Planroute. Eine Prüfung auf „nicht sichtbar“ bleibt an der Seite bestehen und bekommt zusätzlich `assertForbidden()` auf der Planroute, sonst wäre sie nach dem Umbau wirkungslos. `viewData('places')` bleibt gültig.
- [ ] **Step 3:** Neuer Test in `MaddraxiversumRegionPlanTest`: `the map page contains no region plan`. Als Admin nennt `data-region-plans` alle 22 Werte, das HTML enthält kein `data-city-plan` und kein `;base64,`. Alle Kartentests ausführen – erwartet: Fehlschlag.
- [ ] **Step 4:** Umsetzen. `index()` übergibt statt der 22 Variablen eine Liste `regionPlans`, die 22 Blöcke in `index.blade.php` entfallen. `open(place)` ruft `load(place.planAtlas ?? 'waashton')`, wenn `place.cityPlan` gesetzt ist. Während des Wartens trägt der Knopf `aria-busy="true"` und den Text „Plan wird geladen …“.
- [ ] **Step 5:** Vitest, Feature-Tests und `tests/e2e/maddraxiversum-states.spec.js` in Chromium ausführen – erwartet: grün. Die Grenze von 1 MB prüft Aufgabe 4, weil die Ortsdaten bis dahin noch in der Seite stehen. Commit.

### Task 4: Ortsdaten als zwischenspeicherbares JSON (#974)

**Files:**
- Modify: `app/Http/Controllers/MaddraxiversumController.php`, `routes/web.php`, `resources/views/maddraxiversum/index.blade.php`, `resources/js/maddraxiversum.js`, `resources/js/maddraxiversum-places.js`
- Test: neu `tests/Feature/MaddraxiversumPlacesRouteTest.php`, `tests/Vitest/maddraxiversum.test.js`, `tests/Vitest/maddraxiversum-places.test.js`, `tests/e2e/{maddraxiversum-states,feature-lifecycle}.spec.js`

**Interfaces – Produces:**
- `GET /maddraxiversum/orte` → `maddraxiversum.places`, JSON-Liste wie bisher in `data-places`
- `#map` trägt `data-places-url` statt `data-places` und bekommt `data-places-ready`, sobald die Orte auf der Karte liegen
- `mountMapPlaces(root, catalog, map, cityToggle, signal, fog = true, atlas)`

- [ ] **Step 1:** Feature-Tests schreiben:
  - `places match the access of the member`: Die Antwort entspricht `viewData('places')` der Seite. Ohne Ortssuche fehlt `searchNames`, mit Ortssuche ist es enthalten. Ohne Grundzugang 403.
  - `unchanged places answer with 304`: Zweiter Abruf mit `If-None-Match` ergibt 304 ohne Inhalt. Nach dem Kauf einer Region ergibt derselbe Abruf 200 mit neuem ETag.
  - `the cached answer is always revalidated`: `Cache-Control` enthält `private` und `no-cache`, nicht `no-store`.
  - `the map page stays below 1 MB with every region`: Als Admin ist `strlen($response->getContent())` kleiner als 1.048.576.
- [ ] **Step 2:** Vitest-Tests schreiben:
  - `mounts places and search after the catalog arrived`
  - `fog changes while places load are respected`
  - `wiki cities wait for places`: Der Schalter für die Wiki-Städte zeigt keinen Ort doppelt, wenn er vor den Orten eingeschaltet wird.
  - `failed places can be retried`: Meldung „Die Orte konnten nicht geladen werden.“ mit Knopf „Erneut versuchen“, danach liegen die Orte auf der Karte. Das Angebot zum Kauf der Ortssuche erscheint auch ohne Orte.
- [ ] **Step 3:** Ausführen – erwartet: Fehlschlag. Danach umsetzen. Die Anfrage startet vor dem Aufbau der Karte, damit die Orte nicht später erscheinen als nötig. Den ETag aus dem Hash des JSON bilden und `isNotModified()` nutzen. Die View behält `places` für die kleinen Ortspläne (`place-plan`). E2E-Tests warten auf `data-places-ready` statt auf den Inhalt von `data-places`.
- [ ] **Step 4:** Die neue Testdatei, alle Kartentests, Vitest und die beiden E2E-Dateien ausführen – erwartet: grün. Commit.

### Task 5: Logo verkleinern (#968)

**Files:**
- Create: `public/images/einschlag/logo-mx14.webp`
- Delete: `public/images/einschlag/LogoMX14.png`
- Modify: `resources/views/navigation/{public,member}-navbar.blade.php`, `resources/views/auth/login.blade.php`
- Test: neu `tests/Feature/HeaderLogoTest.php`

- [ ] **Step 1:** Test `the header logo is small and sharp`: Die Datei ist kleiner als 40.960 Byte und mindestens 316 px breit (doppelte größte Anzeigebreite von 158 px). Startseite, Login und Dashboard verweisen auf `logo-mx14.webp`, keine Vorlage nennt noch `LogoMX14.png`. Ausführen – erwartet: Fehlschlag.
- [ ] **Step 2:** PNG mit Intervention Image auf 320 px Breite verkleinern und als WebP mit Transparenz speichern, Qualität 90. Vorlagen umstellen, `width` und `height` beibehalten. Test ausführen – erwartet: grün.
- [ ] **Step 3:** Kopfleiste und Login hell und dunkel bei doppelter Pixeldichte ansehen: Kanten scharf, keine Säume. Commit.

### Task 6: Rezensionen erst beim Aufklappen laden (#940)

**Files:**
- Modify: `app/Livewire/RezensionIndex.php`, `resources/views/livewire/rezension-index.blade.php`, `resources/views/reviews/partials/{series,spin-off}-accordion.blade.php`
- Test: `tests/Feature/RezensionLivewireTest.php`, neu `tests/e2e/rezensionen.spec.js`

**Interfaces – Produces:** `RezensionIndex::$loadedSections` (`array<int, string>`, mit `#[Locked]`) und `loadSection(string $id): void`. `$id` ist die vorhandene Abschnitts-ID, etwa `weltrat` oder `mission-mars`.

- [ ] **Step 1:** Tests schreiben:
  - `only the newest cycle is rendered at first`: Der Titel eines Bandes im neuesten Zyklus ist sichtbar, der eines älteren nicht. Beide Überschriften samt Anzahl der Rezensionen sind da.
  - `opening a section renders its books`: nach `loadSection('mission-mars')` ist der Band sichtbar, zuvor geöffnete Abschnitte bleiben gefüllt.
  - `unknown sections are ignored`: `loadSection('gibt-es-nicht')` ändert `loadedSections` nicht.
  - `opened sections follow the filters`: Abschnitt öffnen, nach Autor filtern, nur passende Bände bleiben.
  - `the review index stays below 500 KB`: 700 Bände in 28 Zyklen, HTML kleiner als 512.000 Byte.
  - Bestehende Tests zu Hardcovern, Mission Mars, 2012, Volk der Tiefe und Abenteurern rufen vorher `loadSection()` auf.
- [ ] **Step 2:** Ausführen – erwartet: Fehlschlag. Danach umsetzen: Die Checkbox des Abschnitts löst beim ersten Öffnen `loadSection` aus, bis dahin steht im Abschnitt „Wird geladen …“ mit `role="status"`. Abfragen und Reihenfolge der Abschnitte bleiben unverändert.
- [ ] **Step 3:** E2E-Test: einen älteren Zyklus nur mit Tab und Leertaste öffnen, der erste Band ist sichtbar, axe meldet nichts. Alle Tests ausführen – erwartet: grün. Commit.

### Task 7: Suchfelder im Profil (#940)

**Files:**
- Create: `resources/js/alpine/search-select.js`, `resources/views/components/forms/search-select.blade.php`
- Modify: `app/Services/Profile/SeriesProfileOptions.php`, `app/Livewire/Profile/UpdateSeriendatenForm.php`, `resources/views/profile/update-seriendaten-form.blade.php`, `resources/js/app.js`
- Test: `tests/Feature/SeriesProfileTest.php`, `tests/Feature/UpdateSeriendatenFormTest.php`, neu `tests/Vitest/search-select.test.js`, `tests/e2e/profile-tour.spec.js`

**Interfaces – Produces:**
- `SeriesProfileOptions::SEARCHABLE` = `['einstiegsroman', 'lesestand', 'lieblingsroman', 'lieblingscover', 'lieblingsfigur', 'lieblingsschauplatz', 'lieblingsthema']`
- `SeriesProfileOptions::search(string $field, string $term, int $limit = 20): array{options: list<string>, total: int}`
- Livewire-Methode `searchOptions(string $field, string $term): array` mit `#[Renderless]`, gleiche Rückgabe
- `<x-forms.search-select :id :label :value wire-field search-method="searchOptions" />`

- [ ] **Step 1:** Tests für den Dienst schreiben:
  - `search ranks exact beginnings first`: `12` liefert bei den Romanen `12 - …` vor `112 - …`, beim Cover `MX 12 …` vor `MX 112 …`. Reihenfolge: Wert beginnt mit dem Begriff, ein Wort beginnt damit, Begriff kommt vor, danach Katalogreihenfolge.
  - `search ignores case and umlauts`: `zueri` und `ZÜRI` finden `Züri`. Normalisierung wie in `NavigationSearch`: `Str::ascii(…, 'de')`, dann klein.
  - `search returns at most 20 hits and the full total`, leerer Begriff liefert keine Treffer.
  - `only searchable fields can be searched`: `lieblingsautor` und `email` ergeben 404.
- [ ] **Step 2:** Tests für das Formular schreiben:
  - `long lists are not part of the page`: Der gespeicherte Wert steht im Suchfeld, andere Romane und Figuren nicht im HTML. Autor, Zyklus und Hardcover bleiben `<select>`.
  - `the profile page stays below 500 KB`: 700 Romane, 5.400 Figuren, 3.900 Themen, 2.300 Schauplätze. HTML von `/user/profile` kleiner als 512.000 Byte.
  - Der vorhandene Test `only profile state is serialized` bleibt gültig: keine weiteren öffentlichen Eigenschaften. Die Prüfung beim Speichern (`Rule::in`) bleibt unverändert.
- [ ] **Step 3:** Vitest-Tests schreiben:
  - `keyboard selects a hit`: Pfeil runter, Eingabetaste. `aria-expanded`, `aria-activedescendant` und `aria-selected` stimmen. Die Eingabetaste schickt das Formular dabei nicht ab.
  - `text without a chosen hit falls back to the saved value`, `clearing the field clears the value`, `text equal to a hit selects it`, jeweils beim Verlassen des Feldes.
  - `escape closes the list and keeps the value`, ohne die Tour zu schließen (`preventDefault`).
  - `choosing a hit dispatches a bubbling change event`: Die Profil-Tour erkennt daran ungespeicherte Änderungen.
  - `late answers of an older term are dropped`
  - `status text`: „20 von 134 Treffern. Gib mehr Buchstaben ein.“, „Nichts gefunden.“, „Die Suche ist gerade nicht erreichbar.“
- [ ] **Step 4:** Ausführen – erwartet: Fehlschlag. Danach umsetzen, 250 ms Wartezeit beim Tippen. Das Eingabefeld behält die ID des Feldes, damit Beschriftung und Tour weiter darauf zeigen.
- [ ] **Step 5:** `profile-tour.spec.js` umstellen: Für Suchfelder tippen und den Treffer wählen, für die übrigen weiter `selectOption`. axe über das Formular laufen lassen. Alle Tests und `tests/Feature/UpdateSeriendatenTest.php` ausführen – erwartet: grün. Commit.

### Task 8: Kassenbuch in Seiten mit Suche (#940)

**Files:**
- Modify: `app/Livewire/KassenbuchIndex.php`, `app/Models/KassenbuchEntry.php`, `resources/views/livewire/kassenbuch-index.blade.php`
- Test: neu `tests/Feature/KassenbuchListenTest.php`, `tests/e2e/kassenbuch.spec.js`

**Interfaces – Produces:**
- `KassenbuchIndex` nutzt `WithPagination`. Öffentlich: `string $memberSearch = ''`, `string $entrySearch = ''`, `bool $onlyRequests = false`, alle ohne `#[Url]`
- `members()` und `kassenbuchEntries()` liefern `?LengthAwarePaginator` mit 25 Zeilen, Seitennamen `mitglieder` und `buchungen`
- `latestEntries(): ?Collection` mit den drei neuesten Buchungen für die Übersicht oben
- `KassenbuchEntry::scopeWithOpenRequest(Builder $query)`: Anfrage läuft oder Bearbeitung ist freigegeben

- [ ] **Step 1:** Tests schreiben:
  - `lists show 25 rows per page`: 30 Mitglieder und 30 Buchungen. Beide Listen blättern unabhängig voneinander.
  - `overdue members come first`: Die erste Seite beginnt mit fehlendem und ältestem Datum. Bei gleichem Datum entscheidet die ID, damit niemand doppelt oder gar nicht erscheint.
  - `member search covers name, first name, last name and email`, `entry search covers the description`. Jede Suche springt auf Seite 1 ihrer eigenen Liste.
  - `search terms never reach the url`
  - `approved corrections are reachable from any page`: 30 Buchungen, die älteste ist freigegeben. Mit `onlyRequests` ist sie auf Seite 1 samt Knopf „Bearbeiten“. Der Schalter nennt die Anzahl.
  - `the summary always shows the latest three entries`, auch bei Suche und auf Seite 2.
  - `a page beyond the end shows the last page`: 26 Mitglieder, Seite 2, danach passen nur noch 25. Die Liste ist nicht leer.
  - `saving a payment returns to the same page`: `KassenbuchController::updatePaymentStatus()` mit Referer `/kassenbuch?mitglieder=2` leitet dorthin zurück.
- [ ] **Step 2:** Ausführen – erwartet: Fehlschlag. Danach umsetzen. Blättern scrollt zu `#beitraege` beziehungsweise `#buchungen`. Leere Suche: „Kein Mitglied gefunden.“ und „Keine Buchung gefunden.“
- [ ] **Step 3:** E2E-Tests anpassen: Nach dem Speichern einer Zahlung das Mitglied über die Suche finden, weil es durch das neue Datum auf eine andere Seite rutschen kann. Alle `tests/Feature/Kassenbuch*Test.php` und `kassenbuch.spec.js` ausführen – erwartet: grün. Commit.

### Task 9: Belohnungsverwaltung (#940)

**Files:**
- Modify: `app/Livewire/BelohnungenAdmin.php`, `resources/views/livewire/belohnungen-admin.blade.php`
- Test: `tests/Feature/BelohnungenAdminTest.php`, `tests/e2e/dependency-ui.spec.js`

**Interfaces – Produces:** `rewardRows(): LengthAwarePaginator` (Seitenname `belohnungen`) für die Tabelle, `purchases(): LengthAwarePaginator` (Seitenname `freischaltungen`), je 25 Zeilen. `rewards()` bleibt vollständig, weil Filter und Kartenangebote sie brauchen.

- [ ] **Step 1:** Tests schreiben:
  - `only the active tab is rendered`: Im Reiter Belohnungen fehlt ein bekannter Download-Titel, nach dem Wechsel zu `downloads` ist er da und die Belohnungstabelle nicht. Alle Reiter samt Anzahl bleiben sichtbar.
  - `the tab in the url opens directly`: `?activeTab=statistics` zeigt die Statistik, ein unbekannter Wert zeigt „Belohnungen“.
  - `every purchase is reachable`: Der vorhandene Test mit 101 Freischaltungen erwartet statt 100 jetzt 25 Zeilen und `total() === 101`. Die älteste steht auf Seite 5.
  - `search, filter and sorting return to the first page`
- [ ] **Step 2:** Ausführen – erwartet: Fehlschlag. Danach umsetzen: `wire:model.live="activeTab"`, Inhalt jedes Reiters hinter `@if ($activeTab === …)`, Ladehinweis beim Wechsel. Eingaben in geöffneten Dialogen liegen außerhalb der Reiter und bleiben erhalten.
- [ ] **Step 3:** Testdatei, `dependency-ui.spec.js` und der Preisänderungs-Test in `feature-lifecycle.spec.js` ausführen – erwartet: grün. Commit.

### Task 10: Gesamtprüfung und Pull Request

- [ ] **Step 1:** Unabhängige Prüfungen gleichzeitig starten: `composer test` (in zwei Teilen, Kartentests getrennt), `npm run test`, `npm run test:deployment`, `composer test:types`, `composer test:rector`, `vendor/bin/pint --test`. Danach in Chromium: `maddraxiversum-states`, `feature-lifecycle`, `rezensionen`, `profile-tour`, `kassenbuch`, `dependency-ui`.
- [ ] **Step 2:** Größen vorher und nachher messen, komprimiert und unkomprimiert: `/maddraxiversum`, `/rezensionen`, `/user/profile`, `/kassenbuch`, `/belohnungen/admin`, dazu die Bilder in `/romantauschboerse`.
- [ ] **Step 3:** Im Browser ansehen, Handy- und Desktopbreite, hell und dunkel: Regionsplan mit gedrosselter Verbindung öffnen, Rückmeldungs-Link mit `?review=` auf eine Kartenposition, Rückkehr zur Karte nach einem Kauf, Ortssuche, Foto im Romantausch vergrößern, Profil nur per Tastatur ausfüllen, im Kassenbuch blättern und suchen.
- [ ] **Step 4:** Pull Request „Fix: Ladezeiten verkürzen“ mit `Closes #973`, `Closes #974`, `Closes #968`, `Closes #940`, den Messwerten und den Schritten aus dem nächsten Abschnitt.

---

## Nach dem Merge

1. Das Deployment auf die Testinstanz erzeugt fehlende Fassungen der Romantausch-Fotos selbst (`images:create-variants` läuft dort seit #961). Bis dahin erscheinen die Originale.
2. Kontrolle: `docker exec -u www-data maddrax-test-app php artisan images:create-variants --dry-run` meldet 0 fehlende Fassungen. Erst danach ein Release veröffentlichen.
3. Am Server ist nichts von Hand zu ändern. Nach einem Rollback funktioniert eine ältere Version sofort, übrige Fassungen stören nicht.

## Abdeckung der Akzeptanzkriterien

| Issue | Kriterium | Aufgabe |
|---|---|---|
| #973 | Vorschaubilder kleiner als 50 KB | 1 |
| #973 | Vergrößerung lädt eine große Fassung statt des Originals | 1 |
| #973 | Bereits hochgeladene Fotos sind berücksichtigt | 1, Befehl im Deployment |
| #973 | Beim Löschen verschwinden auch die Fassungen | 1 |
| #974 | HTML kleiner als 1 MB | 3 und 4 |
| #974 | Weitere Region kostet nur wenige KB | 3, je Region ein Eintrag in `data-region-plans` |
| #974 | Pläne, Ortssuche und direkte Links funktionieren wie bisher | 3, 4 und 10 |
| #968 | Logo kleiner als 40 KB, auf hochauflösenden Bildschirmen scharf | 5 |
| #940 | `/user/profile` und `/rezensionen` unter 500 KB HTML | 6 und 7 |
| #940 | Auswahl und Filter per Tastatur | 6 und 7 |
