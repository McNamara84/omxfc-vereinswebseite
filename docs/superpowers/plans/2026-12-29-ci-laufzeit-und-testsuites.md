# CI-Laufzeit und Test-Suites – Umsetzungsplan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Pull-Request-Pflichtcheck in höchstens 15 Minuten, `main` einschließlich Test-Deployment in höchstens 30 Minuten, bei unveränderten Coverage-Untergrenzen.

**Architecture:** Zuerst die CI-Struktur (Auslöser, Checkout, Shards, Worker, Build), dann die Testinhalte. Jede Aufgabe ist ein eigener Pull Request gegen `main` mit Vorher-/Nachher-Messung aus `gh run view`.

**Tech Stack:** GitHub Actions, Pest 5 / ParaTest, Playwright, Vitest, Node-Tests in `tests/Node`, Docker Buildx.

**Spec:** `docs/superpowers/specs/2026-12-29-ci-laufzeit-und-testsuites-design.md`

## Global Constraints

- Coverage-Baselines in `tests/coverage-baselines/` werden nicht gesenkt.
- Keine Abschwächung von Image-Scans, Dependency Review, PHP-8.6-Gate, Mutation-Gates.
- WebKit bleibt in der CI ausgeschaltet; kein Runner- oder Plattformwechsel.
- Ändert sich ein Pflichtcheck-Name, folgt `.github/required-status-checks.json` im selben Pull Request; das Ruleset „Secure main“ stellt der Repository-Eigentümer um, bevor gemergt wird.
- Actions bleiben auf Commit-SHA fixiert; jeder `setup-php`-Schritt behält `update: 'true'` und den direkt folgenden Schritt `php tools/ci/verify-php86.php` (`tests/Node/php-runtime-workflows.test.mjs`).
- Commits und Pull Requests ohne Attributionszeilen.
- `README.md`, `tests/README.md` und `CLAUDE.md` werden in der Aufgabe mitgeführt, die das beschriebene Verhalten ändert.

## Review Focus

1. Eine nächtliche TIA-Baseline ist bis zu 24 Stunden alt: `composer test:tia` muss mit einer älteren Baseline weiter funktionieren (Pest führt geänderte Dateien dann breiter aus) – in Aufgabe 1 in der Doku festhalten, lokal einmal prüfen.
2. Sparse-Checkout lässt Kartendaten weg: Ein Test, der `resources/maps` liest, darf in einem solchen Job nicht still übersprungen werden – Aufgabe 3 legt fest, welche Jobs die Daten behalten, und ein Node-Test sichert die Liste.
3. Mehr Playwright-Worker auf einer SQLite-Datei: Tests, die globale Daten ändern (Einstellungen, Zähler, Queue), stören einander – Aufgabe 2 misst das mit zwei Shuffle-Läufen, bevor die Worker-Zahl steigt.
4. Mehr PHP-Shards: Die Coverage-Zusammenführung darf keinen Shard auslassen – Aufgabe 4 leitet die Dateiliste aus den heruntergeladenen Artefakten ab und bricht bei abweichender Anzahl ab.
5. Zusammengelegte Tests: Kein Dataset-Fall, keine Rolle, keine Seiteneffektprüfung geht verloren – Aufgabe 6 vergleicht die JUnit-Fallnamen vorher/nachher.

---

### Task 1: Test Impact Baseline vom Push lösen

**Files:**
- Modify: `.github/workflows/tia-baseline.yml` (Auslöser)
- Modify: `tests/Unit/TiaWorkflowCommandTest.php` (neuer Vertrag für die Auslöser)
- Modify: `README.md` (Zeilen um 1577 und 1852), `tests/README.md` (Abschnitt „Schnelle lokale Rückmeldung“)

- [ ] **Step 1:** In `tests/Unit/TiaWorkflowCommandTest.php` einen Test `tia baseline workflow runs nightly and on demand, never on push` ergänzen: Der `on:`-Block der Workflow-Datei enthält `schedule` mit `cron: '47 2 * * *'` und `workflow_dispatch`, aber weder `push` noch `pull_request`.
- [ ] **Step 2:** `vendor/bin/pest tests/Unit/TiaWorkflowCommandTest.php` – erwartet: der neue Test schlägt fehl.
- [ ] **Step 3:** In `tia-baseline.yml` `push` durch `schedule: - cron: '47 2 * * *'` ersetzen, `workflow_dispatch` behalten, `concurrency: group: tia-baseline, cancel-in-progress: true` ergänzen.
- [ ] **Step 4:** Pest-Datei erneut ausführen und `npm run test:deployment` – erwartet: beides grün.
- [ ] **Step 5:** Doku anpassen: Baseline entsteht nachts um 02:47 UTC und per Hand, nicht mehr je Push; lokale Läufe mit älterer Baseline bleiben gültig.
- [ ] **Step 6:** Commit.

