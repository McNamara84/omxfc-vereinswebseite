# Kartenübersicht – Umsetzungsplan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Der Menüpunkt „Karten“ öffnet `/karten`, die Erdkarte liegt unter `/karten/erde` und zeigt den Stand 2557.

**Architecture:** `KartenController` liefert die Übersicht aus einer kurzen Liste von Karten. Die bisherigen Kartenrouten ziehen in eine Gruppe mit Präfix `karten/erde` und Namen `karten.erde.` um, eine Route leitet `/maddraxiversum/…` weiter.

**Tech Stack:** Laravel 13, Blade, Tailwind 4, Pest, Vitest, Playwright

**Spec:** [Entwurf](../specs/2027-01-02-karten-uebersicht-design.md)

## Global Constraints

- Titel wörtlich: „Die Erde im Jahr 2557“, „Der Mond im Jahr 2557“, „Der Mars im Jahr 2557“, „Novis im Jahr 2557“
- Mond, Mars und Novis tragen „Folgt“ und haben keinen Link
- Belohnungs-Slugs, Cache-Schlüssel und Klassennamen bleiben unverändert

## Review Focus

- Alter Link mit `?lat=…&lng=…&zoom=…`: öffnet dieselbe Stelle (Aufgabe 1)
- Alter Prüflink mit `?review=…`: behält den verschlüsselten Wert samt Sonderzeichen (Aufgabe 1)
- Kauf aus einem Tab, der vor dem Deployment geöffnet wurde: POST bleibt POST (Aufgabe 1)
- Mitglied ohne Grundzugang: sieht die Übersicht und den Preis (Aufgabe 2)
- Mitglied mit gekauftem „Maddraxiversum“: behält den Zugang nach der Umbenennung (Aufgabe 4)
- Rückkehr aus der Coellen-Chronik: „2557“ hebt Ereignis und Kanalebene auf (Aufgabe 3)

### Task 1: Adressen umziehen

**Files:** `routes/web.php`, `app/Services/WebsiteFeedback/MapFeedbackLink.php`, `app/Support/RewardCatalogue.php`, `resources/views/maddraxiversum/*`, `resources/views/layouts/member.blade.php`, Tests unter `tests/`

**Interfaces:** Produces `karten.erde.index` und `karten.erde.<bisheriger Name>`

- [ ] Test in `tests/Feature/KartenTest.php`: GET `/maddraxiversum/karte/ittalya/3/4/5?review=a%2Bb%3D` leitet mit 308 auf `/karten/erde/karte/ittalya/3/4/5?review=a%2Bb%3D` weiter, POST `/maddraxiversum/ortssuche/freischalten` ebenfalls mit 308
- [ ] Test schlägt fehl, Routen umziehen, feste Adressen und Routennamen ersetzen, Test besteht

### Task 2: Übersicht und Navigation

**Files:** `app/Http/Controllers/KartenController.php`, `resources/views/karten/index.blade.php`, `resources/css/karten.css`, `config/navigation.php`, `config/tours.php`, `app/Support/Navigation/NavigationBuilder.php`

**Interfaces:** Produces `karten.index`

- [ ] Test: Die Seite nennt alle vier Titel, verlinkt nur `karten.erde.index` und zeigt dreimal „Folgt“
- [ ] Test: Ohne Kauf steht dort der Preis des Grundzugangs, mit Kauf „Freigeschaltet“
- [ ] Test: Das Menü zeigt „Karten“ mit Ziel `/karten`, die Suche nach „MAPDRAX“ findet „Karten“
- [ ] Tests schlagen fehl, Seite und Navigation bauen, Tests bestehen

### Task 3: Kartenjahr 2557

**Files:** `resources/maps/maddraxiversum/**/*.json`, `tools/maps/*.json`, `resources/js/maddraxiversum-*.js`, `resources/css/maddraxiversum-*.css`, `resources/views/maddraxiversum/*`, `resources/views/components/einschlag/reward-details.blade.php`, `docs/maddraxiversum-*.md`

- [ ] Test: Kein `year`-Feld der Ortspläne steht auf `2556`, das Blackout-Ereignis in Coellen schon
- [ ] Playwright (Coellen in `feature-lifecycle.spec.js`): „2557“ in der Chronik hebt Ereignis und Kanalebene auf
- [ ] Standangaben ersetzen, datierte Ereignisse stehen lassen, Tests bestehen

### Task 4: Belohnung umbenennen

**Files:** `database/migrations/2027_01_02_120000_rename_maddraxiversum_reward.php`, `config/rewards.php`, `database/seeders/RewardSeeder.php`, `app/Livewire/BelohnungenIndex.php`, `app/Services/MaddraxiversumAccess.php`, `resources/views/livewire/rewards/*`

- [ ] Test: Nach der Migration heißt die Belohnung „Karte der Erde“, der frühere Kauf öffnet weiterhin `/karten/erde`
- [ ] Test: Zweimaliges Seeden legt keine zweite Belohnung an
- [ ] Tests schlagen fehl, Migration, Seeder und Texte anpassen, Tests bestehen

### Task 5: Prüfen

- [ ] `npm run test:vitest`, Pest für Karten, Navigation, Touren und Belohnungen, `pint --test`, PHPStan, Kartentests in Playwright
- [ ] `/karten` und `/karten/erde` im Browser auf Desktop- und Handybreite ansehen