### Task 2: Browser-Tests beschleunigen

**Files:**
- Modify: `playwright.config.js` (`playwrightWorkers`), `.github/workflows/playwright.yml`
- Modify bei geänderter Shard-Zahl: `.github/required-status-checks.json`, `README.md`

- [ ] **Step 1:** Messen: lokal im Docker-Stack `PLAYWRIGHT_WORKERS=2 npm run test:e2e:docker -- --project=chromium --shuffle=1` und `--shuffle=2`. Fehlschläge notieren, die mit `PLAYWRIGHT_WORKERS=1` und gleichem Seed bestehen.
- [ ] **Step 2 (Entscheidung):** Null solcher Fehlschläge → Weg A. Sonst Weg B; die störenden Tests werden in Aufgabe 6 als Kandidaten notiert, nicht hier umgebaut.
- [ ] **Step 3, Weg A:** In `playwright.yml` `PLAYWRIGHT_WORKERS: 2` als Job-Umgebung setzen; der PHP-Entwicklungsserver bekommt `PHP_CLI_SERVER_WORKERS=4` in `phpEnvironment`. Pflichtcheck-Namen bleiben.
- [ ] **Step 3, Weg B:** Matrix auf `include`-Einträge umstellen: Chromium 2 Shards, Firefox 3 Shards; Jobname `Browser Tests (${{ matrix.browser }}, shard ${{ matrix.shard }}/${{ matrix.total }})`. `tests/Node/required-status-checks.test.mjs` so erweitern, dass es `include`-Matrizen auflöst, und `.github/required-status-checks.json` anpassen.
- [ ] **Step 4:** `npm run test:deployment` grün; Pull Request öffnen, Laufzeit der Browser-Jobs mit dem Stand vom 29.12. (Firefox 24–26 min) vergleichen. Ziel: kein Browser-Job über 14 Minuten.
- [ ] **Step 5:** Commit.

### Task 3: Checkout verschlanken

Befund: `resources/maps` ist mit 4,3 GB versioniert und macht den Checkout aus. Gelesen wird es von `app/Support`, `app/Http`, 25 Dateien in `tests/Feature`, 10 in `tests/Vitest`, einer in `tests/e2e` und `tools/maps`.

**Files:**
- Create: `.github/actions/checkout/action.yml` (Composite: `actions/checkout` mit Eingabe `maps: 'true' | 'false'`; bei `false` `sparse-checkout` im Nicht-Cone-Modus mit `/*` und `!/resources/maps/`)
- Create: `tests/Node/sparse-checkout.test.mjs`
- Modify: alle Workflows unter `.github/workflows/`

- [ ] **Step 1:** `tests/Node/sparse-checkout.test.mjs`: Jeder Job, der Pest über `tests/Feature`, Vitest, Playwright, `npm run build` oder einen Docker-Build ausführt, checkt mit Karten aus; `pest_quality` nur dann ohne Karten, wenn die Gruppe `ohne-coverage` sie nicht liest (per `grep` prüfen, sonst mit Karten). Ohne Karten erlaubt: `coverage`, `js-coverage`, `deploy` (nur Skripte), `ci.yml`, `dependency-review.yml`, die beiden MariaDB-Parallelzugriffsjobs und `mutation.yml` – jeweils vorher per `grep` auf `resources/maps`/`resource_path('maps` in den dort ausgeführten Tests bestätigen.
- [ ] **Step 2:** Test ausführen – erwartet: fehlgeschlagen.
- [ ] **Step 3:** Composite-Action anlegen (da eine lokale Action erst nach einem Checkout verfügbar ist, stattdessen die `sparse-checkout`-Parameter direkt am `actions/checkout`-Schritt setzen, falls GitHub die lokale Action nicht auflösen kann) und Workflows umstellen.
- [ ] **Step 4:** `npm run test:deployment` grün; im Pull Request die Checkout-Dauer der umgestellten Jobs prüfen (Ziel: unter 15 s).
- [ ] **Step 5:** Für Jobs, die Karten brauchen, messen, ob `actions/cache` auf `resources/maps` (Schlüssel: Tree-Hash des Verzeichnisses aus `git ls-tree`) schneller ist als der Checkout; nur bei mindestens 30 s Gewinn übernehmen.
- [ ] **Step 6:** Commit.

### Task 4: PHP-Tests auf mehr Shards verteilen

Befund: `tests/.pest/shards.json` ist versioniert, aber veraltet – Pest meldet in der CI „out of date“ (221 von 453 Dateien in Shard 1).

**Files:**
- Modify: `tests/.pest/shards.json`
- Modify: `.github/workflows/phpunit.yml` (Matrix, Coverage-Merge), `.github/required-status-checks.json`, `tests/Unit/TiaWorkflowCommandTest.php` falls betroffen, `tests/README.md`, `README.md`

- [ ] **Step 1:** Im schnellen Testcontainer `vendor/bin/pest --parallel --exclude-group=ohne-coverage --update-shards` ausführen und `tests/.pest/shards.json` erneuern.
- [ ] **Step 2:** Die zehn längsten Dateien aus `shards.json` auflisten. Dateien über 60 s nach Themen in zwei Dateien teilen (Fixtures über die vorhandenen `*TestFixtures.php`), `tests/pest-migration-map.json` und `npm run test:inventory` mitführen.
- [ ] **Step 3:** Matrix `shard: [1, 2, 3, 4]`, Jobname `PHP Tests (shard N/4)`, `--shard=N/4`. Im Job `coverage` die Eingabedateien per Glob `coverage/shards/php-*.php` übergeben und mit `test "$(ls coverage/shards/php-*.php | wc -l)" = 4` absichern.
- [ ] **Step 4:** `.github/required-status-checks.json` auf vier Shard-Namen umstellen; `npm run test:deployment` und `vendor/bin/pest tests/Unit` grün.
- [ ] **Step 5:** Pull Request: kein PHP-Shard über 10 Minuten; `PHP Coverage` meldet dieselbe Abdeckung wie `main`.
- [ ] **Step 6:** Commit.

### Task 5: Deployment-Build beschleunigen

Befund: Build 667 s mit `no-cache: true`, Scan 544 s, Checkout 189 s. `no-cache` ist eine bewusste Sicherheitsentscheidung (aktuelle OS-Pakete) und bleibt.

**Files:**
- Modify: `.github/workflows/deploy.yml`, ggf. `Dockerfile`, `.dockerignore`

- [ ] **Step 1:** Messen: `docker buildx build --target production --progress=plain` lokal, Zeiten je Stage notieren; Größe des Build-Kontexts und des fertigen Images (Karten enthalten?).
- [ ] **Step 2:** Die vier Images (Typesense, Nginx, MariaDB, Anwendung) in eine Matrix oder parallele Jobs aufteilen, damit sie nicht nacheinander gebaut und gescannt werden; die Ausgaben `*-image` bleiben unter denselben Namen für `deploy` verfügbar.
- [ ] **Step 3:** Nur wenn Step 1 zeigt, dass eine Stage ohne Sicherheitsbezug (Composer-/npm-Abhängigkeiten) dominiert: für genau diese Stage einen `--mount=type=cache` ergänzen. Kein Layer-Cache für Stages mit Paketaktualisierungen.
- [ ] **Step 4:** `npm run test:deployment` grün (u. a. `release-checks.test.mjs`); nach dem Merge Laufzeit „Build and Scan“ prüfen. Ziel: unter 18 Minuten.
- [ ] **Step 5:** Commit.

### Task 6: Langsame und doppelte Tests überarbeiten

**Files:** nach Messung; je Fachbereich ein eigener Pull Request.

- [ ] **Step 1:** JUnit-Berichte der Shards (`php-coverage-shard-*`) und den Playwright-Bericht eines `main`-Laufs herunterladen; je Suite die 30 langsamsten Fälle und Dateien nach `docs/measurements/2026-12-test-laufzeiten.md` schreiben.
- [ ] **Step 2:** Vor jeder Änderung die Fallnamen der betroffenen Datei sichern (`vendor/bin/pest <Datei> --log-junit`), nachher vergleichen: jeder frühere Fall existiert weiter oder steht als benannter Dataset-Fall in `tests/pest-migration-map.json`.
- [ ] **Step 3:** PHP: teure Vorbereitung je Datei einmal aufbauen, Wiederholungen in benannte Datasets überführen, reine Fachregeln ohne Datenbank nach `tests/Unit` verschieben.
- [ ] **Step 4:** Browser: Prüfungen, die ein Feature- oder Vitest-Test inhaltsgleich abdeckt, aus dem Playwright-Test entfernen; eigenständige Browser-Verträge (Fokus, Tastatur, axe, Layout) bleiben.
- [ ] **Step 5:** Coverage-Prüfung (`check-coverage.mjs` gegen alle drei PHP-Baselines und `javascript.json`) grün; sonst Test nachziehen.
- [ ] **Step 6:** Commit je Fachbereich.
