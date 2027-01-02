# OMFXC Vereinswebseite

![Laravel 13](https://img.shields.io/badge/laravel-13-red?logo=laravel&style=flat)
![PHP 8.6](https://img.shields.io/badge/php-8.6-blue?logo=php)
![Node 26](https://img.shields.io/badge/node-26-5FA04E?logo=node.js&logoColor=white)
![JS Coverage](https://raw.githubusercontent.com/McNamara84/omxfc-vereinswebseite/image-data/js-coverage.svg)
![PHP Coverage](https://raw.githubusercontent.com/McNamara84/omxfc-vereinswebseite/image-data/php-coverage.svg)
[![License](https://img.shields.io/badge/license-GPLv3-green)](LICENSE)
[![E2E Tests](https://github.com/McNamara84/omxfc-vereinswebseite/actions/workflows/playwright.yml/badge.svg)](https://github.com/McNamara84/omxfc-vereinswebseite/actions/workflows/playwright.yml)

Offizielle Laravel-13-Anwendung für die Vereinswebseite des **Offizieller MADDRAX Fanclub (OMFXC)**. Das Projekt kombiniert eine moderne, barrierearme Oberfläche auf Basis von Tailwind CSS, Alpine.js und Livewire mit einem umfassenden Funktionsumfang für Mitgliederverwaltung, Vereinskommunikation und Content-Pflege.

## Inhaltsverzeichnis

- [OMFXC Vereinswebseite](#omfxc-vereinswebseite)
  - [Inhaltsverzeichnis](#inhaltsverzeichnis)
  - [Hauptfunktionen](#hauptfunktionen)
  - [Technologie-Stack](#technologie-stack)
  - [Profilpflege-Tour und einmalige Baxx](#profilpflege-tour-und-einmalige-baxx)
  - [Navigation und Menüsuche](#navigation-und-menüsuche)
  - [Voraussetzungen](#voraussetzungen)
  - [Lokale Entwicklung](#lokale-entwicklung)
    - [Docker Compose Dev-Stack (empfohlen)](#docker-compose-dev-stack-empfohlen)
    - [Klassische Host-Entwicklung (optional)](#klassische-host-entwicklung-optional)
    - [Entwicklungsumgebung starten](#entwicklungsumgebung-starten)
    - [Datenbank seeden](#datenbank-seeden)
  - [Maddrax-Charakter-Editor und Regelquellen](#maddrax-charakter-editor-und-regelquellen)
  - [Baxx-Pakete verwalten](#baxx-pakete-verwalten)
  - [Maddraxikon-Baxx-Regeln verwalten](#maddraxikon-baxx-regeln-verwalten)
  - [Maddraxikon-Monatskarte](#maddraxikon-monatskarte)
  - [Maddraxikon-Bewertungen in Rezensionen](#maddraxikon-bewertungen-in-rezensionen)
  - [Cover-Bewertungen](#cover-bewertungen)
  - [Maddrax-Bildersuche](#maddrax-bildersuche)
  - [Maddrax-Fantreffen 2026 Event-System](#maddrax-fantreffen-2026-event-system)
    - [Funktionen](#funktionen)
    - [Konfiguration](#konfiguration)
    - [Preisstruktur](#preisstruktur)
    - [Zugriffskontrolle](#zugriffskontrolle)
  - [Abhängigkeiten und Supply-Chain-Prüfungen](#abhängigkeiten-und-supply-chain-prüfungen)
  - [Verbindliche PHP-8.6-Prüfung](#verbindliche-php-86-prüfung)
  - [Tests \& Qualitätssicherung](#tests--qualitätssicherung)
  - [Deployment](#deployment)
  - [Nützliche Artisan-Befehle](#nützliche-artisan-befehle)
    - [Sitemap erzeugen](#sitemap-erzeugen)
    - [Scheduler in Produktion](#scheduler-in-produktion)
  - [Support](#support)

## Hauptfunktionen

- **Öffentliche Vereinsseiten** für Chronik, Termine, Ehrenmitglieder, Satzung und Spendenkampagnen.
- **Online-Mitgliedsantrag** inkl. automatisierter Bestätigungs- und Freigabeprozesse.
- **Event-Management:** Maddrax-Fantreffen 2026 Anmeldesystem mit PayPal-Integration, T-Shirt-Bestellung und Admin-Dashboard für Vorstand/Kassenwart.
- **Mitgliederbereich** mit Dashboard, Aufgabenverwaltung, Newslettern, Belohnungen und Audiobereich.
- **Interaktive Mitgliederkarte** (Leaflet + MarkerCluster) mit aktualisiertem Cache via Scheduler.
- **Arbeitsgruppen-Management** mit Rollen, Teamverwaltung und CSV-Export der Mitgliederlisten.
- **Maddrax-Charakter-Editor** mit wählbaren Regelquellen, gespeicherten Charakteren und PDF-Bögen.
- **Meeting- und Kassenbuchmodule** zur Organisation von Vereinstreffen und Finanzverwaltung.
- **Maddraxiversum-Minispiele** und weitere Community-Features (Cover-Bewertungen, Rezensionen, Romantausch, Hörbücher).
- **Karten** unter `/karten` mit der Erde im Jahr 2557. Mond, Mars und Novis sind dort angekündigt.
- **Maddraxiversum-Weltkarte** unter `/karten/erde` mit [einzeln freischaltbaren Ländern](docs/maddraxiversum-laender.md), [Regeln für Beschriftungen und Kartennebel](docs/plans/maddraxiversum-beschriftungen-2556.md), [Relief und Gebirgen der Erde 2557](docs/maddraxiversum-gebirge.md), [Orten und Bunkern](docs/maddraxiversum-orte.md), einer [Ortssuche für 50 Baxx](docs/maddraxiversum-orte.md#ortssuche) und den Detailkarten von [Doyzland](docs/plans/maddraxiversum-doyzland-2556.md), [Beljeq](docs/plans/maddraxiversum-beljeq-2556.md), [Fraace](docs/plans/maddraxiversum-fraace-2556.md), [Britana](docs/plans/maddraxiversum-britana-2556.md), der [Alanta-See mit Inseln und Hydritenorten](docs/plans/maddraxiversum-alanta-see-2556.md), [Sveedi mit den Dreizehn Inseln](docs/plans/maddraxiversum-sveedi-2556.md), [Thul’Izela](docs/plans/maddraxiversum-thul-izela-2556.md), [New York](docs/plans/maddraxiversum-new-york-2556.md), [New Jersey](docs/plans/maddraxiversum-new-jersey-2556.md), [Sylvaania](docs/plans/maddraxiversum-sylvaania-2556.md), dem [Nordmeer mit Tromsoy, den neun Nebelinseln und Torkur](docs/plans/maddraxiversum-nordmeer-2556.md), der [Pazifa-See mit Hawaii, Galapagos und Sub’Sisco](docs/plans/maddraxiversum-pazifa-2556.md) und der [Midaa-See mit Südpolarmeer und Schelfland](docs/plans/maddraxiversum-midaa-2556.md).
- **[Reiserouten von Matt und Aruula](docs/maddraxiversum-reiserouten.md)** mit Romanliste, Etappen und Transportmitteln (MX 1–99). Euree gehört zum Grundzugang. Meeraka, Expedition und Kratersee lassen sich für jeweils 10 Baxx auf der Karte oder unter Belohnungen freischalten.

## Technologie-Stack

- **Backend:** Laravel 13, Jetstream, Sanctum, Scout mit Typesense, Livewire 4, maryUI 2.9 sowie Spatie PDF (Dompdf) & Sitemap.
- **Frontend:** Tailwind CSS, Alpine.js, Vite, Chart.js, Leaflet sowie lokal gebündelte Figtree- und Space-Grotesk-Schriften.
- **Testing:** PHPUnit 13, Vitest 5, Playwright inkl. axe-core für Accessibility-Regressionen.
- **Tooling & DevOps:** Laravel Pint, Dockerfile mit Production- und Development-Target, docker-compose.dev.yml für den lokalen Stack.

Die Baxx-Quellen teilen Regelauswahl, Darstellung, Fortschritt und Buchungen über
`app/Services/Baxx`. Challenge-Einstiege verwenden `TodoWorkflow`; Rezensionen,
Missionsabschlüsse und Fanfiction-Veröffentlichungen besitzen gemeinsame atomare
Aktionen. Quellspezifische Zählweisen, Wallets und Auditdaten bleiben in ihren
jeweiligen Services.

Die Romantauschbörse verwendet für Einzelangebote, Gesuche, Stapel und
Tauschabschlüsse gemeinsame Workflows unter `app/Actions/Romantausch`.
Livewire und die bisherigen HTTP-Routen teilen Validierung, Zustandsprüfungen,
Transaktionen und Foto-Cleanup. Manuelle Abschlüsse sind Admin/Vorstand im
Mitglieder-Team vorbehalten; wiederholte Abschlüsse vergeben keine zusätzlichen
Baxx.

Rollen und Mitgliedschaften werden über `app/Services/Memberships` aufgelöst.
Lesende Requests verwenden bereits gelesene Mitgliedschaftsdaten erneut;
Schreibrequests, Livewire-Updates und Transaktionen lesen frisch. Die bisherigen
Methoden in `User`, `Team` und `UserRoleService` bleiben erhalten. Pivot- und
Modellereignisse verwerfen betroffene Lesedaten und geladene Teamrelationen.
Direkte SQL-Änderungen außerhalb dieser Ereignisse müssen den Kontext ausdrücklich
invalidieren.

Karten, Charts, RPG und 3D laden über `resources/js/features/index.js` erst bei
passendem DOM-Bedarf. Neue Features registrieren dort `selector`, `load` und
`mount`; `mount` gibt eine Cleanup-Funktion zurück und berücksichtigt bei
asynchroner Arbeit das Abbruchsignal. Alpine-Formulare verwenden
`<x-lazy-feature>` als geschützten Ladebereich. `npm run build` prüft den initialen
Importgraph einschließlich Sourcemaps auf versehentlich mitgeladene schwere
Module. Vergleichbare Browsermessungen lassen sich mit
`npm run test:e2e:benchmark -- tests/e2e/feature-performance.benchmark.js` ausführen.

## Profilpflege-Tour und einmalige Baxx

Die Tour **Profil pflegen** lädt Mitglieder zum Ausfüllen aller elf Serienangaben
ein, einschließlich **Lieblingsmutation** als Textfeld. Die Einladung kündigt
einmalig **5 Baxx** an und bietet **Tour starten** und **Später**. Vorhandene Angaben
zählen mit; persönliche Daten und Sicherheitsoptionen müssen nicht geändert werden.
Teilprofile bleiben speicherbar. Bei fehlenden Serienangaben bleibt die Tour offen
und zeigt die betreffenden Felder. Unter **Profil & Einstellungen → Touren &
Hilfestart** lässt sie sich fortsetzen oder erneut starten.

Beim Deployment weist eine Datenmigration die neue Version 3 allen aktiven
Mitgliedern des Mitglieder-Teams außer Anwärtern zu. Alte Tour-Abschlüsse schließen
die Belohnung nicht aus. Die bestehende Zuweisung bei späterer Mitgliederfreischaltung
bleibt erhalten. Wiederholte Deployments setzen den Fortschritt nicht zurück.

Die Gutschrift erfolgt ausschließlich beim erfolgreichen Tour-Abschluss nach
Prüfung der gespeicherten Angaben. `tour_reward_grants` hält den einmaligen
Vergabenachweis unabhängig von Tour-Version, Neustarts und administrativer
Neuzuweisung fest. Abschluss, Nachweis und Buchung im Mitglieder-Team werden in
einer gemeinsamen Transaktion gespeichert. Ein Rückbau darf vorhandene
Vergabenachweise nicht entfernen; die Schema-Migration blockiert ihr `down()`,
solange Vergaben existieren. Bei Rollbacks müssen Nachweise und Baxx-Buchungen
gemeinsam erhalten bleiben.

Gezielte Prüfungen: `ProfileTourCompletionTest`, `ProfileTourRolloutMigrationTest`,
`SeriesProfileTest`, die Tour- und Profil-Regressionstests, die Vitest-Datei
`tests/Vitest/profile-tour.test.js` sowie `tests/e2e/profile-tour.spec.js`.
`ProfileTourMariaDbConcurrencyTest` ist in `phpunit.mariadb.xml` eingebunden und
prüft parallele Abschlüsse sowie Konflikte mit Neustart, Profiländerung und
Mitgliedschaftsentzug auf einer isolierten MariaDB-Testdatenbank.

Nach dem Deployment die ausgeführten Migrationen und die Version-3-Zuweisungen
mit der Anzahl berechtigter Mitglieder abgleichen. Die Migration selbst darf
keine Gutschriften erzeugen. Einladung, vollständigen Abschluss und Wiederholung
auf Staging mit Testkonten auf Desktop und Mobilgeräten prüfen; danach müssen
genau ein Vergabenachweis und eine Buchung über 5 Baxx pro Testkonto vorliegen.

## Navigation und Menüsuche

„Einschlag“ ist das einzige Design der Vereinswebsite. Öffentliche Seiten, Zugang, Kommandozentrale, Karten und Verwaltung verwenden dieselben lokalen Schriften und Farben. Einstellungen für ein helles oder dunkles Systemdesign ändern die Oberfläche nicht. Mit reduzierter Bewegung bleibt die Jahreszahl auf der Startseite bei 2557.

Der Mitgliederbereich gliedert sich in **Community**, **Lesen & Entdecken**, **Termine & Treffen**, **Projekte & Mitmachen** und **Verein**. Verwaltungs- und AG-Funktionen erscheinen entsprechend den bestehenden Berechtigungen. „Challenges & Baxx“ ersetzt die bisherige Navigationsbezeichnung „Baxx verdienen“.

Menü, Menüsuche und freigeschaltete Direktziele berücksichtigen die Mitgliedschaft, das aktuelle Team und die bestehenden Rollenrechte. Bereits freigeschaltete Mitglieder behalten ihre Navigation auch ohne gespeicherten E-Mail-Bestätigungszeitpunkt. Eine allgemeine Bestätigungspflicht gilt dabei wie beim Seitenzugriff nur für ein User-Modell, das Laravels `MustVerifyEmail`-Vertrag implementiert; gesonderte Freischaltregeln einzelner Funktionen bleiben bestehen.

Auf öffentlichen Seiten bleibt die öffentliche Navigation auch nach der Anmeldung erhalten. **Zurück zum Mitgliederbereich** und **Zur öffentlichen Website** wechseln zwischen den Bereichen. `/?ansicht=oeffentlich` öffnet die öffentliche Startseite. `/` führt berechtigte Mitglieder zur Kommandozentrale.

Die **Suche** in der Kopfleiste öffnet sich auch mit **Strg+K** beziehungsweise **Cmd+K**. Sie findet freigegebene Menüziele ab zwei Zeichen, einschließlich bisheriger Begriffe wie „Baxx verdienen“ und „Meetings“. Sie durchsucht keine Dokumente oder personenbezogenen Datensätze. Escape schließt den Dialog und gibt den Tastaturfokus zurück. Ein Sprunglink **Zum Hauptinhalt** überspringt die Navigation.

Die Definitionen und Suchsynonyme stehen in `config/navigation.php`. `NavigationContext` bestimmt Zugangs- und Umfragekontext, `NavigationBuilder` filtert die Einträge und markiert aktuelle Bereiche, `NavigationSearch` durchsucht die freigegebenen Ziele. Der maryUI-Endpunkt `/mary/spotlight` wendet diese Filter auch bei direkten HTTP-Anfragen an.

Nach dem Login zeigt die **Kommandozentrale** unter `/dashboard` die offenen Aufgaben, Neuigkeiten, Termine, Umfragen und das verfügbare Baxx-Guthaben. Die Mitglieder wählen selbst, welche Belohnungen sie freischalten. Die Menüsuche versteht auch „Dashboard“, „MAPDRAX“ und „Maddraxiversum“. Mitgliederliste, Mitgliederkarte und Karten haben jeweils eigene Ziele und Zugriffsprüfungen.

Unter `/verwaltung` sehen Berechtigte ihre Aufgaben und Werkzeuge. Die Vereinsrolle bestimmt die Antragsprüfung. Die aktive Arbeitsgruppe und ihre Leitung bestimmen unter anderem die Werkzeuge der Spielleitung. `PageNavigation` ergänzt Brotkrumen und Seitentitel.

Die gemeinsamen UI-Bausteine verwenden kompakte Seitenköpfe und Panels. Der Mitgliedsantrag bietet verlinkte Fehlermeldungen, Rezensionen schützen ungespeicherte Eingaben beim Verlassen. „Übernahme zurückgeben“ unterscheidet sich von „Abschluss bestätigen und Baxx vergeben“. Die Startseitengalerie wechselt ausschließlich auf Nutzeraktion.

Der [Umsetzungsplan](docs/plans/redesign-umsetzungsplan.md) und die [Abnahme mit Vergleichsbildern](docs/UX-Screenshots/einschlag/README.md) dokumentieren die Umsetzung und die offenen Prüfungen vor dem Release. Playwright lädt mit `UxPreviewSeeder` fiktive Konten für Admin, Vorstand, Kassenwart und Mitglied. Die Bilder entstehen ausschließlich in der lokalen Testumgebung.

Die wichtigsten Tests für Navigation und Formulare lassen sich gezielt ausführen.

```powershell
npm run test:vitest -- tests/Vitest/ux.test.js tests/Vitest/dashboard-accessibility.test.js
npm run docker:dev:test:php -- --filter='UxNavigationTest|Navigation|Dashboard|MitgliedWerden|UpdatePassword|Rezension|Todo'
npm run test:e2e:docker -- tests/e2e/ux-roles.spec.js tests/e2e/ux-workflows.spec.js tests/e2e/ux-pages.spec.js tests/e2e/mitglied-werden.spec.js --project=chromium
```

## Voraussetzungen

| Komponente       | Version / Hinweis                                      |
|------------------|---------------------------------------------------------|
| Docker Engine mit Compose v2 | Unter Windows direkt in einer WSL-2-Distribution wie Ubuntu |
| PHP              | 8.6.0 oder neuer innerhalb der stabilen 8.6-Reihe, inklusive Extensions: `uri`, `zip`, `pdo_mysql`, `pdo_sqlite`, `mbstring`, `bcmath`, `gd`, `pcntl` |
| Composer         | 2.11.4, nur für klassische Host-Entwicklung nötig        |
| Node.js & npm    | Node 26.x (`.node-version`) und npm 12.2.3 (`packageManager`) für die npm-Skripte und die klassische Host-Entwicklung |
| Datenbank        | MariaDB / MySQL für Runtime, SQLite für schnelle Standardtests |

> **Empfehlung:** Nutze lokal den produktionsnahen Docker-Stack aus `docker-compose.dev.yml`. Die klassische Host-Entwicklung bleibt als Fallback erhalten.

## Lokale Entwicklung

Für neue Entwickler ist der Docker-Compose-Dev-Stack der Standard-Onboarding-Pfad. Die klassische Host-Entwicklung bleibt nur als Fallback für Spezialfälle erhalten.

### Docker Compose Dev-Stack (empfohlen)

**Windows mit WSL 2**

Klone das Repository im Linux-Dateisystem und öffne es im Ubuntu-Terminal
mit der VS-Code-Erweiterung *WSL*. Prüfe dabei, ob `docker version` sowohl den
Client als auch den Server anzeigt. Docker Desktop wird dafür nicht benötigt.

```bash
cd ~/src/omxfc-vereinswebseite
docker version
docker compose version
code .
```

Die Statusleiste von VS Code sollte den Namen der Distribution anzeigen,
etwa `WSL: Ubuntu-26.04`. Beim Öffnen über den Windows-Netzwerkpfad kann
das Terminal trotz der Dateien in Ubuntu noch in PowerShell laufen.

**Ersteinrichtung**

1. Wechsle im Terminal in das geklonte Repository.
2. Lege die lokale Konfiguration mit `cp .env.docker.dev.example .env.docker.dev.local`
   an. Bei einer bestehenden Konfiguration behalte die Datei und ihren App-Schlüssel.
3. Ersetze den Platzhalter `DOCKER_DEV_APP_KEY=base64:CHANGE_ME` in
   `.env.docker.dev.local` durch einen Schlüssel aus `npm run docker:dev:key:generate`.
   Hinterlege externe Test- oder Sandbox-Zugangsdaten nur in dieser lokalen Datei.
4. Bei einem abweichenden `DOCKER_DEV_APP_PORT` wie `8081` setze
   `DOCKER_DEV_APP_URL` und `DOCKER_DEV_ASSET_URL` auf `http://localhost:8081`.
   Verwende beim direkten Zugriff über `localhost` den Wert
   `DOCKER_DEV_TRUSTED_PROXIES=127.0.0.1`, damit Weiterleitungen den Port behalten.
   Im Linux-Dateisystem erkennt Vite Änderungen direkt mit
   `DOCKER_DEV_VITE_USE_POLLING=0` und `DOCKER_DEV_CHOKIDAR_USEPOLLING=0`.
5. Baue und starte den Stack mit `npm run docker:dev:up`.

Die Standardadressen sind `http://localhost:8080` für die App und
`http://localhost:5173` für Vite. MariaDB ist unter `127.0.0.1:3307`
und Typesense unter `127.0.0.1:8108` erreichbar.

**Täglicher Start**

Mit vorhandenen Images genügt ein Start ohne erneuten Build. Der zweite Befehl
zeigt den Status und die tatsächlich belegten Ports.

```bash
docker compose --env-file .env.docker.dev.local -f docker-compose.dev.yml up -d
docker compose --env-file .env.docker.dev.local -f docker-compose.dev.yml ps --all
```

Für PHP-Tests muss das Vite-Manifest vorliegen. Baue die Assets vor dem ersten
Testlauf und nach Änderungen an den Frontend-Einstiegspunkten. Die Tests verwenden
einen eigenen Blade-Cache, damit der Webserver seine Vorlagen selbst aktualisieren kann.

```bash
docker compose --env-file .env.docker.dev.local -f docker-compose.dev.yml exec -T vite npm run build
npm run docker:dev:test:php -- --filter=Belohnungen
```

Die App-Container warten auf MariaDB, führen standardmäßig Migrationen aus und starten danach PHP-FPM, Queue-Worker und Vite. Das Verhalten lässt sich über `DOCKER_DEV_AUTO_MIGRATE` in `.env.docker.dev.local` steuern. Bleibt `DOCKER_DEV_APP_KEY` auf `base64:CHANGE_ME` oder leer, brechen App- und Queue-Container bewusst früh mit einer klaren Fehlermeldung ab.

### Klassische Host-Entwicklung (optional)

1. PHP- und Node-Abhängigkeiten installieren:
   ```bash
  composer install
  npm ci
   ```

  npm 12 blockiert Abhängigkeits-Installationsskripte standardmäßig. Die
  einzige Freigabe unter `allowScripts` gilt versionsgenau für
  `fsevents@2.3.3`, dessen natives Installationsskript Vite auf macOS benötigt.
  Ein normales `npm ci` erzwingt die Allowlist und schlägt dank
  `strict-allow-scripts=true` bei neuen ungeprüften Skripten fehl;
  `npm install-scripts ls` dient nur als zusätzliche Inventarliste. Datei-,
  Verzeichnis-, Git- und Remote-Abhängigkeiten sind über `.npmrc` gesperrt.
  `engine-strict=true` verhindert Installationen mit einer abweichenden Node-
  oder npm-Version, die diese Sicherheitsregeln möglicherweise nicht unterstützt.
  Puppeteer/Chromium wird nicht mehr benötigt, da PDF-Exporte ausschließlich
  über Dompdf laufen.

2. Beispiel-Environment kopieren und Applikationsschlüssel erzeugen:
   ```bash
  cp .env.example .env
  php artisan key:generate
   ```
3. Datenbankzugang in `.env` anpassen (z. B. `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
4. Datenbankmigrationen ausführen:
  ```bash
  php artisan migrate
  ```
5. Assets für Produktion kompilieren (optional, Vite-Dev-Server reicht lokal):
  ```bash
  npm run build
  ```

### Entwicklungsumgebung starten

- **Docker-Stack starten / stoppen:**
  ```bash
  npm run docker:dev:up
  npm run docker:dev:down
  ```
- **Docker-Logs folgen:**
  ```bash
  npm run docker:dev:logs
  ```
- **Host-Workflow separat:**
  ```bash
  php artisan serve
  npm run dev
  ```
- **Host-Workflow kombiniert:**
  ```bash
  composer run dev
  ```

Der Host-Workflow startet wie bisher den PHP-Entwicklungsserver, einen `queue:work`-Prozess sowie den Vite-Dev-Server parallel. Für produktionsnahe Entwicklung ist aber der Docker-Stack die Standardempfehlung.

### Datenbank seeden

Für Demodaten stehen Seeder im Ordner `database/seeders` zur Verfügung. Sie lassen sich einzeln oder gesammelt ausführen:

```bash
php artisan db:seed --class=DefaultAdminAndTeamSeeder
php artisan db:seed --class=TodoCategorySeeder
php artisan db:seed
```

Spezielle Seeder wie `TodoPlaywrightSeeder` und `FantreffenPlaywrightSeeder` bereiten End-to-End-Tests vor und sollten nur in Testumgebungen ausgeführt werden.

## Maddrax-Charakter-Editor und Regelquellen

Unter `/rpg/char-editor` ist die **1. Erweiterung von Stefan Küppers** für neue
Charaktere standardmäßig aktiviert. Sie ergänzt Agarther, Marsianer und Morlocks,
die Kultur „Marsianische Städter“ sowie die Ausbildungen Gladiator und Priester.
Die Auswahl gilt pro Charakter. Basisregelwerk und Erweiterung sind in der
Rassen-, Kultur- und Ausbildungsauswahl sowie in den Zusammenfassungen beschriftet.

Die Erweiterung lässt sich unter „Regelquellen“ abschalten. Werden bereits Inhalte
daraus verwendet, nennt der Editor die betroffenen Auswahlen und erhält alle
Eingaben. Über „Charakterdaten ändern“ lassen sich Rasse und Kultur erneut wählen.
Nach dem Wechsel oder Entfernen der betroffenen Inhalte ist das Abschalten möglich.

Aktive Quellen werden mit Kennung, Namen, Autor und Version im Charakter gespeichert
und beim PDF-Export angegeben. Ältere Charaktere ohne Quellenangaben verwenden das
Basisregelwerk. Die Kulturzuordnungen, Regelboni und der Nachrichtentwurf für Stefan
stehen im [Implementierungsplan](docs/RPG-Regelwerk/Implementierungsplan-1-Erweiterung.md).

Der PDF-Hauptbogen bleibt auf einer A4-Seite. Rechts steht die Kurzbeschreibung
unter dem Porträt; ohne Porträt nutzt sie den gesamten Kasten. Die Ausgabe wählt
die größte passende Schriftstufe aus 7,6 / 7,2 / 6,7 / 6,5 pt und kürzt verbleibenden
Überlauf mit „…“. Der vollständige Beschreibungstext bleibt gespeichert.
Vorteile, Nachteile, Ausbildung und Beruf dürfen links mehrzeilig umbrechen.
Bei langen Angaben werden zuerst leere Schreibzeilen der Waffen- und
Rüstungstabellen für zusätzlichen Platz genutzt. Ist das Seitenbudget auch bei
der Mindestschrift ausgeschöpft, werden überlange Angaben ebenfalls sichtbar gekürzt.

### Gespeicherte Charaktere umbenennen

Unter **Meine Charaktere → Umbenennen** können Mitglieder mit bestehendem
Editorzugang eigene Charaktere beliebig oft für jeweils **25 Baxx** umbenennen.
Das Formular zeigt den bisherigen Namen, Preis und verfügbares Guthaben; erst
**Für 25 Baxx umbenennen** bestätigt den Kauf. Gleiche Namen verschiedener
Charaktere sind erlaubt, der neue Name muss ausgefüllt sein und darf maximal
255 Zeichen enthalten. Unveränderte Namen und fehlgeschlagene Versuche kosten
keine Baxx. Ein offener Verbesserungsantrag muss zuerst abgeschlossen oder
zurückgezogen werden.

Name, Baxx-Kauf und Namensverlauf werden gemeinsam gespeichert. Wiederholtes
Absenden desselben Vorgangs bucht nur einmal. Die Ausgabe erfolgt aus dem
Mitglieder-Wallet, unabhängig vom ausgewählten Team. Der neue Name erscheint
auch in neu erzeugten PDF-Bögen. Unter **Verlauf → Namensänderungen** sehen
Besitzer und berechtigte AG-Leitung alte und neue Namen, Zeitpunkt und Kosten.
Eine bestehende administrative Erstattung wird dort angezeigt; sie ändert den
Charakternamen nicht. Charakterlöschung erstattet keine Baxx.

Offene Kampfeinladungen müssen nach der Umbenennung neu erstellt werden;
das Formular weist bei betroffenen Figuren darauf hin. Laufende Kämpfe und
vorhandene Proben behalten ihre gespeicherten Spielstände. Ältere
Bearbeitungsformulare müssen wegen der geänderten Revision neu geladen werden.

Die Migration `2026_11_14_120000_create_rpg_character_renames_table.php` legt
Namensverlauf und die interne System-Belohnung an. Ihr Rückbau ist bei
vorhandenen Umbenennungen oder Käufen gesperrt, damit Ausgaben und Nachweise
erhalten bleiben. Beim Deployment wie üblich Migrationen und Asset-Build
ausführen. Gezielt prüfen:

```bash
php artisan test --filter 'RpgCharacterRename|RpgCharacterStorage|RpgCharacterAdvancement|RpgProgressionPdf|RewardService'
php vendor/bin/pest --configuration phpunit.rpg-mariadb.xml --fail-on-skipped --compact
npm run test:e2e -- tests/e2e/rpg-character-rename.spec.js --project=chromium
```

Die MariaDB-Suite verwendet ausschließlich die weiter unten beschriebene
Testdatenbank `omxfc_rpg_test` und prüft auch konkurrierende Umbenennungen,
Slot-/Belohnungskäufe, Verbesserungsanträge, Inventarbuchungen und Löschungen.

### Inventar, Munition und Handel

Unter **Meine Charaktere → Ausrüstung verwalten** (`/rpg/inventare`) verwaltet
die aktuelle Leitung der AG Rollenspiel die Katalogausrüstung ihrer aktiven
AG-Mitglieder. Besitzer sehen ihren Bestand und den Inventarverlauf über
**Ausrüstung ansehen**. Nur die tatsächliche, aktive AG-Leitung darf schreiben;
eine Administratorrolle allein genügt nicht.

Funde, Verluste, Verbrauch, Kleidung, aktive Rüstung/Schild und Notizen werden
mit Handlungsbegründung, Ereignisdatum und verbindlicher Vorschau gebucht.
Kauf, Verkauf und Tausch erfassen Waren, Munition und Spielgeld gemeinsam;
bei einem Handel zweier Charaktere werden beide Bestände atomar geändert.
Preise sind Richtwerte, Abweichungen brauchen eine Begründung. Bucks sind
Spielgeld und vollständig von den vereinsinternen Baxx getrennt.

Neue Charaktere erhalten einmalig ihre Startmunition und null Bucks. Bei
Bestandscharakteren bestätigt die Leitung zunächst tatsächliches Geld und
Munition, einschließlich eines möglichen Nullbestands. Munition wird danach
eigenständig geführt und durch Ausrüstungsänderungen nicht aufgefüllt.
Energiegewehr-Ladung regeneriert nur anhand bestätigter Spielminuten.
Übungskämpfe behalten ihre eigene Simulationsmunition ohne Rückbuchung in
das Charakterinventar.

Spätere High-Tech-Funde benötigen weder den gleichnamigen Vorteil noch EP;
Benutzungsvoraussetzungen gelten weiterhin. Der ausdrückliche Erwerb des
High-Tech-Vorteils bleibt ein EP-Vorgang. Inventaränderungen machen offene
Verbesserungsanträge sichtbar überholt; die bisherigen Operationen können
auf dem aktuellen Stand erneut geprüft werden. Journal und PDF dokumentieren
die Änderungen. Rückbuchungen verwenden den aktuellen Bestand und erhalten
spätere Änderungen. Ein Schema-Rollback mit bestehenden Buchungen wird blockiert.

Vor Nutzung die Migrationen und den Asset-Build ausführen. Gezielte Prüfungen:

```powershell
npm run docker:dev:test:php -- --filter='RpgInventory|RpgCharacter|RpgExperience|RpgProgression'
npm run test -- tests/Vitest/rpg-inventory.test.js tests/Vitest/rpg-progression.test.js
npm run test:e2e:docker -- tests/e2e/rpg-inventory.spec.js --project=chromium
```

Die echten Nebenläufigkeitsprüfungen stehen in `phpunit.rpg-mariadb.xml`
und verwenden ausschließlich die isolierte Datenbank `omxfc_rpg_test`.

### Eigene Gegenstände der Spielleitung

Unter **Meine Charaktere → Gegenstände verwalten** (`/rpg/gegenstaende`) kann
die aktive Leitung der AG Rollenspiel eigene Ausrüstung entwerfen. Schaden,
Schutzfaktor und Tauschwert werden nach dem Regelwerk berechnet; eine verbindliche
Servervorschau zeigt die Werte und den Rechenweg vor dem Speichern.
Vergleichsgrundlage, weitere Eigenschaften und Bucks-Richtpreis legt die Leitung fest.

Neue Gegenstände sind zunächst nur für spätere Vergaben verfügbar. Die Leitung
kann jeden Typ ausdrücklich als Startausrüstung freigeben. Erschaffungsregeln,
High-Tech-Voraussetzungen und die einmalige Startmunition gelten weiterhin.
Ein Freigabeentzug betrifft neue Auswahlen; vorhandene Exemplare bleiben erhalten.

Gespeicherte Werte sind unveränderliche Versionen. Eine neue Fassung verändert
bereits vergebene Exemplare, historische Buchungen und begonnene Kämpfe nicht.
Über **Ausrüstung verwalten → Gegenstandsversion wechseln** kann die Leitung
bestimmte Exemplare mit Vorschau und Begründung ausdrücklich umstellen.
Der Wechsel verändert weder Geld noch Munition. Archivierung erhält alte
Versionen für Bestand, Handel, PDF und Rückbuchungen.

Vor der Nutzung die Migrationen und den Asset-Build ausführen. Die gezielten
Tests heißen `RpgItemCreationRulesTest`, `RpgItemManagementTest`,
`RpgItemMariaDbConcurrencyTest`, `tests/Vitest/rpg-items.test.js` und
`tests/e2e/rpg-items.spec.js`. Die MariaDB-Prüfungen verwenden ausschließlich
die separate Datenbank `omxfc_rpg_test` und `phpunit.rpg-mariadb.xml`.

### Erfahrungspunkte und Charakterverbesserung

Unter **Meine Charaktere** (`/rpg/charaktere`) sieht die aktuelle Leitung der
AG Rollenspiel die Einstiege **EP vergeben** und **Verbesserungen prüfen**.
Die Leitung muss als Besitzer der AG (`teams.user_id`) hinterlegt und zugleich
AG-Mitglied sein. Eine Administratorrolle allein genügt nicht.

Die Vergabe erfasst Abenteuer, Abschlussdatum, Spielzeit und die Kriterien aus
Seite 54 des Regelwerks. Der Server berechnet die EP; abweichende Beträge brauchen
eine Begründung. Positive Vergaben erscheinen im Dashboard. Die Bewertung bleibt
dem Charakterbesitzer und der Leitung vorbehalten.

Besitzer wählen **Charakter verbessern** in der Charakterliste oder in ihrer
Dashboard-Meldung. Nach einer verbindlichen Servervorschau können sie mehrere
Änderungen gemeinsam beantragen. Erst die Genehmigung bucht EP ab und aktualisiert
den Charakter. Ablehnung und Rücknahme verbrauchen keine EP; je Charakter ist ein
offener Antrag möglich. Der Charakterbogen zeigt aktuelle Werte und EP sowie
vollständige Angaben und den Buchungsverlauf auf Folgeseiten.

Die Preise berücksichtigen einzelne Fertigkeitsstufen, doppelte Kosten für
psychische Fertigkeiten, wiederholbare Vorteile und 60 EP für Gestaltwandler.
Alte Charaktere behalten ihren Ausgangsstand. Fehlen die ursprüngliche
Barbaren-Attributswahl oder Ziele früherer Vorteile, ergänzt die Leitung diese
begründet im Charakterverlauf, ohne Werte oder EP zu verändern.
Die fachlichen Festlegungen stehen im
[EP-Implementierungsplan](docs/RPG-Regelwerk/Implementierungsplan-Erfahrungspunkte.md).

Vor der ersten Nutzung die Migrationen mit `php artisan migrate` und die Assets
mit `npm run build` ausführen. Bestandscharaktere beginnen mit null dokumentierten
EP; frühere Abenteuer lassen sich mit ihrem damaligen Abschlussdatum nachtragen.

Gezielte Prüfungen:

```bash
php artisan test --filter 'Rpg|DashboardActivityFeedTest|ActivityFeedTest'
npm run test:coverage -- tests/Vitest/rpg-progression.test.js tests/Vitest/char-editor.test.js tests/Vitest/dashboard-activity-feed.test.js
npm run test:e2e:docker -- tests/e2e/rpg-progression.spec.js --project=chromium
```

`phpunit.rpg-mariadb.xml` prüft echte parallele Buchungen mit getrennten
PHP-Prozessen. Dafür eine **ausschließlich für Tests bestimmte** MariaDB-Datenbank
`omxfc_rpg_test` anlegen und `DB_HOST`, `DB_USERNAME`, `DB_PASSWORD`,
`DB_CONNECTION=mysql`, `DB_DATABASE=omxfc_rpg_test` und `APP_ENV=testing` in der
Testumgebung setzen. Dann
`php vendor/bin/pest --configuration phpunit.rpg-mariadb.xml` ausführen.
Der Test migriert diese Datenbank frisch; SQLite-Läufe überspringen diese
separate Testsuite. Die Verbindungsdaten werden an die Worker vererbt.

Der Job **RPG Database Concurrency** im Workflow
`.github/workflows/phpunit.yml` führt diese Suite bei Pull Requests gegen
`main` und Pushes auf `main` automatisch aus. Sein eigener MariaDB-Service
erstellt `omxfc_rpg_test`; übersprungene Tests lassen den Job fehlschlagen.

### Würfelaufforderungen und Proben

Unter **Proben** (`/rpg/proben`) fordert die aktuelle Leitung der AG Rollenspiel
Charaktere anderer AG-Mitglieder zu Attributs- oder Fertigkeitsproben auf.
Eine Mehrfachauswahl erstellt getrennte Proben mit gemeinsamen Vorgaben.
Widerstandsproben verbinden zwei Spielercharaktere; einen Gleichstand entscheidet
die Leitung mit einer Begründung. Die NSC-Auswahl ist für einen späteren Ausbau
sichtbar, derzeit aber deaktiviert.

Die Servervorschau übernimmt gespeicherte Charakterwerte. Schwierigkeit und
beschriebene Situationsmodifikatoren wählt die Leitung. Die Werte werden beim
Anfordern festgehalten; spätere Charakterverbesserungen verändern laufende Proben
nicht. Jeder Besitzer würfelt seine Seite einmal über die Webseite. Wiederholte
Anfragen liefern denselben gespeicherten Wurf.

Offene Ergebnisse sehen der jeweilige Besitzer und die Leitung. Bei verdeckten
Proben erhalten Besitzer nur die Aufforderung und eine Bestätigung ihres Wurfs;
Schwierigkeit, zusätzliche Modifikatoren, Würfel und Ausgang werden ihrem Browser
nicht übermittelt. Bei offenen Widerstandsproben bleiben fremde Einzelrechnungen
verborgen, der gemeinsame Ausgang ist für beide Besitzer sichtbar.

Persönliche Dashboard-Hinweise und Probenansichten aktualisieren sich im sichtbaren
Tab ungefähr alle fünf Sekunden. Die Leitung kann offene Proben stornieren.
Abgeschlossene Würfe bleiben im geschützten Verlauf erhalten. Ein Administratorstatus
allein verleiht keine Probenrechte.

Teilnahme und Zugriff setzen eine aktive Mitgliedschaft in der AG Rollenspiel
voraus. Die AG-Rolle **Anwärter** berechtigt weder zum Zugriff noch zur Auswahl
des eigenen Charakters als Probenteilnehmer, auch wenn ein anderes Team aktuell
ausgewählt ist. Nach einer Rollenänderung werden die Rechte bei jedem Abruf und
jeder Aktion erneut geprüft.

Vor der ersten Nutzung `php artisan migrate` und `npm run build` ausführen.
Es werden drei neue Tabellen angelegt; bestehende Charakterwerte und EP bleiben
unverändert. Details stehen im
[Proben-Implementierungsplan](docs/RPG-Regelwerk/Implementierungsplan-Proben.md).

Gezielte Prüfungen:

```bash
php artisan test --filter 'RpgCheck(?!MariaDb)|RpgCharacterStorageTest|DashboardActivityFeedTest|ActivityFeedTest|DeleteAccountTest|DeleteTeamTest'
npm run test:vitest -- tests/Vitest/rpg-checks.test.js tests/Vitest/rpg-checks-registration.test.js
npm run test:e2e:docker -- tests/e2e/rpg-checks.spec.js --project=chromium --project=firefox
```

Die oben beschriebene separate MariaDB-Suite `phpunit.rpg-mariadb.xml` prüft
zusätzlich gleichzeitige Würfe, beide Seiten einer Widerstandsprobe, doppelte
Sammelaufforderungen, konkurrierende Gleichstandsentscheidungen sowie
Stornierungen und Löschungen während des Würfelns.

### Übungskämpfe

Die aktuelle, aktive Leitung der AG Rollenspiel verwaltet unter **Meine Charaktere**
auch einen gemeinsamen NSC-Bestand. Zur Auswahl stehen ausschließlich die 23
Vorlagen von Androne bis Jacob Smythe aus Regelwerk S. 57–61. Allgemeine NSCs
können einen optionalen Namen erhalten. Aruula, Matthew Drax (Vorlage Maddrax)
und Jacob Smythe haben feste Namen und dürfen jeweils nur einmal vorhanden sein.
NSCs benötigen weder Charakterplätze noch Baxx. Beim Daa’mure sind alle sieben
Ränge verfügbar; zusätzliche FP müssen vollständig und begründet verteilt werden.

Die Leitung fordert mit einem NSC den Charakter eines anderen aktiven AG-Mitglieds
heraus. Das Mitglied nimmt an oder lehnt ab. Erst bei Annahme werden NSC und
Spielercharakter für weitere Kämpfe gesperrt. Im NSC-Kampf steuert die Leitung den
NSC und entscheidet auch die Regelfragen. Gedruckte K-Boni werden vollständig
übernommen; Attribute, Rüstung und Vorteile werden darin nicht doppelt gerechnet.
Klauenfolgen, Wisaau-Anlauf und Verschlingen haben eigene Kampfzustände.
Nicht bezifferte Sonderfähigkeiten benötigen eine protokollierte SL-Auslegung
mit begrenzten Wirkungsparametern und serverseitigen Würfen.

Leitungseingaben werden niemals automatisch ausgeführt. Nach 24 Stunden entsteht
eine einmalige Mail-Erinnerung; Spielerentscheidungen behalten ihre automatische
24-Stunden-Frist. Ein Leitungswechsel überträgt laufende NSCs und offene Aufgaben.
Fehlt eine aktive Leitung, pausieren Kämpfe und Restfristen bis zur Übernahme.
Auch NSC-Kämpfe ändern ausschließlich die Kampfsnapshots, niemals Originalwerte.
Einladungen, offene Eingaben und Übernahmen nutzen die bestehende Mail-Outbox;
Dashboard-Nachrichten nennen den NSC und den herausgeforderten Charakter.

Vor Nutzung die neue Migration mit `php artisan migrate` ausführen. Gezielte
Regressionen: `php artisan test --filter 'RpgNpc|RpgCombat'`, die separate
MariaDB-Suite und `tests/e2e/rpg-npcs.spec.js` zusammen mit
`tests/e2e/rpg-combats.spec.js`. Die vollständige PHP-Suite bleibt Pflicht.

Unter **Übungskämpfe** (`/rpg/uebungskaempfe`, auch unter „Meine Charaktere“)
können aktive AG-Mitglieder andere Mitglieder mit gespeicherten Charakteren
herausfordern. Die Einladung enthält Startdistanz und Rundenlimit und verfällt
nach sieben Tagen. Erst die Annahme belegt beide Charaktere und startet den Kampf.
Eine zwischenzeitliche Charakteränderung erfordert eine neue Einladung.

Die Kampfseite führt durch Vorbereitung, Initiative, Bewegung, Angriffe,
Verteidigung, Schadenswürfe, Sondermanöver und psychische Talente. Sie zeigt
Charakterstände sowie ein Protokoll mit Würfeln, Modifikatoren und Regelstellen.
Regelauslegungen samt Timeout-Standard stehen auf derselben Seite. Die aktuelle
AG-Leitung entscheidet solche Fälle mit Begründung, sofern sie nicht selbst
beteiligt ist. Gleichzeitige Ansagen bleiben bis zur gemeinsamen Aufdeckung
verborgen. Charakteroriginale, EP und Baxx ändern sich durch Übungskämpfe nicht.

Bei Spielerduellen erhält jede neue Entscheidung 24 Stunden; nach Fristablauf verarbeitet der
Server ausschließlich diesen Schritt mit einer gültigen Standardentscheidung.
Fristen werden in UTC gespeichert und in deutscher Ortszeit angezeigt.
Regelfragen pausieren andere Entscheidungen mit deren verbleibender Restzeit.
Spielzeit läuft nur beim Rundenabschluss weiter (drei Sekunden pro Runde).
Nach standardmäßig 100 Runden endet das Duell unentschieden. Diese Grenzen
stehen in `config/rpg-combat.php` und sind Simulatorentscheidungen.

Kampfseite und vollständiges Protokoll sehen die Beteiligten und die aktuelle
AG-Leitung. Das Dashboard veröffentlicht ausschließlich Herausforderung,
Annahme und Ergebnis. Persönliche Dashboard-Hinweise und E-Mails verweisen auf
offene Kämpfe. Die Kampfseite aktualisiert sich etwa alle fünf Sekunden und
überschreibt dabei keine noch nicht abgesendete Eingabe.

Vor der Nutzung `php artisan migrate` und `npm run build` ausführen. Der
vorhandene Scheduler muss `rpg:process-combats` minütlich ausführen; der
Queue-Worker versendet die dauerhaft gespeicherten Mail-Aufträge. Der Befehl
prüft auch Mitgliedschaft und gelöschte Bezüge. Ein Versandfehler bleibt
wiederholbar. Ein Prozessabbruch unmittelbar nach Annahme durch den Mailserver
kann trotz stabiler Message-ID zu einer erneuten Zustellung führen; Kampfaktionen
und Dashboard-Meilensteine bleiben davon unabhängig einmalig.

```bash
php vendor/bin/pest -c phpunit.rpg-combat.xml
# Mit dem isolierten PHP-8.6-Coverage-Image und fixiertem Xdebug:
docker compose -f docker-compose.tests.yml run --rm -T --no-deps php-coverage php -d xdebug.mode=coverage vendor/bin/pest -c phpunit.rpg-combat.xml --coverage-text
npm run test:vitest -- tests/Vitest/rpg-combats.test.js tests/Vitest/rpg-checks.test.js
npm run test:e2e:docker -- tests/e2e/rpg-combats.spec.js --project=chromium
```

Die separate MariaDB-Suite `phpunit.rpg-mariadb.xml` enthält außerdem Tests für
doppelte Kampfaktionen, konkurrierende Annahmen, Timeout gegen Benutzeraktion
und Charakterlöschung während einer Aktion. Sie darf nur mit der isolierten
Datenbank `omxfc_rpg_test` laufen. Fachliche Entscheidungen und Umfang stehen im
[Implementierungsplan](docs/RPG-Regelwerk/Implementierungsplan-Uebungskampf.md).
Regelbezug, Testnachweise und Betriebsgrenzen stehen im
[Umsetzungsbericht](docs/RPG-Regelwerk/Umsetzung-Uebungskampf.md).

### Weitere Erweiterungen ergänzen

1. In `app/Support/RpgCharEditorRuleCatalog.php` eine stabile Quellenkennung samt
   Metadaten und Standardaktivierung aufnehmen. Bestehende Kennungen beibehalten.
2. Rassen und Kulturen im Katalog, Ausbildungen in `RpgCharEditorTraining.php` über
   `source` zuordnen. Neue Wahlregeln und Effekte in Servervalidierung und
   `resources/js/alpine/char-editor.js` ergänzen. Quellenauswahl, Filterung und
   Speicherung verwenden bereits den gemeinsamen Katalog.
3. Regeln fachlich testen und die JavaScript-Testdaten mit
   `php tests/Fixtures/update-rpg-extension-rules.php` aktualisieren.
   `RpgCharEditorRuleCatalogTest` prüft, dass diese Daten den PHP-Definitionen entsprechen.
4. `php artisan test --filter Rpg`,
   `npm run test:vitest -- tests/Vitest/char-editor.test.js` und
   `npm run test:e2e:docker -- tests/e2e/char-editor.spec.js --project=chromium` ausführen.

## Baxx-Pakete verwalten

Admins legen unter `/belohnungen/admin` im Tab „Baxx-Pakete“ fest, wie viele Baxx es
für welchen Euro-Betrag gibt. Zum Start gibt es 1 Baxx für 5 € und 5 Baxx für 20 €.
Pakete lassen sich bearbeiten und deaktivieren, aber nicht löschen.

Der Schalter für die Seite `/baxx-kaufen` ist standardmäßig aus. Dann liefert sie 404 und
steht weder im Menü noch in der Menüsuche. Vor dem Einschalten zeigt ein Dialog die
Pakete, die Mitglieder danach kaufen können. Ausschalten wirkt sofort. Offene Käufe
bleiben dabei erhalten, der Tab nennt ihre Anzahl.

### Baxx kaufen

Bei Paketen mit mehr als einem Baxx steht der Preis pro Baxx neben dem Paketpreis.
Ist das 1-Baxx-Paket aktiv, vergleicht die Seite den Paketpreis mit der Summe der
Einzelkäufe. Ab 1 % Ersparnis zeigt sie den Vorteil in abgerundeten ganzen Prozent an.

„Baxx selbst verdienen“ verlinkt offene Challenges, Rezensionen, die Romantauschbörse
und die Cover-Bewertungen, sofern diese freigeschaltet sind. Die Angaben berücksichtigen
die aktuellen Baxx-Regeln und Sonderaktionen. Weitere Links führen zur Verknüpfung
des Maddraxikon-Kontos im Profil, zur Fanfiction-Übersicht und zum aktuellen Fantreffen
oder zum Terminkalender. Für Fanstorys zählt die erste Veröffentlichung, für Fantreffen
die bestätigte Teilnahme.

1. Das Mitglied wählt unter `/baxx-kaufen` ein aktives Paket. Der Kauf bekommt eine Nummer
   wie `BX-0012` und behält Baxx-Menge und Betrag, auch wenn sich das Paket später ändert.
   Je Mitglied gibt es höchstens einen offenen Kauf.
2. Es zahlt über den angezeigten PayPal.me-Link und klickt auf „Ich habe bezahlt“. Der
   Kassenwart bekommt eine Mail, auf dem Dashboard erscheint eine Aufgabe.
3. Admin, Vorstand oder Kassenwart prüfen den Eingang in PayPal und bestätigen ihn unter
   `/admin/baxx-kaeufe`. Erst dann kommen die Baxx aufs Guthaben und das Mitglied bekommt
   eine Mail.

Mit der Bestätigung bucht die Website die Einnahme und eine eingetragene PayPal-Gebühr ins
Kassenbuch. Eine Erstattung ist nur ganz möglich und nur, solange das Guthaben die
gekauften Baxx deckt. Sie bucht den vollen Betrag als Ausgabe, die Gebühr bleibt gebucht.
Das Geld sendet der Kassenwart erst danach in PayPal zurück.

Gekaufte Baxx stehen in `baxx_purchases` und nicht in `user_points`. Sie zählen beim
Ausgeben, aber nicht für Rangliste, Meilensteine und Abzeichen.

```env
PAYPAL_ME_USERNAME=OfficialMaddraxFanclub
PAYPAL_BAXX_EMAIL=kassenwart@maddrax-fanclub.de
```

`PAYPAL_ME_USERNAME` gilt auch für das Fantreffen. An `PAYPAL_BAXX_EMAIL` gehen die
gemeldeten Zahlungen, die Adresse steht auch als Kontakt auf der Seite.

## Maddraxikon-Baxx-Regeln verwalten

Verknüpfte aktive Mitglieder können zusätzlich einen **Maddraxikon-Serienbonus**
erhalten: Am ersten Aktivitätstag 1 Baxx, am zweiten aufeinanderfolgenden Tag 2,
danach 3 und so weiter, ohne Bonusobergrenze. Ein vollständig ausgelassener
Kalendertag beendet die Serie. Maßgeblich ist `Europe/Berlin`. Auch kleine gültige
Korrekturen oder neue Artikel unterhalb der regulären Mindestgröße zählen;
mehrere Beiträge am selben Tag ergeben einen Tagesbonus. Der Bonus liegt
außerhalb des regulären Tageslimits und wird frühestens nach 24 Stunden geprüft.

Dashboard, Profil und „Challenges & Baxx“ zeigen bestätigte Tage, noch geprüfte
Aktivitäten, Rekord und den Einstieg zur Kontoverknüpfung. Import- oder
Prüfverzögerungen werden als offen angezeigt. Ungültig gewordene Tagesnachweise
führen zu nachvollziehbaren Gegenbuchungen einschließlich betroffener Folgetage;
andere gültige Beiträge desselben Tages erhalten den Bonus. Die Bonusbilanz und
der persönliche Rekord berücksichtigen diese Korrekturen.

Der Serienbonus ist standardmäßig aktiv. Das nächste Deployment speichert mit
`php artisan migrate --force` automatisch den Einführungszeitpunkt; eine manuelle
Aktivierung oder ein zusätzlicher `.env`-Eintrag ist nicht erforderlich. Nach der
Aktivierung ist der gespeicherte Zeitpunkt verbindlich, auch wenn
`MADDRAXIKON_STREAKS_STARTS_AT` danach geändert oder entfernt wird.
Spätere Deployments, Neustarts und Konfigurations-Caches verschieben ihn nicht.
Beiträge davor erhalten weder Bonus noch Serienverlängerung. Bei einer neuen
Installation wird auch die Importgrenze auf den Deploymentzeitpunkt gesetzt,
damit ein später gestarteter Import die Aktivität seit Einführung erfassen kann.

Synchronisation und allgemeine Baxx-Auszahlung müssen wie bisher aktiviert sein.
Ein ausdrücklich gesetztes `MADDRAXIKON_STREAKS_ENABLED=false` pausiert den Bonus
weiterhin. War die Funktion beim Deployment deaktiviert, initialisiert der erste
reguläre Import oder Serienlauf nach dem Einschalten den Start und eine noch
fehlende Importgrenze automatisch. Ohne explizites Datum gilt der Zeitpunkt
dieses Laufs; die Migration muss nicht erneut ausgeführt werden. Auch
`php artisan maddraxikon:streaks` kann diese Initialisierung auslösen. Vorschau,
Statusabfrage und Seitenaufrufe verändern den Aktivierungszustand nicht.
Optional lässt sich vor Einführung `MADDRAXIKON_STREAKS_STARTS_AT` als ISO-Zeitpunkt
mit Zeitzone setzen, etwa `2026-11-01T00:00:00+01:00`. Die Importhistorie muss diesen
Zeitpunkt abdecken; vorhandene Importgrenzen bleiben erhalten. Fehlt der
Importzustand noch vollständig, beginnt der Import beim expliziten Start,
bei einem zukünftigen Start bereits ab der Aktivierung. Liegt der Start außerhalb
der RecentChanges-Aufbewahrung, greift der bestehende Recovery-Ablauf.
Ein gespeicherter Serienstart darf nicht nachträglich verschoben werden.
Im Dev-Stack besitzen diese Variablen das Präfix `DOCKER_DEV_`.

Eine Datenmigration ergänzt vor der Serienaktivierung fehlende Epoch-Zeitstempel
bereits importierter Beiträge. Dabei bleibt die bisherige Interpretation von
`occurred_at` in der Anwendungszeitzone erhalten. So können vorhandene Beiträge
ab dem Serienstart auch bei einer historischen Einführung berücksichtigt werden.

Der Scheduler prüft neue Quellen stündlich um Minute 5 und historische Quellen
um Minute 35. `MADDRAXIKON_STREAKS_BATCH_SIZE` begrenzt die Arbeit pro Lauf;
`MADDRAXIKON_STREAKS_RECHECK_HOURS` bestimmt den frühesten Wiederprüfungsabstand.
Ältere fällige Quellen kommen zuerst an die Reihe, auch ungültige Quellen für
mögliche Wiederherstellungen. Korrekturen erfolgen nach Erkennung durch die
Wiki-API, nicht in Echtzeit. Eine manuelle Textänderung ohne Rücksetzungsmerkmal
ist kein automatischer Nachweis einer ungültigen alten Revision.
Historische Revisionen werden auch nach einer Kontotrennung oder dem Ende der
aktiven Mitgliedschaft geprüft und nötige Abzüge einschließlich der Folgetage
verbucht. Positive Differenzen warten auf eine wieder bestehende Berechtigung.
Zusätzlich muss für den jeweiligen Tag mindestens ein gültiger Beitrag zur
aktuell verknüpften Wiki-Identität gehören. Der Wechsel auf ein anderes Wiki-Konto
berechtigt daher nicht zu Nachzahlungen allein aus Beiträgen des alten Kontos.

```bash
php artisan maddraxikon:streaks
php artisan maddraxikon:streaks --recheck
php artisan maddraxikon:streaks --user=42 --from=2026-11-01 --pretend
php artisan maddraxikon:status --skip-api
```

Die Vorschau liest ausschließlich lokale Daten und verändert keine Buchungen.
`--user` und `--from` begrenzen die Neuberechnung anhand gespeicherter Ergebnisse.
Außerhalb der Vorschau können diese Optionen nicht mit `--recheck` kombiniert
werden; der Befehl meldet dann einen Fehler, statt die Revisionsprüfung zu überspringen.
Große Folgen werden in begrenzten Abschnitten verarbeitet; der Scheduler setzt
offene Arbeit fort. `maddraxikon:status` meldet offene Prüfungen, Rückstand und
Fehler. Bei Recovery-Beiträgen ohne belegbaren damaligen Bot-Status bleibt die
Serie in Prüfung. Ein Administrator kann unter „Maddraxikon-Baxx“ nach manueller
Prüfung einen begründeten Nicht-Bot-Nachweis hinterlegen; die Revision wird danach
erneut technisch geprüft. Reguläre Baxx-Regeln bleiben davon unberührt.

Bei Wartung die Vergabe deaktivieren und den ursprünglichen Start beibehalten.
Gespeicherte Nachweise und offene Differenzen werden nach Wiederaktivierung
weiterverarbeitet. Rückmigrationen der Serienfunktion erhalten die Serientabellen,
das Bonusjournal und die gespeicherten Nachweise samt Verknüpfungszeitpunkten.
Eine erneute Migration verwendet diese Daten unverändert weiter. Korrekturen
laufen über das separate Bonusjournal und den gemeinsamen Baxx-Writer; eine
Löschung der Auditdaten erfordert eine gesondert geprüfte Datenmigration.

Administratoren verwalten die versionierten Regeln unter
`/belohnungen/admin/maddraxikon` über den Bereich „Maddraxikon-Baxx-Regeln“.
Für normale Bearbeitungen wird der Netto-Zuwachs in Bytes innerhalb einer
30-minütigen Sitzung auf derselben Seite bewertet. Neue Artikel besitzen eine
separate Mindestgröße und Baxx-Zahl. Das bestehende Tageslimit von 10 Baxx und
das 24-Stunden-Prüffenster bleiben davon unberührt.

Für die erste Konfiguration in einer bestehenden Installation:

1. Das Deployment einschließlich `php artisan migrate --force` abschließen.
2. In der Maddraxikon-Administration eine leere Regelversion anlegen oder die
   aktuell gültige Version kopieren.
3. Eindeutige Byte-Mindestgrenzen und die zugehörigen Baxx-Werte eintragen.
4. Den Gültigkeitszeitpunkt bewusst in die Zukunft setzen und die Vorschau
   prüfen.
5. Die Version veröffentlichen. Veröffentlichte Versionen sind anschließend
   unveränderlich; Korrekturen erfolgen durch eine neue zukünftige Version.

Bis zum Gültigkeitszeitpunkt der ersten veröffentlichten Version verarbeitet
die Anwendung Beiträge weiterhin mit den bisherigen Legacy-Regeln. Der
fachliche Zeitpunkt der Bearbeitung entscheidet über die anzuwendende Version,
nicht der spätere Auswertungslauf. Bereits abgeschlossene Buchungen werden
nicht rückwirkend verändert.

Nach der Veröffentlichung sind in der Administration die aktuelle und die
nächste geplante Version sowie die Historie zu kontrollieren. Nach Eintritt
des Gültigkeitszeitpunkts sollte außerdem ein Reward-Event geprüft werden: Es
muss die verwendete Policy, den Netto-Zuwachs, die erreichte Stufe und die
resultierenden Baxx als Snapshot enthalten. Eine Vergabe lässt sich bei Bedarf
durch eine neue, global deaktivierte Policy mit zukünftigem Zeitpunkt stoppen,
ohne historische Regeln oder Buchungen zu löschen.

## Maddraxikon-Monatskarte

Das Maddraxikon bleibt ein eigenständiges MediaWiki. Die Vereinswebsite vergibt dort
nur zwei befristete Gruppen: `monatskarte` für verknüpfte Mitglieder und `wiki-autor`
für aktive Autorinnen und Autoren. Wer eine davon hat, liest das gesamte Wiki. Die
Sperre selbst und die Liste der öffentlichen Seiten liegen unter `deploy/maddraxikon/`.

| Zugang | Voraussetzung | Ende |
|---|---|---|
| Startmonat | erste Verknüpfung, einmalig und kostenlos | nach einem Monat |
| Monatskarte | 10 Baxx unter `/belohnungen`, beliebig oft verlängerbar | je Kauf ein Monat |
| Freier Zugang | Ehrenmitglied oder AG Maddraxikon | rollierend 60 Tage |
| Aktive Autoren | 10 Bearbeitungen in 90 Tagen, auch ohne Vereinskonto | wenn die zehntletzte Bearbeitung 90 Tage alt ist |

Die Laufzeit wird immer aus Startmonat und nicht erstatteten Käufen berechnet. Eine
Erstattung wirkt deshalb beim nächsten Abgleich von selbst. Jede Gruppe trägt im Wiki
ein Ablaufdatum, sodass Zugänge auch dann enden, wenn die Website nicht erreichbar ist.

```dotenv
MADDRAXIKON_ACCESS_ENABLED=false
MADDRAXIKON_ACCESS_USER=
MADDRAXIKON_ACCESS_PASSWORD=
```

Der Schalter gehört **nur in die Produktivumgebung**. Eine zweite Installation mit
denselben Zugangsdaten würde die Gruppen nach ihrer eigenen Datenbank überschreiben.
Das Dienstkonto meldet sich mit seinem normalen Passwort an, weil MediaWiki
Gruppenänderungen über Bot-Passwörter und OAuth nicht zulässt. Im Wiki darf es nur
diese beiden Gruppen setzen und entfernen.

Der Abgleich läuft alle fünf Minuten sowie direkt nach Kauf, Erstattung, Verknüpfen
und Trennen. Aktive Autorinnen und Autoren werden täglich um 04:45 Uhr ermittelt.
`maddraxikon:status` meldet den letzten erfolgreichen Abgleich und offene Fehler.

Einführung in dieser Reihenfolge:

1. Migrationen ausführen, Zugangsdaten eintragen und den Schalter einschalten.
2. `php artisan maddraxikon:prepare-access --dry-run` zeigt, wie viele bereits
   verknüpfte Mitglieder den Startmonat bekämen. Ohne die Option wird er vergeben.
3. `php artisan maddraxikon:status --skip-api` auf offene Zugangsfehler prüfen.
4. Die Belohnung „Maddraxikon-Monatskarte“ in der Verwaltung aktivieren.
5. Erst danach das Wiki sperren, siehe `deploy/maddraxikon/`.

Zum Zurücknehmen zuerst die Sperre im Wiki ausschalten, dann den Schalter auf der
Website. Käufe und Laufzeiten bleiben erhalten, die Gruppen im Wiki laufen aus.

## Maddraxikon-Bewertungen in Rezensionen

Bei aktiver Maddraxikon-Verknüpfung kann die persönliche VoteNY-Bewertung des
Rezensionsautors direkt unter der Überschrift seiner Rezension erscheinen. Die
Anwendung liest dazu aus `Vote` ausschließlich `vote_id`, `vote_actor`,
`vote_page_id`, `vote_value` und `vote_date` sowie `actor_id` und `actor_user`
aus `actor`. Für die exakte Romanzuordnung liest sie zusätzlich `page_id`,
`page_namespace`, `page_title` und
`page_is_redirect` aus `page` sowie `rd_from`, `rd_namespace` und `rd_title`
aus `redirect`. Die Zugriffe erfolgen über die separate Verbindung
`maddraxikon`; lokal wird ein höchstens 60 Minuten sichtbarer Snapshot ohne
`vote_id` gespeichert. Ein vorhandenes MediaWiki-Tabellenpräfix wird über
`MADDRAXIKON_DB_PREFIX` konfiguriert. Der Datenbankbenutzer muss auf diese
Tabellen beschränkte `SELECT`-Rechte besitzen.

Vor der ersten Aktivierung bleiben `MADDRAXIKON_RATINGS_ENABLED=false` und das
Feature damit unsichtbar. Nach Migration und Konfiguration erfolgt der
kontrollierte Erstlauf mit:

```bash
php artisan maddraxikon:map-review-books --dry-run
php artisan maddraxikon:map-review-books
php artisan maddraxikon:sync-review-ratings --dry-run --force
php artisan maddraxikon:sync-review-ratings --force
php artisan maddraxikon:status --skip-api
```

Erst nach erfolgreicher Zuordnung und Synchronisation wird das Feature-Flag
aktiviert. Das Trennen eines Kontos blendet die Bewertung sofort aus; der
nächste erfolgreiche Synchronisationslauf entfernt den Snapshot. Das
Deaktivieren des Flags blendet alle Bewertungen ebenfalls sofort aus und
stoppt Quellabgleich und Bereinigung. Bereits vorhandene Snapshots bleiben für
eine mögliche Reaktivierung lokal gespeichert, sind bei deaktiviertem Flag
jedoch nie sichtbar und werden nach einer Reaktivierung regulär aktualisiert
oder bereinigt.

## Cover-Bewertungen

Freigeschaltete Vereinsmitglieder können die Cover aller sechs gepflegten
Heftreihen unter `/cover-bewertungen` mit 1 bis 5 Brinas bewerten. Nach jeder
Stimme wird unmittelbar ein noch nicht bewertetes Cover angeboten. „Später
bewerten“ gilt nur für die aktuelle Sitzung; eigene Stimmen lassen sich unter
`/cover-bewertungen/meine` ändern oder per Soft Delete zurücknehmen.

Die Übersichtsseite zeigt den Fortschritt und lässt vor dem Start die gewünschte
Serie auswählen. „Bewertung starten“ öffnet eine bildzentrierte Sitzung und
fordert, soweit vom Browser unterstützt, den nativen Vollbildmodus an. Andernfalls
steht automatisch ein browserfüllendes Overlay als Fallback bereit. Das Cover wird
ohne Beschnitt an die verfügbare Fläche angepasst und bei Bedarf auch über seine
natürliche Auflösung hinaus vergrößert. Eine kompakte Leiste hält Brina-Auswahl,
„Später bewerten“ und „Bewertungen beenden“ jederzeit erreichbar.

Die Ergebnisse bleiben anonym. Ein Mitglied sieht ein Cover dort erst nach
der eigenen Stimme und den Durchschnitt erst ab der konfigurierten
Mindestanzahl von Bewertungen (standardmäßig drei). Für je 100 erstmals
bewertete unterschiedliche Cover wird einmalig 1 Baxx vergeben. Änderungen,
Löschen und erneutes Bewerten desselben Covers erhöhen diesen Lebenszeitstand
nicht.

Cover werden über die MediaWiki-API des Maddraxikons ermittelt, geprüft, in
zwei WebP-Größen umgewandelt und ausschließlich im privaten Laravel-Storage
gespeichert. Die Anwendung liefert sie über eine autorisierte Mitgliederroute
aus; ein Hotlink zum Maddraxikon wird nicht verwendet.

Für einen kontrollierten Rollout bleiben beide Feature-Flags zunächst aus:

```bash
php artisan migrate --force
php artisan db:seed --class=BaxxEarningRuleSeeder --force
php artisan maddraxikon:map-review-books --dry-run --all
php artisan maddraxikon:map-review-books --all
php artisan cover-ratings:sync-covers --dry-run
```

Danach `COVER_RATINGS_SYNC_ENABLED=true` setzen, Konfiguration cachen und den
ersten echten Abgleich ausführen. Nach Prüfung der Bilder wird
`COVER_RATINGS_ENABLED=true` aktiviert:

```bash
php artisan config:cache
php artisan cover-ratings:sync-covers
```

Der Befehl unterstützt gezielte Läufe mit `--book=<lokale-id>` und
`--series=maddrax|hardcovers|missionmars|volkdertiefe|2012|abenteurer`.
`--force` ist bewusst erforderlich, wenn eine bereits bewertete Ausgabe im
Maddraxikon auf eine andere Titelbilddatei umgestellt wurde.

Die wichtigsten Umgebungsvariablen sind:

```env
COVER_RATINGS_ENABLED=false
COVER_RATINGS_SYNC_ENABLED=false
COVER_RATINGS_RESULTS_MIN_VOTES=3
COVER_RATINGS_SYNC_INTERVAL_HOURS=24
COVER_RATINGS_ALLOWED_MEDIA_ORIGINS=https://de.maddraxikon.com
COVER_RATINGS_IMAGE_DISK=private
```

Das Synchronisationsintervall akzeptiert ausschließlich echte Teiler eines
Tages: `1`, `2`, `3`, `4`, `6`, `8`, `12` oder `24`. Andere Werte fallen aus
Sicherheitsgründen auf den täglichen Lauf zurück.

## Maddrax-Bildersuche

Unter `/bildersuche` finden Mitglieder Cover anhand der im Maddraxikon gepflegten
Schlagworte. Alle eingegebenen Begriffe müssen auf demselben Cover vorkommen;
Wortteile und unterschiedliche Groß-/Kleinschreibung werden berücksichtigt.
`Aruula Schwert` sucht beispielsweise nach beiden Motiven, `Drax` findet auch
`Matthew Drax`. Durchsucht werden ausschließlich Schlagworte, keine Romantitel.

Die Galerie umfasst die sechs bereits unterstützten Serien, bietet einen
Serienfilter und zeigt 24 Treffer pro Seite. Ein Klick öffnet das Cover vergrößert
mit sämtlichen Schlagworten, Quellenangaben und einem Link zur Dateiseite im
Maddraxikon. Die Zahl „durchsuchbare Cover“ beschreibt den derzeitigen Bestand;
eine vollständig abgeschlossene Verschlagwortung wird nicht vorausgesetzt.

Vereinsmitglieder (keine Anwärter) der **AG Maddraxikon** erhalten automatisch Zugang.
Eine fehlende E-Mail-Bestätigung sperrt die Bildersuche nur, wenn sie auch im
übrigen Mitgliederbereich verpflichtend ist.
Die AG wird über `BILDERSUCHE_AG_TEAM_ID` anhand ihrer festen Datenbank-ID
zugeordnet. Vor der Freigabe die tatsächliche AG (einschließlich Leitung und
Mitgliedschaften) prüfen und deren ID konfigurieren; der Teamname allein ist
kein Identitätsnachweis. Ohne gültige ID gibt es keinen kostenlosen AG-Zugang.
Gleichnamige oder persönliche Teams erhalten dadurch keine Berechtigung;
eine Umbenennung der zugeordneten AG ändert ihren Zugang nicht.
Andere Mitglieder schalten die Bildersuche einmalig für **100 Baxx** frei, direkt
auf der Seite oder im Belohnungsbereich. Die Kompendium-Freischaltung ist davon
unabhängig. AG-Mitgliedern wird kein kostenpflichtiger Kauf angeboten. Der
Menüpunkt steht bei aktiviertem Feature unter **Lesen & Entdecken**, neben dem
Kompendium, und ist auch über die Menüsuche erreichbar.

Zur Einführung zunächst Migrationen ausführen und den Import aktivieren:

```dotenv
COVER_RATINGS_SYNC_ENABLED=true
BILDERSUCHE_SYNC_ENABLED=true
BILDERSUCHE_ENABLED=false
BILDERSUCHE_AG_TEAM_ID=
```

```bash
php artisan cover-ratings:sync-covers --dry-run --series=maddrax
php artisan cover-ratings:sync-covers
```

Anschließend `BILDERSUCHE_ENABLED=true` setzen, den Konfigurationscache erneuern
und die Queue-Worker gemäß dem bestehenden Deployment-Verfahren neu laden.
Im lokalen Docker-Stack heißen die entsprechenden Variablen
`DOCKER_DEV_COVER_RATINGS_SYNC_ENABLED`, `DOCKER_DEV_BILDERSUCHE_SYNC_ENABLED`
und `DOCKER_DEV_BILDERSUCHE_ENABLED` in `.env.docker.dev.local`;
die AG-ID wird dort als `DOCKER_DEV_BILDERSUCHE_AG_TEAM_ID` gesetzt.

Der bestehende Cover-Scheduler übernimmt danach auch die Schlagworte, standardmäßig
täglich um 03:15 Uhr in der Scheduler-Zeitzone. Es gibt keinen zusätzlichen
Scheduler. Der Bildersuche-Schalter ist unabhängig von `COVER_RATINGS_ENABLED`;
die Bildersuche benötigt keine aktivierte Bewertungsoberfläche.

Der API-Abgleich liest die semantische Eigenschaft `Schlagworte` der jeweiligen
Dateiseite. Er aktualisiert Schlagworte auch bei unveränderter Bilddatei.
Ausdrücklich leere Schlagwortlisten entfernen alte Zuordnungen; fehlende oder
fehlerhafte Antworten bewahren den letzten gültigen Stand. Der CLI-Bericht trennt
Bild- und Schlagwortergebnisse (`keywords_updated`, `keywords_unchanged`,
`keywords_empty`, `keywords_failed`). Teilausfälle liefern einen Fehlerstatus und
werden vom Queue-Job protokolliert. `--force` ist für reine Schlagwortänderungen
nicht nötig. `--book` verwendet eine lokale Buch-ID.

Manuelle und geplante Abgleiche verwenden dieselbe Lauf-Sperre (maximal zwei
Stunden). Der Queue-Lauf verwendet ein Zeitbudget von 270 Sekunden;
API-Anfragen, Wiederholungen und Bilddownloads berücksichtigen das verbleibende
Zeitbudget. Damit bleiben vor dem Job-/Worker-Zeitlimit von 330 Sekunden 60 Sekunden
für Aufräumarbeiten und die Freigabe der Sperre. `retry_after` bzw. die
SQS-Sichtbarkeitsdauer muss über 330 Sekunden liegen (Datenbank-Queue: Standard 420 Sekunden).
Den ersten umfangreichen Bildimport über die CLI ausführen, bei Bedarf nach Serie
aufteilen. Nach einem hart abgebrochenen Prozess kann die Sperre bis zu ihrem
Ablauf bestehen bleiben. Die CLI begrenzt lange Läufe auf 6600 Sekunden.
Ein erreichtes Laufzeitlimit wird als Fehler gemeldet; bereits synchronisierte
Daten bleiben erhalten. Für dauerhaft zu lange Gesamtabgleiche die CLI nutzen.

Zum Abschalten genügt `BILDERSUCHE_ENABLED=false`; der Keyword-Abgleich lässt sich
separat deaktivieren. Bestehende Cover, Bewertungen und Käufe bleiben erhalten.
Die Suche arbeitet lokal und benötigt beim Suchen keine Verbindung zum Wiki.

Ein Rollback der Belohnungsmigration deaktiviert neue Freischaltungen und behält
die Belohnung samt ID, Preis und Kaufhistorie. Die Spalte `disabled_by_rollback`
bleibt ebenfalls bestehen: Beim erneuten Anwenden werden nur durch den Rollback
deaktivierte Belohnungen wieder aktiviert. Bereits vorher administrativ
deaktivierte Belohnungen bleiben inaktiv. Eine explizite Statusentscheidung in
der Belohnungsverwaltung nach dem Rollback hebt die Vormerkung ebenfalls auf.

Gezielte Prüfungen im isolierten Teststack:

```powershell
node tools/testing/run.mjs php --filter='Bildersuche|BookCoverKeyword|CoverKeywords|MaddraxikonCoverKeywords|BookCoverSynchronization|RewardService|CoverRatingFeature|Navigation'
docker compose -f docker-compose.tests.yml up -d --wait db
docker compose -f docker-compose.tests.yml run --rm -T --no-deps php php vendor/bin/pest --configuration phpunit.mariadb.xml --filter='Bildersuche|BookCoverKeyword' --compact
docker compose -f docker-compose.tests.yml run --rm -T --no-deps browser node node_modules/playwright/cli.js test tests/e2e/bildersuche.spec.js
```

## Maddrax-Fantreffen 2026 Event-System

### Baxx für bestätigte Veranstaltungsteilnahme

Admin und Vorstand können unter `/admin/veranstaltungen/{slug}/anmeldungen`
die Teilnahme bereits angemeldeter Mitglieder bestätigen. Im Veranstaltungsformular
lässt sich die Belohnung auf **2 bis 50 ganze Baxx** einstellen; Standard sind **10 Baxx**.
Erst beim Speichern des Status **Archiviert** wird der Betrag einmalig gutgeschrieben.
Die Archivierung wird vor dem Speichern bestätigt.

Empfänger müssen bei der Archivierung im Mitglieder-Team die Rolle Mitglied,
Ehrenmitglied, Kassenwart, Vorstand oder Admin besitzen. Anwärter, Mitwirkende,
Gäste und nicht bestätigte Teilnehmer erhalten keine Baxx. Die Übersicht und der
CSV-Export zeigen bestätigte Teilnahme und tatsächlich vergebene Baxx.

Nach dem ersten Abschluss sind Teilnahme, Betrag und das Löschen von Anmeldungen
gesperrt, auch wenn kein Mitglied vergütet wurde oder das Event wieder veröffentlicht
wird. Wiederholtes Archivieren vergibt keine weiteren Baxx. Veranstaltungen, die
bei Einführung bereits archiviert sind, bleiben dauerhaft ausgeschlossen.
Der Kassenwart behält seine übrigen Verwaltungsrechte; die neuen Schreibaktionen
und die Archivierung sind Admin und Vorstand vorbehalten.

Vor der Nutzung die Migrationen mit `php artisan migrate` ausführen und die Assets
mit `npm run build` erstellen. Bei der Einführung während der Migration keine
Veranstaltungen archivieren.

Die Feature- und Migrationstests heißen `VeranstaltungsBaxxVergabeTest` und
`VeranstaltungsBaxxMigrationTest`. Echte parallele Schreibzugriffe werden mit
`phpunit.veranstaltungs-baxx-mariadb.xml` ausschließlich auf der separaten Datenbank
`omxfc_veranstaltungen_test` geprüft. Diese Datenbank muss vorher angelegt und für
den Testbenutzer freigegeben sein; die Tests setzen sie zurück. Der Browserfall
liegt unter `tests/e2e/veranstaltungs-baxx.spec.js`.

Das Anmeldesystem für das Maddrax-Fantreffen am 9. Mai 2026 bietet:

### Funktionen

- **Öffentliche Event-Seite** (`/maddrax-fantreffen-2026`) mit allen Veranstaltungsdetails
- **Anmeldeformular** mit unterschiedlichen Feldern für Mitglieder und Gäste
- **T-Shirt-Bestellung** mit Größenauswahl und Deadline-Tracking (28.02.2026)
- **Automatische E-Mail-Benachrichtigungen** bei neuen Anmeldungen
- **PayPal-Integration** über PayPal.me-Links (Freunde & Familie)
- **Zahlungsbestätigungsseite** mit Session-Protection für Gäste
- **Admin-Dashboard** (`/admin/fantreffen-2026`) für Vorstand und Kassenwart mit:
  - Statistiken (Teilnehmer, T-Shirts, ausstehende Zahlungen)
  - Filterbare Anmeldungsliste (Mitgliedsstatus, T-Shirt, Zahlung)
  - Toggle-Buttons für Zahlungseingang und T-Shirt-Status
  - CSV-Export aller Anmeldungen

### Konfiguration

Fügen Sie folgende Umgebungsvariablen zur `.env` hinzu:

```env
PAYPAL_ME_USERNAME=OfficialMaddraxFanclub
PAYPAL_FANTREFFEN_EMAIL=vorstand@maddrax-fanclub.de
```

### Preisstruktur

- Mitglieder: Kostenlos (nur Event-Teilnahme)
- Gäste: 5,00 €
- Event-T-Shirt: 25,00 € (für alle)

### Zugriffskontrolle

Das Admin-Dashboard ist nur für Benutzer mit den Rollen `Admin`, `Vorstand` oder `Kassenwart` zugänglich. Die Middleware `EnsureVorstandOrKassenwart` regelt den Zugriff.

## Kompendium-Suche: lexikal und hybrid

Die Typesense-Suche bleibt standardmäßig rein lexikal. Laravel Scout 11.9 kann
optional die native Typesense-Einbettung für eine hybride Volltext-/Semantiksuche
nutzen. Suchmodus und aktive Indexvariante sind absichtlich getrennt: Der Modus
steuert nur die Anfrage, die Variante dagegen Collection-Name und Schema.

```env
KOMPENDIUM_SEARCH_MODE=lexical
KOMPENDIUM_SEARCH_INDEX_VARIANT=lexical
KOMPENDIUM_SEARCH_INDEX_VERSION=1
KOMPENDIUM_SEARCH_EMBEDDING_MODEL=ts/multilingual-e5-large
KOMPENDIUM_SEARCH_TEXT_WEIGHT=1
KOMPENDIUM_SEARCH_SEMANTIC_WEIGHT=2
```

Vor einem Rollout werden RAM-Bedarf und Ergebnisqualität in einer
Staging-Umgebung geprüft. Für den kontrollierten Aufbau werden Suchzugriffe und
schreibende Index-Jobs in einem Wartungsfenster pausiert. Der Suchmodus bleibt
zunächst `lexical`, während `KOMPENDIUM_SEARCH_INDEX_VARIANT=hybrid` gesetzt
wird. Anschließend die Konfiguration leeren und den neuen Index vollständig
aufbauen. Für einen unterbrochenen Import kann der bestehende Index ohne Löschen
mit `php artisan kompendium:rebuild-index --resume` erneut importiert werden:

```bash
php artisan config:clear
php artisan romane:index --fresh
```

Nach erfolgreicher Prüfung der lexikalischen Suche auf dieser Collection werden
Suchzugriffe und Index-Jobs wieder freigegeben. Erst dann wird
`KOMPENDIUM_SEARCH_MODE=hybrid` aktiviert. Ab diesem Zeitpunkt müssen reguläre
Indexierungs- und Löschvorgänge weiter auf dieselbe aktive Hybrid-Collection
zeigen.

Der Index enthält nur Buchstaben und Ziffern. Besteht ein Suchbegriff (oder eine
`OR`-Alternative) nur aus Sonderzeichen, etwa der Name `│┼╟║│▌┤│`, prüft die
Suche deshalb die Originaltexte aller indexierten Romane, begrenzt durch
`kompendium.post_filter.max_candidates_per_request`.

Phrasen, `OR`, `NOT` und Ausschlüsse bleiben absichtlich lexikal, damit deren
bestehende Semantik erhalten bleibt. `KOMPENDIUM_SEARCH_MODE=lexical` ist der
sofortige Kill-Switch: Er deaktiviert nur die Vektorsuche und fragt dieselbe,
weiterhin aktuell gehaltene Hybrid-Collection lexikalisch ab. Dabei darf
`KOMPENDIUM_SEARCH_INDEX_VARIANT` nicht zurück auf `lexical` gestellt werden,
denn die alte Collection ist nach der Migration nur noch ein unveränderlicher
Snapshot und kein synchrones Sofort-Fallback. Ein Schema-Rollback benötigt einen
kontrolliert neu aufgebauten beziehungsweise synchronisierten Zielindex (oder
künftig einen atomaren Typesense-Alias-Wechsel). Suchmodus und Laufzeit werden
ohne zusätzliche personenbezogene Daten im Suchprotokoll erfasst.

Für einen versionsweisen Wechsel bei gleichem lexikalischem Schema kann
`php artisan kompendium:clone-index 2` die bestehende Collection einschließlich
Dokumenten kopieren, prüfen und mit einem internen Snapshot dauerhaft sichern.
Die Typesense-API-Berechtigung muss dafür `operations/snapshot` erlauben.
Das Kommando aktiviert den Klon nicht. Für den Wechsel Suchzugriffe und
indexschreibende Worker im Wartungsfenster anhalten und den Bestand sichern.
Nach dem Klonen Dokumentzahlen, Treffer, Filter und Rechte unter isolierter
Staging-Konfiguration prüfen. Erst dann `KOMPENDIUM_SEARCH_INDEX_VERSION=2`
setzen, die Konfiguration neu laden und Worker neu starten. Den Quellindex
aufbewahren. Nach neuen Schreibvorgängen muss er vor einem Rückwechsel
synchronisiert oder neu aufgebaut werden.

## Abhängigkeiten und Supply-Chain-Prüfungen

Geprüft am **2. Januar 2027**. Produktion, Entwicklung und
Browser-Testserver verwenden ausschließlich das stabile PHP 8.6.1 auf Debian
Trixie. Composer verlangt `~8.6.0`. Die Laufzeitprüfung
[verify-php86.php](tools/ci/verify-php86.php) weist andere PHP-Reihen und
Vorabversionen vor der Paketinstallation zurück; die regulären CI-Jobs wählen
8.6 mit aktiviertem Patchupdate. FPM- und CLI-Images sind mit den verifizierten
Digests der offiziellen stabilen Builds gepinnt.

Das Composer-Update umfasst [Laravel 13.49.0](https://github.com/laravel/framework/releases/tag/v13.49.0),
`php-http/client-common` 2.8.0, `php-http/discovery` 1.22.0 und
`phpunit/php-code-coverage` 14.7.0. Hinzu kommen `league/commonmark` 2.11.2 mit
Korrekturen für PHP 8.6, `spatie/robots-txt` 2.7.3 und
`pestphp/pest-plugin-profanity` 5.0.3. Pest 5.5.0 begrenzt PHPUnit weiterhin auf
13.4.7 und damit ParaTest auf 7.29.0. Laravel benötigt `voku/portable-ascii` 2.x.
Am **28. Dezember 2026** folgten wegen neuer Sicherheitshinweise
`league/commonmark` 2.12.0 ([GHSA-5gh6-chcf-gvwv](https://github.com/thephpleague/commonmark/security/advisories/GHSA-5gh6-chcf-gvwv)),
`php-http/client-common` 2.8.1 ([GHSA-c864-42vw-6fh2](https://github.com/php-http/client-common/security/advisories/GHSA-c864-42vw-6fh2)) und
`php-http/message` 1.17.0 ([GHSA-3586-q26c-8wh6](https://github.com/php-http/message/security/advisories/GHSA-3586-q26c-8wh6)).
Am **30. Dezember 2026** folgten 40 weitere Pakete, darunter
[Laravel 13.50.0](https://github.com/laravel/framework/releases/tag/v13.50.0),
[Guzzle 8.9.1](https://github.com/guzzle/guzzle/releases/tag/8.9.1),
[`league/commonmark` 2.13.0](https://github.com/thephpleague/commonmark/releases/tag/2.13.0),
`masterminds/html5` 2.15.1, `phpunit/php-code-coverage` 14.7.3, Rector 2.9.8 und
die Symfony-Komponenten 8.2.3. Am **2. Januar 2027** folgten
[`league/commonmark` 2.13.3](https://github.com/thephpleague/commonmark/releases/tag/2.13.3),
`intervention/image` 4.4.5, `pestphp/pest-plugin-rector` 5.1.1 und wegen neuer
Sicherheitshinweise [`jfcherng/php-diff` 7.0.5](https://github.com/jfcherng/php-diff/releases/tag/7.0.5)
([GHSA-q9m3-x7h3-ch35](https://github.com/jfcherng/php-diff/security/advisories/GHSA-q9m3-x7h3-ch35),
[GHSA-rf74-rwwc-vjxp](https://github.com/jfcherng/php-diff/security/advisories/GHSA-rf74-rwwc-vjxp)).
maryUI 2.9.11 verlangt noch Diff 6.x, für das es keine Korrektur gibt. Ein Alias in
`composer.json` (`7.0.5 as 6.16.3 || ^7.0.5`) erlaubt die neue Hauptversion. Die einzige
Verwendung in maryUI ruft `DiffHelper::calculate()` mit zwei Zeichenketten auf;
dieser Aufruf ist in Version 7 unverändert. `laravel/passkeys` 0.3.1 begrenzt
`web-auth/webauthn-lib` auf 5.3.x. Das Composer-Lockfile wird mit Composer 2.11.4
erzeugt, weil ältere Versionen die Angaben `published-time` entfernen.
Die Audits aller drei Lockfiles melden keine bekannten Sicherheitslücken.

Die [offizielle Laravel-Supporttabelle](https://laravel.com/php/docs/13.x/releases#support-policy)
führt für Laravel 13 die PHP-Versionen 8.3 bis 8.6 auf.

Node 26.15.1 behebt die kritische Lücke `CVE-2026-143945`. Zusammen mit npm
12.2.3 läuft es für den Asset-Build und den Vite-Dev-Server
auf [Alpine 3.25](https://alpinelinux.org/releases/). BusyBox 1.38.0-r13 behebt dort die
Befunde `CVE-2026-38753`, `CVE-2026-38754` und `CVE-2026-38755`, die den Wechsel
zuvor verhindert hatten. Grype 0.124.0 meldet für die neu gebaute Node-Stage keine
behebbaren hohen oder kritischen Befunde. Das nginx-Image basiert weiterhin auf
Alpine 3.24, weil upstream noch keine 3.25-Variante veröffentlicht.
Die Linux-Tests verwenden weiterhin Node aus Trixie Slim.

Docker übernimmt das Phar aus dem [Minimalimage des Composer-Projekts](https://getcomposer.org/doc/00-intro.md#docker-image).
Der Image-Digest ist fixiert. Docker und CI prüfen vor der Verwendung dieselbe
[SHA-256-Prüfsumme für Composer 2.11.4](https://getcomposer.org/download/).

Alle 14 externen GitHub Actions verwenden den vollständigen Commit-SHA ihres
jeweils aktuellen Releases. Build und Scan verwenden [Buildx 0.39.1](https://github.com/docker/buildx/releases/tag/v0.39.1)
und das per Digest fixierte [BuildKit 0.35.2](https://github.com/moby/buildkit/releases/tag/v0.35.2).
Die SSH-Action lädt [drone-ssh 1.8.7](https://github.com/appleboy/drone-ssh/releases/tag/v1.8.7).
Nur die beiden Coverage-Jobs behalten bei Pull Requests die Git-Zugangsdaten
für das Nachladen des Basis-Commits. Dockerfiles, CI und Deployment verwenden nginx
1.31.11 mit sechs Sicherheitskorrekturen und MariaDB 13.1.2. PHP-FPM und PHP-CLI
verwenden den aktuellen stabilen PHP-8.6.1-Digest ihrer jeweiligen Variante.
Typesense 30.2 ist das aktuelle stabile Release und erhält beim Build die
verfügbaren Ubuntu-Sicherheitsupdates.
[nginx-Sicherheitshinweise](https://nginx.org/en/security_advisories.html),
[MariaDB 13.1](https://mariadb.com/resources/blog/announcing-mariadb-community-server-13-1-ga),
[Typesense-Releases](https://github.com/typesense/typesense/releases/latest).

Das npm-Lockfile enthält `laravel-vite-plugin` 3.2.2, Playwright 1.66.1,
Chart.js 4.6.5, Three.js 0.188.0, [jsdom 31.3.0](https://github.com/jsdom/jsdom/releases/tag/v31.3.0)
und [Vite 8.4.6](https://github.com/vitejs/vite/releases/tag/v8.4.6). Die
Fontsource-Schriften liegen in Version 6 vor und werden nur noch als WOFF2
ausgeliefert. Die ARIA-Regressionstests bestehen mit Playwright 1.66.1 in
Chromium, Firefox und WebKit. Die Playwright-Overrides halten Runner
und Browser-Core auf derselben Version. Die Navigationssuche blendet den
geschlossenen Dialog über `display` aus, damit Firefox das Suchfeld auch beim
erneuten Öffnen per Strg+K fokussiert.
[Playwright 1.66.0](https://github.com/microsoft/playwright/releases/tag/v1.66.0),
[Firefox-Regression](https://github.com/microsoft/playwright/issues/44135).

Playwright 1.66 beendet seinen lokalen Server beim Schließen der
Standardeingabe. Bei der Composer-Installation der Entwicklungsabhängigkeiten
hält ein Kompatibilitätsfix für Pest Browser 5.3.0 diesen Eingabestrom bis zum
Testende offen. [prepare-pest-browser.php](tools/testing/prepare-pest-browser.php).

Vite 8.4 bildet importierte JSON-Daten in der V8-Coverage anders ab. Der
Baseline-Vergleich beschränkt die Auswertung auf ausführbaren JavaScript-Code.
Die RPG-Tests lesen weiterhin dieselbe JSON-Fixture. Die Coverage-Prüfung
vergleicht global, pro Quelldatei und für unveränderte Quellpositionen.
Typography 0.5.20 benötigt weiterhin den Selector-Parser-Override auf 7.2.1.

Bei der Prüfung am 12. Dezember bestanden 4.887 PHP-Tests bei 84 bestehenden
Skips, 634 separate MariaDB-Tests und 628 Vitest-Tests. Chromium bestand
293 End-to-End-Tests bei zwei Skips. Der vollständige Firefox-Lauf hatte
291 bestandene Tests, zwei Skips, einen instabilen Navigationsfokus und einen
fehlgeschlagenen mobilen Profil-Tour-Test. Nach der Fokuskorrektur bestanden
alle 22 Navigationsfälle in Chromium und Firefox. Der mobile Profil-Tour-Test
bestand bei der isolierten Wiederholung in Firefox.

Am 15. Dezember bestanden 4.902 PHP-Tests bei 84 übersprungenen Fällen,
639 separate MariaDB-Tests und 172 Node-Tests. Alle 632 Vitest-Tests bestanden
unter Windows und Linux. Der Linux-Lauf erfüllt die bisherigen Coverage-Grenzen.
In Chromium und Firefox bestanden alle 36 ausgewählten Playwright-Fälle für
Anmeldung, Dashboard und Navigation. Die sechs ARIA-Fälle über Chromium,
Firefox und WebKit, fünf Vitest-Browsertests und der Pest-Browsertest für
das Livewire-Modal bestanden ebenfalls.

Am 22. Dezember bestanden 5.014 PHP-Tests bei 86 übersprungenen Fällen,
641 separate MariaDB-Tests, 172 Node-Tests und 789 Vitest-Tests. Chromium und
Firefox bestanden jeweils 322 End-to-End-Tests bei zwei Skips. Die sechs
ARIA-Fälle, fünf Vitest-Browsertests, der Pest-Browsertest und beide
Mutation-Gates (100 %) bestanden ebenfalls.

Am 23. Dezember bestanden 5.036 PHP-Tests bei 86 übersprungenen Fällen,
641 separate MariaDB-Tests, 177 Node-Tests, 811 Vitest-Tests und fünf
Chromium-Browsertests mit Vitest. PHPStan, die Architekturtests und die
PHP-8.6-Kompatibilitätsprüfung liefen fehlerfrei. Mit `php-code-coverage`
14.7.0 ließen sich zwei Testberichte zusammenführen und als Clover-XML ausgeben.

MarkerCluster ist auf das stabile Release 2.0.0 umgestellt, das Leaflet 1.9
weiterhin unterstützt. Der Maddraxiversum-Kartenaufbau verwendet dafür den
ES-Modul-Export `MarkerClusterGroup`, verzichtet auf das entfallene
`MarkerCluster.css` und vergibt deutsche Screenreader-Bezeichnungen für Cluster.
Leaflet selbst bleibt auf 1.9.4; Leaflet 2.0 liegt nur als Beta vor.

Die PHP-Modernisierung umfasst typisierte Konstanten, readonly-Eigenschaften und
geeignete readonly-Klassen, Constructor Promotion, Override-Attribute, native
Array-Suche und Prädikate sowie PHP-8.6-`clamp()` an geprüften Begrenzungen.
Die Navigation verwendet `array_all()` und eine lineare Normalisierung mit dem
Pipe-Operator. Rector prüft jetzt sämtliche eigenen PHP-Bereiche einschließlich
Migrationen, Sprachdateien, Tests und Werkzeugen. PHPStan bleibt auf Level 10 und
prüft zusätzlich die Datenobjekte unter `app/Data`.

Partielle Funktionsanwendung wurde gegen PHP und Parser geprüft, wird aber noch
nicht im Anwendungscode eingesetzt. Bei der damaligen Prüfung brach der
Scope-Resolver von Rector 2.8.5 dabei ab. Dynamische oder möglicherweise vertauschte Grenzen
bleiben gezielt bei `min()/max()`; `clamp()` würde hier neue Exceptions auslösen.
Ein zusätzlicher Regressionstest schützt insbesondere verbleibende HTTP-Budgets
unter einer Sekunde. Die Geldnormalisierung erhält mit einer expliziten
Whitespace-Liste ihre bisherige Eingabegrammatik, obwohl PHP 8.6 Form Feed nun
standardmäßig trimmt.

`Time\Duration` wurde für die HTTP-Budgets geprüft. Die bestehenden Schnittstellen
verwenden Sekundenwerte und monotone `hrtime()`-Fristen; zusätzliche Objekt- und
Einheitenkonvertierungen bringen hier keinen Vorteil. Eloquent-/Livewire-Felder
behalten ihre Framework-Zugriffsverträge. Eigene unveränderliche Datenobjekte
werden über readonly-Eigenschaften abgesichert; zusätzliche Property Hooks oder
asymmetrische Setter sind dafür nicht erforderlich.

Verbleibende Bindungen werden unter folgenden Bedingungen aufgehoben:

| Bindung | Bedingung für das nächste Update |
| --- | --- |
| PHPUnit 13.4.7 und ParaTest 7.29.0 | Ein stabiles Pest-Release erlaubt neuere Versionen im gemeinsamen Test- und Plugin-Graphen. |
| Alias für Diff 7.0.5 | maryUI erlaubt `jfcherng/php-diff` 7.x; danach entfällt der direkte Eintrag in `composer.json`. Bis dahin bei neuen 7.x-Versionen den Alias mitziehen. |
| WebAuthn 5.3.x | `laravel/passkeys` erlaubt `web-auth/webauthn-lib` 6.x. |
| Portable ASCII 2.x | Laravel unterstützt die nächste Hauptversion von `voku/portable-ascii`. |
| Selector-Parser-Override 7.2.1 | Typography löst regulär einen aktuellen kompatiblen Parser auf; npm-Auflösung, Audit und Tests bestehen ohne Override. |
| npm-interne Sicherheitspatches | Ein stabiles npm bündelt entsprechend korrigierte Versionen von `glob`, `ip-address`, `minimatch`, `postcss-selector-parser` und `tar`. |
| Xdebug 3.6.0alpha1 nur für Tests | Ein stabiler PHP-8.6-Treiber besteht Coverage-, Mutation- und TIA-Prüfungen; Quellstand und Prüfsumme werden gemeinsam aktualisiert. |

Die Gegenprüfungen verwenden die offiziellen Paketmetadaten von
[Packagist](https://packagist.org/) und der [npm-Registry](https://www.npmjs.com/)
sowie die oben verlinkten Upstream-Fehlerberichte. Integritätspins in Lockfiles,
Image-Digests und Action-SHAs bleiben für reproduzierbare Installationen erhalten.

Die bisherigen PHP-Coverage-Untergrenzen bleiben unverändert. Die PHP-8.6-Abnahme
umfasst 4.824 erfolgreiche Tests, 84 bestehende Skips und 24.692 Assertions.
Die acht vollständigen Testgruppen wurden gegen alle 4.896 ursprünglichen Fälle
abgeglichen; zwölf zusätzliche Regressionstests bestehen mit den bestehenden
Fällen ihrer betroffenen Dateien. Sie schützen unter anderem OAuth-Fehler,
ungültige API-Antworten, fehlende Bewertungen und Snapshots sowie Cache-Filter.
Die drei MariaDB-Suiten bestehen separat mit zusammen 631 Fällen ohne Skips.
Alle 628 Vitest-Tests bestehen unter Windows und Linux mit identischen Messdaten.

| Coverage-Metrik | Frisch gemessener Ausgangsstand | PHP-8.6-Abnahme |
| --- | ---: | ---: |
| PHP-Zeilen | 88,87 % | 88,99 % |
| PHP-Methoden | 73,92 % | 74,23 % |
| JavaScript-Zeilen | 89,17 % | 89,17 % |

Der kürzere modernisierte Code enthält weniger ausführbare Zeilen. Die Prüfung
bewahrt die Abdeckung insgesamt, je Datei und an unveränderten Quellstellen;
alle drei bisherigen PHP-Vergleichsbasen bestehen. Die JavaScript-Baseline wird
auf den unter beiden Plattformen bestätigten höheren Stand angehoben.
Beide Mutation-Gates bestehen weiterhin mit 100 %.

Die PHP-Coverage-/Mutation-Abnahme verwendet die ausdrücklich freigegebene
Testausnahme Xdebug 3.6.0alpha1. Stabiles Xdebug 3.5.3 und PCOV 1.0.12 unterstützen
PHP 8.6 noch nicht. [install-xdebug.sh](tools/ci/install-xdebug.sh) fixiert den
offiziellen Commit und die SHA-256-Prüfsumme des Quellarchivs. Ein zusätzliches
Gate prüft die tatsächlich geladene Version und den aktiven Coverage-Modus.
Der Treiber wird ausschließlich in CI und im Docker-Target `test-coverage`
geladen. Produktions-, Entwicklungs- und Browserimages enthalten ihn nicht.
Die Test-Speichergrenze beträgt für die inzwischen knapp 4.900 Fälle 1 GiB;
CI erfasst die PHP-Coverage in zwei Shards mit je einem Pest-Prozess pro
Prozessorkern. Das Coverage-Zeitbudget beträgt wegen des langsameren temporären
Treibers 60 Minuten pro Shard; der reguläre Lauf ohne Coverage behält 30 Minuten.
Der lokale Abnahmevergleich verteilt denselben vollständigen Testbestand auf acht
kleinere Gruppen. Fehler, fehlende Tests und Coverage-Verluste bleiben blockierend.
[Xdebug-Releases und PHP-Unterstützung](https://xdebug.org/download).

Die Image-Nachprüfung vom **20. November 2026** verwendet das offizielle
Linux-Grype **0.122.1** wie die CI. Die vollständig neu gebauten Images liefern
folgende Paketzuordnungen; Befunde ohne verfügbaren Fix gelten weiterhin als offen:

| Image | Critical | High | Davon mit verfügbarem Fix |
| --- | ---: | ---: | ---: |
| PHP-FPM-Basis / Production (je Image) | 42 | 296 | 0 |
| Composer-Buildstage | 0 | 5 | 0 |
| Node-Buildstage | 0 | 0 | 0 |
| nginx / MariaDB / Typesense (je Image) | 0 | 0 | 0 |
| Browser-Testimage mit Entwicklungswerkzeugen | 147 | 1.020 | 336 |

Bei der November-Prüfung erfüllten Produktion und die geprüften Service-Images
die Grenze für behebbare High-/Critical-Befunde. Von den Befunden im damaligen
Browser-Testimage betrafen 244 das gebündelte Firefox. Weitere 92 Zuordnungen
betrafen unbenutzte Windows-PHPStan-DLLs im Linux-Testimage.

Container Security scannt die Node-Buildstage einschließlich der Pakete, die
npm selbst bündelt. Das Produktions-Image übernimmt die gebauten Assets aus
`public/build`. npm audit und Dependency Review prüfen die JavaScript-Pakete.
Der Deploy-Workflow scannt die fertigen Images.

Bei der vorherigen Abnahme bestanden Chromium und Firefox mit jeweils 293
erfolgreichen Fällen und zwei bestehenden Skips. Der VIP-Autoren-Validierungstest wartet
beim Öffnen des Livewire-Formulars nun auf den exakt benannten Submit-Button und
besteht auch in WebKit. Der zusätzliche vollständige WebKit-Lauf enthält
277 erfolgreiche Fälle, zwei Skips und 16 Fehler bei UI-Interaktionen und
Fokusführung und erhält keine Freigabe. Chromium und Firefox bleiben die
verpflichtende CI-Matrix; die Prüfungen werden nicht abgeschwächt.

Der lokale frische TIA-Graphaufbau besteht mit 4.824 Tests und 24.692 Assertions
in rund 35 Minuten. Die vollständige Baseline und alle 4.824 gespeicherten
Ergebnisse wurden validiert. Die Refresh-Tests stellen das vom Command gesetzte
PHP-Zeitlimit nach jedem Fall wieder her; ihre 22 Fälle bestehen mit 159 Assertions.
Der abschließende Linux-Node-Lauf besteht mit allen 140 Fällen ohne Skips.
Auch die neue CI-Laufzeitprüfung einschließlich
Composer-Skripten, Plattformanforderungen, Laravel-Caches und 334 kompilierten
Blade-Views besteht bei unverändertem Manifest und Lockfile.
`nextcloud/` ist vom gesamten Upgrade ausgenommen.

Die Meetingverwaltung nutzt maryUIs Feld-Popovers jetzt auch für die Zählweise
der Woche im Monat und den Start eines Wochenrhythmus. Aktivitätsfilter leiten
ihre Farben direkt aus `aria-pressed` ab. Die neue axe-Regel
`label-content-name-mismatch` prüft sichtbare Formularbeschriftungen; Ladeanzeigen
werden zusätzlich im Hochkontrastmodus getestet.

Laravel 13.37 liefert bei `ScheduledTaskFailed` die Laufzeit in Sekunden. Der
automatisch entdeckte Listener `LogScheduledTaskFailure` protokolliert dazu
Taskkennung, Laufzeit (gegebenenfalls `null`) und Exception-Typ. Befehlsargumente
und Exception-Nachrichten werden dabei nicht übernommen; Laravel meldet die
Exception bereits separat und stellt die Korrelation über den Logging-Kontext her.
Für die konfigurierte Standardqueue lässt sich die Fehlerliste gezielt mit
`php artisan queue:failed --queue=default` eingrenzen; beim Einsatz einer anderen
Queue ist deren tatsächlicher Name zu verwenden.

Auch das Werkzeug für die JS-Coverage-Badge ist als Dev-Abhängigkeit exakt im
Lockfile gepinnt (`make-coverage-badge` 1.2.0). Der Workflow verwendet die lokale
Installation mit `npm exec --no` und lädt dabei keine zusätzliche CLI nach.

Der Deploymenthelfer führt den Wechsel von MariaDB 12.3 oder 13.0 auf 13.1.2 automatisch
auf einem separaten Datenvolume durch. Nach dem privaten Datenbankdump wird der
alte Server mit `innodb_fast_shutdown=0` sauber beendet. Erst nach geprüftem
Shutdown wird sein vollständiges Datenvolume schreibgeschützt auf das neue
Volume kopiert. `MARIADB_AUTO_UPGRADE` aktualisiert dort die Systemtabellen samt
zusätzlicher Systemtabellensicherung. Das bisherige Volume und das alte Image
bleiben für den Rückweg erhalten. Beide Image-Workflows prüfen den Upgrade- und
Rollback-Pfad mit echten MariaDB-Images; Testdaten, Unicode, Benutzerrechte,
Views, Routinen, Events und Fremdschlüssel müssen erhalten bleiben. Die produktive
`docker-compose.yml` liegt auf dem jeweiligen Host.
Der Deploymenthelfer übernimmt die tatsächlichen Compose-Dateien und den
Projektnamen des laufenden App-Containers und ergänzt ein geprüftes Image-Overlay.
App, Queue, Scheduler, MariaDB, Typesense und Nginx verwenden dadurch die gescannten Digests.
Die Image-Prüfung vergleicht jeden dieser sechs Dienste im aufgelösten
Compose-JSON-Modell. Die Ausgabe von `config --images app` enthält auch
Dependency-Images und eignet sich deshalb nicht für einen Einzelvergleich.
Ein CI-Test mit echtem Docker Compose und PHP prüft diese Abhängigkeiten und
weist falsche Images für jeden Dienst zurück. Die private Compose-Konfiguration
wird dabei nicht geloggt; Deploymentfehler nennen die betroffene Phase.
Der Datenbank-Preflight akzeptiert MariaDB 12.3.x, 13.0.0–13.0.2 und 13.1.0–13.1.2.
Patchupdates innerhalb der 13.1-Reihe nutzen das aktive Datenvolume.
Unbekannte Versionen und Downgrades werden vor dem Anhalten blockiert.
Die Anwendung startet erst nach erfolgreichem Upgrade und geprüfter Datenbankversion.
Folge-Deployments übernehmen das tatsächlich verwendete Datenvolume.
Vor dem Anhalten müssen sämtliche Pflichtchecks derselben
aktuellen Revision erfolgreich sein. Private Datenbackups, alte Image-Tags und
Codevolumes sichern den Rückweg. Die Sicherungen liegen auf dem Server unter
`.deployment/backups/<UTC-Zeit>/`; `compose.yml` und `images.yml` halten die
vorherige Konfiguration fest. Ein App-Rollback benötigt ein kompatibles
Datenbankschema. `database-volumes.meta` erfasst das alte und neue Datenvolume
für die Aufbewahrung. Der Helfer unterstützt sowohl ein gemeinsames Storage-Mount
als auch separate Mounts für `storage/app`, `storage/framework` und `storage/logs`.
Typesense-Backups und Wiederherstellungen übernehmen den vorhandenen Datenpfad
(`/data` oder `/typesense-data`).

Bei einem Deploymentabbruch vor dem Containerwechsel startet der Fehler-Trap
die bisherigen Dienste wieder und beendet den Wartungsmodus. Nach dem Wechsel
stellt er die alte Anwendung samt Codevolume und Images wieder her. Beim Wechsel der MariaDB-Reihe
startet die alte MariaDB auf ihrem unveränderten ursprünglichen Datenvolume;
beim Patchupdate wird der Datenbankdump in ein separates Volume eingespielt.
Das Typesense-Archiv wird ebenfalls in ein separates Datenvolume eingespielt.
Die Datenvolumes des fehlgeschlagenen Deployments bleiben zur Diagnose erhalten.
HTTP-Zugriffe und Hintergrundschreibvorgänge bleiben bis zum Abschluss der
Healthchecks angehalten; die Laravel-Healthroute `/up` ist währenddessen erreichbar.
Scheitert auch die Wiederherstellung, meldet der Workflow den privaten Backup-Pfad
und hält den Wartungsmodus für eine manuelle Wiederherstellung aktiv.

Nach einem erfolgreichen Deployment entfernt der Helfer Rollback-Tags,
nicht mehr referenzierte Code- und Datenbankvolumes und private Backup-Verzeichnisse, die älter
als sieben Tage sind. Der neueste Rollback-Satz, laufende beziehungsweise gestoppte
Container und Ressourcen der weiterhin aufbewahrten Sätze bleiben erhalten.
Als aktive Compose-Eingaben verwendete Backups werden ebenfalls aufbewahrt.
Auf der häufig aktualisierten Testinstanz bleiben unabhängig vom Alter höchstens
die drei neuesten Rollback-Sätze erhalten (`rollback-limit` in `deploy.yml`, `0` =
kein Mengenlimit); ältere Sätze werden samt Datenbankdump vorzeitig entfernt.
Mit den Rollback-Tags gibt der Helfer auch die per Digest gezogenen Images frei,
sofern weder ein Container noch ein anderer Tag sie verwendet.
Die Bereinigung erfasst auch eindeutig erkannte Backups älterer Deployments;
unbekannte oder manuell angelegte Verzeichnisse bleiben erhalten.

Die Lockfiles sind verbindlich. Vor einem Merge von Dependency-Updates laufen
mindestens folgende Prüfungen:

```bash
composer validate --strict
composer audit --locked --abandoned=fail
composer check-platform-reqs --lock
npm ci
npm install-scripts ls
npm audit --package-lock-only --audit-level=moderate
```

`npm audit signatures` bestätigte am 15. Dezember 2026 die Signaturen von
167 Paketen der Anwendung und acht Paketen für den npm-Sicherheitspatch.
Die CI führt die Signaturprüfung ergänzend aus. Fehlen Attestierungen in der
Registry, laufen die verbindlichen Lockfile-Audits weiterhin unabhängig davon.

Composer blockiert Advisories, aufgegebene Pakete und Malware bereits während
der Auflösung. Dependabot verzögert normale Patch-, Minor- und Major-Releases
gestaffelt, während Security-Updates von diesem Cooldown unberührt bleiben.
Container-Basis- und Service-Images sind versions- und digestgenau gepinnt und
werden bei Änderungen sowie wöchentlich gescannt. Lockfile-Audits laufen auch
wöchentlich, auf `main` und manuell. Dependabot überwacht zusätzlich den
Playwright-Dockerfile unter `docker/` und die Compose-Service-Images.

Auch npm 12.2.3 selbst erhält über `docker/patch-npm-security.sh` überprüfte
Sicherheitskorrekturen für seine gebündelten Abhängigkeiten. Deren eigenes Lockfile
unter `docker/npm-security/` wird separat auditiert und durch Dependabot überwacht.
Der Patch installiert `glob` 15.0.21, `ip-address` 10.7.8, `minimatch` 11.0.33,
`postcss-selector-parser` 7.2.1 und `tar` 8.2.5 mit exakten Versionen und Lockfile-Integrität. Die notwendigen
Major-Updates schließen Befunde, deren Korrekturen in neueren Versionsreihen
liegen. Deshalb meldet `npm ls --global --all` im gepatchten Image für
`glob`, `minimatch` und `tar` Versionskonflikte mit den ursprünglichen
Anforderungen von npm. Ein temporärer Adapter verbindet die Stream-Aufrufe
von npm 12.2.3 mit der API von tar 8. Die Node-Buildstufe wird im
Container-Sicherheitsworkflow erfasst.
[tar-Advisory](https://github.com/advisories/GHSA-7c32-79xj-j3jp),
[glob-Advisory](https://github.com/advisories/GHSA-c6wh-w8c3-cv3g),
[minimatch-Advisory](https://github.com/advisories/GHSA-c859-jr93-m5j4),
[postcss-selector-parser-Advisory](https://github.com/advisories/GHSA-67xj-gfww-g738).

Der Service-Image-Scan verwendet dieselbe Regel wie der Produktionsscan:
Hohe und kritische Befunde mit verfügbarem Fix blockieren die CI. Befunde ohne
Fix bleiben als Warnung, in der Job-Zusammenfassung und im vollständigen
JSON-Artefakt sichtbar; sie gelten damit nicht als behoben. Die Berichte werden
auch bei einem fehlgeschlagenen Sicherheitscheck für 14 Tage gespeichert.
Auch für PHP-FPM und das PHP-CLI-Image der Browsertests baut der Check jetzt
die tatsächlich verwendeten Stufen samt OS-Updates und Erweiterungen. Die
ungeänderten Upstream-Images werden zusätzlich separat erfasst.
Scanner- und Datenbankfehler führen weiterhin zum Abbruch. Das selbst gebaute
Typesense-Image wird zusätzlich auf sämtliche hohen und kritischen Befunde
geprüft und bei solchen Befunden blockiert.

Der Linux-Scan vom **15. Dezember 2026** mit Grype 0.122.1 und der
Datenbank vom 14. Dezember erfasst die folgenden Paketzuordnungen.
Ein einzelner Sicherheitshinweis kann mehrere Pakete betreffen.

| Neu gebautes Image | Critical | High | Davon mit verfügbarem Fix |
| --- | ---: | ---: | ---: |
| Composer, Node, nginx, Typesense, MariaDB | 0 | 0 | 0 |
| PHP-FPM-Basis und Production (je Image) | 26 | 220 | 0 |
| PHP-CLI für Browsertests | 17 | 167 | 0 |

Die 246 hohen und kritischen Zuordnungen im Produktionsimage betreffen 69
unterschiedliche Sicherheitshinweise. Grype nennt für die hohen und kritischen
Befunde der PHP-Images keine korrigierten Paketversionen. Die Befunde bleiben
offen und in der CI sichtbar. Ob der Anwendungscode die betroffenen Funktionen
erreicht, wurde hier nicht geprüft.

Die Nachprüfung vom **16. Dezember 2026** baut das Produktionsimage ohne Cache
neu. Grype 0.122.1 meldet 26 kritische und 234 hohe Zuordnungen, keine davon mit
verfügbarem Fix. Das Debian-Sicherheitsupdate für `shadow` (`CVE-2026-150246`,
1:4.17.5-0+deb13u1) übernimmt bereits das `apt-get upgrade` im Dockerfile, da
Deployment und Container-Scan ohne Build-Cache bauen.

Für MariaDB meldet Grype einen niedrigen und einen mittleren Befund mit Fix
für das Übergangspaket `coreutils`. Laut `dpkg -L coreutils` enthält es nur
Dokumentation. Das installierte `gnu-coreutils` entspricht bereits der von
Grype genannten Version 9.7-3ubuntu2.1. Die Paketverwaltung von Ubuntu 26.04
bietet für beide Pakete kein weiteres Update an.

Die Nachprüfung vom **24. Oktober** bestätigt **3.923 erfolgreiche PHP-Tests**
(43 bestehende Skips), **552 Vitest-Tests**, **85 Node-Tests**, **410 MariaDB-Tests**
und den Pest-Browser-Test für Vorschau-Modals. PHPStan, Rector, Pint und die
Architekturprüfungen bestehen. Die Zeilenabdeckung bleibt bei **87,09 % PHP**
und **87,55 % JavaScript**; die globalen und dateibezogenen Coverage-Grenzen
bleiben unverändert. Die zehn im Baxx-/Workflow-Refactoring eingeführten Klassen
erreichen weiterhin **226/226 abgedeckte Zeilen**. Die Abnahme umfasst außerdem
strenge Composer-Validierung, Plattformprüfung, beide Paketmanager-Audits und
einen erfolgreichen Produktionsimage-Build mit den aktualisierten Lockfiles.
Die vollständigen Chromium- und Firefox-Läufe bestehen mit jeweils **271
erfolgreichen Tests und zwei bestehenden Skips**.

Die Aktualisierung vom 18. Oktober wurde mit strenger Composer-Validierung, Plattformprüfung,
Composer-/npm-Audits, 3.619 erfolgreichen PHP-Fällen (35 bestehende Skips), 451
Vitest-Tests, 80 Linux-Deploymenttests, den drei MariaDB-Suiten, Vite-/Docker-Builds
und den unveränderten Coverage-Untergrenzen geprüft. Die Browserabnahme umfasst
vollständige Chromium-/Firefox-Läufe und erfolgreiche gezielte Nachprüfungen
nach Accessibility-Korrekturen. maryUI-Tabs/-Sortierung, Hochkontrast und der reparierte
Drawer bestehen zusätzlich unter WebKit. Die realen Serviceprüfungen bestätigen
MariaDB-Initialisierung, Persistenz und Upgrade/Rollback, Typesense-Snapshot/Suche
sowie nginx/PHP-Routing, Assets, Dateischutz und queryfreie Accesslogs.

Beim früheren Upgrade vom 11. Oktober war die PHP-Suite nicht vollständig grün: Der isolierte
Lauf enthielt 3571 erfolgreiche, 35 übersprungene und 37 fehlgeschlagene Tests.
Ein Teil der Fehler betraf versionierte Testdaten, die der Docker-Build
absichtlich ausschließt. Mit Kopien dieser Daten lieferten die sieben betroffenen
Testklassen sowohl im bisherigen Image als auch mit den neuen Abhängigkeiten
identische Ergebnisse: 170 erfolgreich, 26 fehlgeschlagen. Die damaligen Befunde
betrafen den Romantausch, darunter einen fehlenden `title`-Schlüssel und ein
fehlendes `wire:navigate`. Die erneute vollständige PHP-Abnahme im folgenden
Testrefactoring ist erfolgreich; Messbedingungen und Ergebnisse sind dort
dokumentiert.

## Verbindliche CI-Prüfung

Der Workflow [CI Verification](.github/workflows/ci.yml)
prüft die stabile PHP-8.6-Laufzeit, Paketinstallation, Plattformanforderungen,
Anwendungsstart und Laravel-Caches. Manifest, Lockfile und Paketmetadaten müssen
dabei unverändert bleiben. Die Root-Anforderung muss ausschließlich die stabile
PHP-8.6-Reihe freigeben; Plattformsimulationen und ignorierte
Plattformanforderungen bleiben ausgeschlossen.

Der Pflichtcheck **CI erforderlich** wartet bei Pull Requests, Pushes auf main
und Merge Queues zusätzlich auf die erfolgreichen regulären PHP-, JavaScript-
und Playwright-Workflows. Deren PHP-Qualität, Coverage, MariaDB-, Pest-Browser-,
Chromium- und Firefox-Prüfungen werden nicht nochmals ausgeführt. Die Zuordnung
prüft Ereignis, Workflow und Revision; der explizite Laufname hält auch den
tatsächlich getesteten PR-Merge-Commit fest. Ergebnisse vor einer Änderung des
PR-Zielbranches können dadurch keine aktuelle Freigabe ersetzen. Fehlende,
abgebrochene oder fehlgeschlagene Testläufe geben den Pflichtcheck nicht frei.
Antwortet die GitHub-API mit HTTP 500, 502, 503 oder 504, wiederholt der
Pflichtcheck die betroffene Abfrage bis zu dreimal nach 5, 15 und 30 Sekunden.
Eine längere Wartezeit aus `Retry-After` hat Vorrang. Alle Versuche zählen zum
gemeinsamen Zeitlimit von 110 Minuten. Bleibt die API unerreichbar, schlägt
der Pflichtcheck fehl.
Bei mehreren Läufen entscheidet der validierte Startzeitpunkt des letzten
Versuchs (`run_started_at`), nicht die bei Wiederholungen unveränderte Lauf-ID.
Ein später wiederholter älterer Lauf verdrängt dadurch einen früheren Erfolg
einer höheren Lauf-ID. Fehlende oder widersprüchliche Versuchsdaten blockieren
die Freigabe; bei gleichen Startzeiten haben Fehler und laufende Versuche Vorrang.
Coverage-Übernahme und Deployment verwenden dieselbe Auswahlregel.

Die täglichen und manuellen Laufzeitdiagnosen heißen **PHP Runtime Diagnostics**
und ersetzen keinen Pflichtcheck. Die regulären Testworkflows bieten weiterhin
tägliche und manuelle vollständige Prüfungen. Ereignisspezifische
Concurrency-Gruppen verhindern, dass Diagnosen einen Push-Lauf verdrängen.
Die bestehenden Release-Warteketten, Sicherheitsprüfungen, Mutationstests,
Performance-Messungen und die TIA-Graph-Erzeugung bleiben erhalten.

Das GitHub-Ruleset
[Secure main](https://github.com/McNamara84/omxfc-vereinswebseite/settings/rules/4508779)
verlangt zusätzlich zu **CI erforderlich** alle 21 zugrunde liegenden PHP-,
JavaScript- und Browser-Jobkontexte. Damit blockiert auch eine Wiederholung
einzelner Tests den Merge unmittelbar, wenn der Sammelcheck bereits erfolgreich
abgeschlossen ist. Die acht PHP-Jobs umfassen beide Shards, statische Analyse,
die drei Datenbankprüfungen, Modal-Vorschau und Coverage; hinzu kommen der
JavaScript-Job und die zwölf Chromium-/Firefox-Jobs.
Die vollständigen Namen und ihre Bindung an die GitHub-Actions-App stehen in
[required-status-checks.json](.github/required-status-checks.json). Änderungen an
Jobnamen oder der Matrix müssen diese Liste und das aktive Ruleset gemeinsam
aktualisieren. Die Datei dokumentiert die erforderlichen GitHub-Einstellungen;
GitHub übernimmt sie nicht automatisch. Ein Node-Test vergleicht die Liste mit
den tatsächlichen Jobnamen und Matrixkombinationen. Alle übrigen Schutzregeln
bleiben erhalten. Tägliche und manuelle Diagnosen ersetzen **CI erforderlich**
nicht; der historische Name **PHP 8.6 erforderlich** ist kein Pflichtcheck mehr.

Alle Workflows sind nach ihrer Aufgabe benannt; PHP- und Werkzeugversionen stehen
in der Laufzeitkonfiguration statt in dauerhaften Checknamen:

| Workflow | Aufgabe |
| --- | --- |
| [CI Verification](.github/workflows/ci.yml) | Laufzeit, unveränderte Abhängigkeiten und gemeinsame Freigabe der Testworkflows |
| [PHP Tests and Quality](.github/workflows/phpunit.yml) | PHP-Analyse, funktionale Tests, MariaDB, Browser-Regression und Coverage |
| [JavaScript Tests](.github/workflows/vitest.yml) | Vitest, Node-Prüfungen, Browser-Pilot und Ressourcenlecks |
| [Browser Tests](.github/workflows/playwright.yml) | Accessibility und vollständige Chromium-/Firefox-Matrix |
| [Dependency Security](.github/workflows/dependency-review.yml) | Änderungen am Abhängigkeitsgraphen sowie Composer-/npm-Audits |
| [Container Security](.github/workflows/service-image-scan.yml) | Gebaute Containerstufen und Datenbank-Upgradepfade prüfen |
| [Mutation Tests](.github/workflows/mutation.yml) | Wirksamkeit der fachlichen Assertions durch Mutationen prüfen |
| [Test Impact Baseline](.github/workflows/tia-baseline.yml) | Abhängigkeitsgraph für gezielte lokale Wiederholungen nachts und manuell erzeugen |
| [Homepage Performance](.github/workflows/performance-benchmark.yml) | Homepage-Ladezeiten getrennt von funktionalen Tests messen |
| [Deployment](.github/workflows/deploy.yml) | Images bauen und prüfen; `main` auf die Testinstanz, veröffentlichte Releases in die Produktion ausrollen |

`composer test:compatibility` prüft den eigenen PHP-Bestand einschließlich
Sprachdateien mit PHP-8.6-AST- und nativen Syntaxprüfungen auf veraltete Nutzung.
Die Pipeline prüft zusätzlich kompilierte Blade-Views. PHPUnit, Laravel- und
native PHP-Logs erfassen Deprecations auch in Unterprozessen und Browserphasen.
Logs und Browserdiagnosen werden 14 Tage als Artefakte aufbewahrt.

## Tests & Qualitätssicherung

Der isolierte Coverage-Service baut den geprüften Treiber ohne lokale PHP-Installation:

```powershell
docker compose -f docker-compose.tests.yml build php-coverage node
docker compose -f docker-compose.tests.yml run --rm -T --no-deps assets
docker compose -f docker-compose.tests.yml run --rm -T --no-deps php-coverage composer test:coverage
```

Messdaten landen im Hostverzeichnis `coverage/`. Zusätzlich zu den bisherigen
Untergrenzen schützt `tests/coverage-baselines/php86-modernization-before.json`
den frisch gemessenen Zustand vor dieser Modernisierung. Diese Baselines werden
bei späteren Änderungen nicht abgesenkt.

Für Windows und Docker gibt es einen eigenen Test-Stack. Er kopiert die aktuellen
Quellen in kurzlebige Container und verwendet native Linux-Abhängigkeiten. Die
Entwicklungsdatenbank und Entwicklungscontainer werden dabei nicht verwendet.
Mitversionierte Buchdaten und das Protokoll-PDF werden als Testfixtures kopiert.
SQLite-Tests laufen im Speicher; die drei MariaDB-Suiten erhalten eigene
Testdatenbanken in einem flüchtigen MariaDB-Container ohne freigegebenen Hostport.
Dateibasierte SQLite-Browser-Tests benötigen zusätzlich die `sqlite3`-CLI für
Laravels Schema-Dump. Development- und Playwright-PHP-Images enthalten sie;
der reguläre Playwright-Workflow prüft ihre Verfügbarkeit ebenfalls.

```powershell
# Einmalig und nach Änderungen an Abhängigkeiten oder Testimages:
npm ci
docker compose -f docker-compose.tests.yml build php node browser

# Kurze Entwicklungsrunde: reine PHP-Unit-Tests, alle Vitest-Tests,
# portable Node-Prüfungen. Dies ist eine Teilmenge der vollständigen Suite.
npm run test:fast

# Alle regulären lokalen Prüfungen einschließlich MariaDB, Architektur,
# Deploymenthelfer, Playwright und Pest-Browser-Regression:
npm run test:all

# PHP allein; weitere Pest-Argumente werden weitergereicht:
node tools/testing/run.mjs php --filter=Kompendium
node tools/testing/run.mjs unit
node tools/testing/run.mjs mariadb

# Ausschließlich den eigenen Test-Stack und dessen Asset-Cache aufräumen:
docker compose -f docker-compose.tests.yml down --volumes
```

Der vollständige Einstieg baut die Frontend-Assets einmal in einem eigenen
Docker-Volume. Er benötigt dafür keinen PHP-Vendor-Baum auf Windows und verändert
keine Entwicklungs-Assets. Ein Testfehler beendet den Ablauf mit dessen Exitcode.
Die manuell gestarteten MariaDB-Container bleiben bis zum Aufräumen verfügbar.
Bei jedem Containerstart werden auch die aktuellen Quellen aus `public/`
übernommen und inzwischen gelöschte statische Dateien entfernt. Das separat
gemountete `public/build` und generierte Assets in `public/vendor` bleiben erhalten.
Für eine vorhandene vollständige Host-Installation kann `TEST_RUNTIME=host`
gesetzt werden; die Deploymenthelfer benötigen eine Linux-Shell mit PHP und Node.
Die zusätzlichen Sandbox-, Screenshot- und Typesense-Prüfungen bleiben opt-in.
Die vollständige Node-Prüfung übergibt das Dateimuster als einzelnes Argument.
Der festgelegte [Node-26-Test-Runner](https://nodejs.org/api/test.html#running-tests-from-the-command-line)
löst es selbst auf und benötigt dafür keine Shell; Subprozess-Tests prüfen die
Dateiauswahl und die Weitergabe von Fehlern.

Die isolierten Docker-Testcontainer erzeugen beim Start einen zufälligen
Laravel-Schlüssel. Playwright erzeugt bei Bedarf ebenfalls einen Schlüssel und
reicht ihn gemeinsam an Seeder, Webserver und Testprozesse weiter. Ein bereits
übergebener `APP_KEY` wird beibehalten. Feste Testschlüssel werden nicht eingecheckt.

`tests/Unit` enthält jetzt 33 Dateien ohne Laravel-TestCase. 68 bisherige
Unit-Dateien mit Framework-Abhängigkeiten liegen unter `tests/Integration`;
ihre Testfälle bleiben erhalten. `RefreshDatabase` seedet die Standardfixtures
beim Aufbau des Schemas und stellt sie anschließend per Transaktions-Rollback
wieder her. Eigene Seeder einzelner Fachtests bleiben bestehen. Das statische Inventar in
`tests/test-suite-inventory.json` kann mit
`node tools/testing/inventory.mjs tests/test-suite-inventory.json` erneuert werden.
Es erfasst auch die Titelvorlagen von `test.each` und `it.each`, jeweils einmal
pro Deklaration; die Zahl der zur Laufzeit erzeugten Datensätze steht im Testbericht.
Die PHP-Attribute werden ohne verschachtelte Regex-Wiederholungen ausgewertet;
ein begrenzter Subprozess-Test schützt vor dem von CodeQL erkannten Backtracking.

Vitest verwendet standardmäßig zwei Worker. Mit `VITEST_WORKERS=1` lässt sich
ein serieller Diagnosevergleich durchführen. `npm run test:changed` und TIA sind
zusätzliche lokale Einstiege; im PR laufen weiterhin alle funktionalen Prüfungen.

Mit Vitest 5.1 stehen folgende zusätzliche Einstiege zur Verfügung:

| Befehl | Verwendung |
| --- | --- |
| `npm run test:watch` | Node-/jsdom-Tests im Watch-Modus bearbeiten. |
| `npm run test:failed` | Zuletzt fehlgeschlagene Tests erneut ausführen; ohne vorherige Fehler erfolgreich beenden. |
| `npm run test:browser` | Den Chromium-Pilot für native Dialoge, Tastaturbedienung und Fokus der Navigationssuche ausführen. |
| `npm run test:incremental` | **Experimentell, lokal:** Tests seit dem letzten Lauf auswählen (`--since-last-run`). |
| `npm run test:trace` | **Experimentell, lokal:** Async-Warteschritte bei Fehlern als Trace-Timeline anzeigen. |

`test:incremental` verwendet einen lokalen Cache und Dateizeitstempel; der erste
Lauf zeichnet die Abhängigkeiten auf. Neue, zuvor nicht geladene Dateien oder
zurückgesetzte Zeitstempel können einen vollständigen Lauf erfordern. Vor dem
Abschluss einer Änderung bleiben `npm run test:coverage` und
`npm run test:coverage:check` die verbindliche Prüfung. CI und `test:fast`
aktivieren die neuen experimentellen Optionen nicht.

Der Browser-Pilot benötigt keinen Laravel-Server und keine Datenbank. Chromium
wird passend zum festgeschriebenen Playwright installiert:

```sh
node node_modules/playwright/cli.js install chromium
npm run test:browser

# Im vorhandenen Docker-Teststack, nach Neubau des Browser-Images:
docker compose -f docker-compose.tests.yml build browser
docker compose -f docker-compose.tests.yml run --rm -T --no-deps browser npm run test:browser
```

Die schnellen Node-/jsdom-Suiten bleiben eigenständig. `test:all` führt zusätzlich
den Browser-Pilot aus; die bestehenden Playwright-E2E-Projekte prüfen weiter die
vollständige Anwendung. Der Pilot verwendet echte Dialog- und Fokus-APIs sowie
stabile Browser-Assertions. Die experimentellen Import-Map-Mocks sind ausdrücklich
abgeschaltet. Bei Fehlern zeichnet der stabile Trace View die relevanten Schritte
auf. Der Browserbericht liegt unter `test-results/vitest-browser/index.html`,
Fehleranhänge unter `test-results/vitest-browser/attachments/`. Der zusätzliche
HTML-Coverage-Bericht liegt unter `coverage/index.html`; die bisherigen JSON-Berichte
und geschützten Coverage-Untergrenzen bleiben maßgeblich.

Die CI prüft npm-Installationsmeldungen und überwacht Testprozesse mit
`tools/testing/check-deprecations.mjs`. Node-Deprecations werden mit
`--throw-deprecation` und `--trace-deprecation` zu Fehlern; bekannte
Deprecation-Warnformate aus Vitest, Vite und Browserbibliotheken führen ebenfalls
zum Fehler. Gewöhnliche Konsolenwarnungen bleiben zulässig. Lokal kann dieselbe
Prüfung direkt vor einen Node-Aufruf gesetzt werden:

```sh
node tools/testing/check-deprecations.mjs --run node_modules/vitest/vitest.mjs run --config vitest.config.js
```

Der nachweislich doppelte PayPal-Sichtbarkeitstest ist in `spenden.spec.js`
abgedeckt. Der Homepage-Zeitmessungslauf wird separat über
`npm run test:e2e:benchmark` und den bisherigen Performance-Workflow ausgeführt.

Die Coverage-Untergrenzen in `tests/coverage-baselines/` stammen aus vollständigen
erfolgreichen Läufen vor dem Refactoring. PHP umfasst unverändert den Anwendungscode
unter `app`; JavaScript behält den bisherigen V8-Quellenumfang. PHP-Zeilen und
vollständig abgedeckte Methoden sowie JS-Zeilen, Statements, Functions und Branches
dürfen insgesamt und je Datei nicht sinken. Für unveränderte Quellen muss zudem
jede zuvor abgedeckte Stelle weiterhin abgedeckt sein. Der Vergleich verwendet
ungerundete Zähler. Fehlende Berichte und weiterhin vorhandene Quelldateien ohne
Messdaten führen zum Fehler. Tatsächlich gelöschte Quellen entfallen auch aus der
globalen Vergleichsbasis, damit ihre Entfernung den verbleibenden Quellen keine
Regression zuschreibt. Unverändert umbenannte Quellen behalten anhand ihres
Quellhashs die bisherige Abdeckung je Datei und Stelle. Im PR wird
zusätzlich die Baseline des Zielbranches geprüft; eine abgesenkte Baseline im PR
kann den Vergleich daher nicht umgehen. Änderungen an abgedeckten Quellen
erfordern zusätzlich die fachliche Prüfung der bisherigen Testverträge.

```sh
# JavaScript nach npm run test:coverage:
npm run test:coverage:check

# PHP mit Xdebug nach composer test:coverage:
php tools/testing/php-coverage.php coverage/php-snapshot.json coverage/php.php
node tools/testing/check-coverage.mjs tests/coverage-baselines/php.json coverage/php-snapshot.json
```

`npm run test:coverage:check` erzeugt den JS-Snapshot aus dem zuvor gemessenen
`coverage/coverage-final.json` neu und prüft ihn mit demselben Gate wie die CI.
Fehlende Messdaten führen zum Fehler, auch wenn noch ein älterer Snapshot vorliegt.

PHP-Coverage wird in CI aus den beiden regulären Pest-Shards zusammengeführt;
ein zusätzlicher vollständiger PHP-Coverage-Lauf entfällt. Die PHP-13-Serialisierung
wird mit dem installierten Coverage-Merger verarbeitet, der Laufzeit und Treiber
der Shards abgleicht. PHP-Artefakte werden ausschließlich aus demselben Workflow
geladen; die versionierten Referenzen sind JSON. Vitest läuft pro Ereignis einmal
mit Coverage. Für main erzeugt dieser Lauf auch das JS-Badge. Der gemeinsame
Badge-Publisher übernimmt Bericht und Badge ausschließlich aus dem erfolgreichen
Vitest-Push-Lauf derselben main-Revision; ein zweiter Vitest-Lauf entfällt.
Die beiden Badges werden weiterhin gemeinsam veröffentlicht. Mutation und
Leckdiagnosen laufen auf main oder regelmäßig. Die Browsermatrix umfasst weiterhin Chromium und Firefox, nun
mit sechs getrennten Jobs pro Browser und jeweils einem Worker: Die Kartentests
(`feature-lifecycle.spec.js`, `maddraxiversum-states.spec.js`) brauchen zwei Drittel
der Laufzeit und werden über `PLAYWRIGHT_SUITE=maps` testweise auf vier Jobs verteilt,
alle übrigen Dateien über `PLAYWRIGHT_SUITE=other` auf zwei. Neue PR-Pushes
brechen veraltete Prüfungen ab; main-Läufe werden nicht auf diese Weise abgebrochen.

Im lokalen Docker-Vergleich mit PHP 8.5.11, denselben Abhängigkeiten und
Reihenfolgen-Seed 23 sank der vollständige PHP-Lauf ohne Coverage von 463,66 auf
212,71 Sekunden, rund 54 %. Alle 3643 bisherigen Fälle bleiben
erhalten; hinzu kommen zwei Fälle zur Fixture-Isolation und ein reiner Unit-Test.
Der abschließende Lauf enthält 3611 erfolgreiche Fälle und dieselben 35
SQLite-bedingten Skips; die MariaDB-Suiten
bestehen separat mit 286, 21 und 8 Fällen ohne Skips. JS-Coverage blieb unter
Windows und Linux identisch. Zwei wiederholte Windows-Vergleiche mit warmem Cache
und allen 450 Vitest-Fällen benötigten mit einem Worker 33,95/33,53 Sekunden und
mit zwei Workern 17,71/16,87 Sekunden. Der Linux-Vergleich mit Coverage benötigte
31,32/16,49 Sekunden; dort ist Cache-Aufwärmung enthalten.
Tatsächliche PR-Gesamtzeit, Queue-Zeit und
Runner-Minuten müssen nach dem ersten CI-Lauf dieser Änderung verglichen werden.
Die lokalen Messungen stammen aus Docker Desktop mit 16 CPUs und etwa 15,6 GiB RAM.

Die Browserprüfungen behalten ihre fachlichen Assertions. Der dreifache
Rassenwechsel im RPG-Editor benötigt unter Linux-WebKit gemessene 40 Sekunden;
nur dieser Fall erhält dort 60 Sekunden Testbudget.
Die vier Erweiterungsfälle verwenden beim Wechsel zwischen Basisdaten und
Editor native Mausklicks mit den normalen Stabilitätsprüfungen und prüfen
zusätzlich, dass der Weiter-Button sichtbar ist. Alle Eingaben und fachlichen
Assertions bleiben erhalten. Die Fokusprüfung beginnt
mit definierter Maus- und Fokusposition und prüft zusätzlich den tatsächlichen
Fokus. Der Theme-Test wartet vor dem Zurücksetzen der Präferenzen auf seine
Initialisierungshilfe und prüft seine Bedingungen ohne Abhängigkeit von
Animation Frames. Die beiden Theme-Wechsel erhalten nur unter WebKit 60 Sekunden,
da Trace-Aufzeichnungen dort einzelne Browseraufrufe mit etwa fünf Sekunden zeigen.
Formularnavigationen werden vor nachfolgenden Prüfungen ausdrücklich abgewartet;
Login- und Speicheraktionen verwenden eindeutige Formularselektoren.
Der Trace des JavaScript-freien NPC-Tests zeigt, dass WebKit bereits beim
Probe-Klick des gemeinsamen Locator-Helfers das Formular absendet. Native
Einzelklicks verhindern dort eine zweite Aktion auf dem bereits verlassenen
Formular; die wiederholte Fixture-Prüfung bleibt vollständig erhalten.
Der Clipboard-Test wartet auf das tatsächliche Ergebnis statt einer festen Pause,
der Taratze-Test auf die von Alpine ergänzten Formulardaten und der Feedback-Audit
auf den initialisierten Checkbox-Namen. Alle bisherigen fachlichen und
Accessibility-Assertions bleiben bestehen.

Der Coverage-Vergleich deckte außerdem zwei bisher beiläufig geprüfte Fälle auf.
Der bestehende 3D-Downloadtest prüft nun alle unterstützten MIME-Typen mit festen
Formaten statt einer zufälligen Factory-Auswahl. Ein zusätzlicher reiner Unit-Test
sichert ab, dass eine leere Dashboard-ID-Liste ohne Datenbankzugriff eine leere
Collection ergibt. Die PHP-Untergrenze umfasst 25806 von 30018 Zeilen und 1994
von 2926 vollständig abgedeckten Methoden. Der neue Bericht erreicht 25808 Zeilen
und 1995 Methoden, ohne zuvor abgedeckte Stellen zu verlieren.
Die JS-Untergrenzen betragen 3167/3758
Zeilen, 3493/4202 Statements, 893/1037 Functions und 2131/3014 Branches.
Die Playwright-Konfigurationsprüfungen setzen ihren lokalen beziehungsweise
CI-Modus ausdrücklich und stellen danach alle geänderten Umgebungsvariablen
wieder her. Mit dem zusätzlichen CI-Vertrag enthält Vitest 451 Fälle und deckt
in beiden Modi identisch 2136 Branches ab. Die Laufzeitmessungen oben stammen
weiterhin aus den ursprünglichen 450 Fällen.
Die Testzuordnung, Messbedingungen und Abnahmen stehen in
`tests/refactoring-results.json`.
Bei der Abnahme reproduzierte bestehende Anwendungsfehler mit separaten
Folgeaufgaben stehen in [tests/KNOWN_APPLICATION_ISSUES.md](tests/KNOWN_APPLICATION_ISSUES.md).
Die Browserabnahme kombiniert vollständige Läufe mit gezielten Nachläufen der
abschließenden Fixture-Korrekturen. Für WebKit ergibt diese Abnahme 226 erfolgreiche
Fälle, zwei bestehende manuelle Export-Skips und den bekannten Menüfehler.
Der vollständige lokale Browserbefehl meldet diesen Fehler weiterhin; die Prüfung
bleibt streng. Die einzelnen Läufe sind im Messbericht getrennt ausgewiesen.

| Zweck                        | Befehl |
|------------------------------|--------|
| Vollständige Pest-Suite      | `composer test` |
| Tests zweimal auf Instabilität prüfen | `composer test:stability:repeat` |
| Fehlgeschlagene Tests einmal diagnostisch wiederholen | `composer test:stability:retry` |
| PHP-Tests im Docker-Stack    | `npm run docker:dev:test:php` |
| Frische TIA-Basis aufzeichnen | `composer test:tia:fresh` |
| Nur betroffene Tests mit TIA | `composer test:tia` |
| Abgedeckte Mutationen prüfen | `composer test:mutate` |
| Pest-PHPStan (geprüfte Testbereiche) | `composer test:types` |
| Pest-Rector-Migration prüfen | `composer test:rector` |
| Architektur- und Security-Regeln | `composer test:arch` |
| Profanity-Scan               | `composer test:profanity` |
| Pest-Browser-Regression      | `./vendor/bin/pest tests/Browser/ModalBackdropPreviewTest.php` |
| JavaScript-Tests (Vitest)    | `npm run docker:dev:test:js` |
| Komponenten-Tests (Vitest im Docker-Container) | `npm run docker:dev:test:vitest` |
| End-to-End-Checks mit Docker-PHP 8.6 | `npm run test:e2e:docker` |
| Isolierte ARIA-/axe-Probe vor Browser-Upgrades | `npm run test:e2e:aria` |
| Reihenfolgeabhängigkeiten mit Seed prüfen | `npm run test:e2e:shuffle -- 12345` |
| Vitest-Ressourcenlecks prüfen | `npm run test:leaks` |
| Deploymenthelfer und Releasechecks prüfen | `npm run test:deployment` |
| Interner Typesense-Snapshot (isolierter Server) | `php vendor/bin/pest tests/Integration/TypesenseInternalSnapshotTest.php --do-not-record-test-run-history` |
| Modal-Screenshot-Export mit Docker | `npm run test:e2e:modal-screenshots:docker` |
| Code-Style (Laravel Pint)    | `./vendor/bin/pint` |

Die schnellen Standard-Checks laufen auf SQLite `:memory:`. Vitest 5.1 trennt sechs reine Node-Testdateien von 37 DOM-Testdateien; der Chromium-Pilot läuft separat. Die zusätzliche Ressourcenleckprüfung läuft auf main und regelmäßig. Die Runtime verwendet MariaDB, Typesense, Nginx und Queue. TIA verwendet unter PHP 8.6 den fixierten Xdebug-Testtreiber. Mutation Testing verwendet Xdebug im Coverage-Modus. Die Composer-Skripte aktivieren den Coverage-Modus bei installiertem Xdebug automatisch. Der Mutation-Job erzwingt für die derzeit 130 Mutationen einen Score von 100 % und läuft auf main, wöchentlich und manuell. Der explizite Anwendungspfad erhält die korrekte Pfadauflösung unter Windows. `phpunit.tia.xml` enthält ausschließlich funktionale Pest-Tests. Der Workflow `tia-baseline.yml` zeichnet nachts um 02:47 UTC und bei manuellem Start auf `main` mit `composer test:tia:fresh` eine neue Baseline auf und veröffentlicht sie als Artefakt. Er läuft nicht bei jedem Push, weil der ungeteilte Xdebug-Lauf über 40 Minuten dauert. Eine bis zu einen Tag alte Baseline bleibt gültig; `composer test:tia` führt dann entsprechend mehr betroffene Tests aus. Dabei werden keine ältere Baseline und keine GitHub-CLI-Authentifizierung benötigt. Lokale TIA-Läufe mit `composer test:tia` können diese Baseline über die authentifizierte GitHub CLI laden; `composer test:tia:fresh` baut sie lokal neu auf. Die vollständige Suite bleibt Pflicht.
Die Pest-Diagnosen `test:stability:repeat` und `test:stability:retry` verwenden getrennte Prozesse: Repeat führt den gewählten Umfang zweimal aus, Retry wiederholt ausschließlich fehlgeschlagene Fälle. Frühere Fehler bleiben im Protokoll sichtbar; diese Zusatzprüfungen ersetzen keinen regulär erfolgreichen Testlauf.
Die Playwright-Suite nutzt mit `npm run test:e2e:docker` standardmäßig den `playwright-php`-Service aus `docker-compose.dev.yml` und startet damit einen isolierten PHP-8.6-Container mit SQLite-Support für die Browser-Suite.
Der Export der Modal-Vorschau-Screenshots ist bewusst an `PLAYWRIGHT_CAPTURE_MODAL_SCREENSHOTS=1` gekoppelt; das Docker-Skript `npm run test:e2e:modal-screenshots:docker` setzt diese Flag automatisch, während normale CI- und lokale Playwright-Läufe keine dauerhaften Screenshot-Artefakte erzeugen.

Externe Test- oder Sandbox-Credentials gehören ausschließlich in `.env.docker.dev.local` und niemals in versionierte Dateien.

Für den separat ausgeführten Snapshot-Integrationstest `TYPESENSE_INTEGRATION_HOST`
und `TYPESENSE_INTEGRATION_API_KEY` auf eine isolierte Typesense-30.2-Instanz setzen.

Der Test-Stack verwendet Pest 5.5.0, PHPUnit 13.4.7, ParaTest 7.29.0 und Pest-PHPStan 5.4.1 mit den kompatiblen Pest-5-Plugins. PHP 8.6 erfüllt die Mindestanforderung von Pest 5 (PHP 8.4). Das Pest-Agent-Plugin darf ausschließlich lokal auf einem geprüften Arbeitsbaum ohne Produktions-Credentials verwendet werden. Automatisch erzeugte Änderungen werden wie Fremdcode geprüft und durch die normalen Tests abgesichert.

Die PHP-Tests verwenden funktionale Pest-Tests, benannte beziehungsweise gebundene Datasets und nach Bedarf lokale Fixture-Traits. Fünf abstrakte Fixture-Basen erhalten die gesonderten Transaktions-Lifecycles. Konventionen und die Zuordnung der bisherigen Prüffälle stehen in [tests/README.md](tests/README.md) und [tests/pest-migration-map.json](tests/pest-migration-map.json). `composer test:mutate:core` ergänzt das bisherige 100-%-Mutation-Gate um Geld- und RPG-Kostenregeln und läuft auch bei Pull Requests. TIA umfasst Unit-, Feature- und reguläre Integrationstests; MariaDB-Parallelzugriffe, Browsertests und der manuelle Typesense-Test behalten eigene Läufe.

## Deployment

Für das Deployment steht ein mehrstufiger Dockerfile bereit:

1. **Node-Build-Stage** kompiliert die Vite-Assets mit Node 26.15.1 und gepatchtem npm 12.2.3 (`npm ci` + `npm run build`).
2. **Gemeinsame PHP-Basis** installiert die produktions- und testrelevanten PHP-Extensions.
3. **Production-Target** installiert Composer-Abhängigkeiten ohne Dev-Pakete, kopiert die Anwendung sowie die vorgerenderten Assets und setzt korrekte Dateiberechtigungen.
   Besitzer und Modus werden schon beim Kopieren gesetzt: Ein späteres `chown -R` oder `chmod -R`
   über die Anwendung würde die rund 7 GB Kartenkacheln als zweiten Layer speichern. Die
   Node-Build-Stage lässt die Kacheln aus, und der Produktionsscan liest das Image direkt aus
   der Registry, damit der Speicherplatz des CI-Runners reicht.
4. **Development-Target** installiert zusätzlich Dev-Abhängigkeiten und dient als Basis für `docker-compose.dev.yml`.

Bei klassischen Deployments sollten Sie mindestens folgende Schritte automatisieren:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Stellen Sie sicher, dass `APP_URL` in der `.env` auf die öffentlich erreichbare URL zeigt und dass ein Queue-Worker für zeitkritische Prozesse aktiv ist.

### Testinstanz und Releases

Der Workflow [Deployment](.github/workflows/deploy.yml) kennt zwei Ziele auf
demselben Server:

| Auslöser | Ziel | Stack auf dem Server |
|----------|------|----------------------|
| Push auf `main` | [test.maddrax-fanclub.de](https://test.maddrax-fanclub.de) (GitHub-Environment `test`) | `/opt/stacks/omxfc-test`, Container `maddrax-test-*` |
| Veröffentlichtes GitHub-Release (keine Vorabversion) | [maddrax-fanclub.de](https://maddrax-fanclub.de) (GitHub-Environment `production`) | `/opt/stacks/omxfc`, Container `maddrax-*` |

Änderungen landen nach dem Merge auf `main` also zuerst auf der Testinstanz.
Für ein Produktivdeployment wird ein Release mit neuem Tag (z. B. `v1.21.0`)
auf einen bereits auf `main` geprüften Commit veröffentlicht, normalerweise den
aktuellen Stand von `main`:

```bash
gh release create v1.21.0 --target main --generate-notes
```

Vor dem Ausrollen prüft der Workflow, dass der Release-Commit in `main` enthalten
ist und alle Release-Gates (PHP, JavaScript, Browser, Abhängigkeiten, Mutation,
Container, CI, CodeQL) für genau diesen Commit erfolgreich waren. CodeQL läuft
als verwaltetes Default-Setup und wird über die Check-Runs `Analyze (…)` des
Commits geprüft: Eine fehlgeschlagene Analyse blockiert beide Ziele, ein Release
braucht zusätzlich mindestens eine abgeschlossene Analyse. Ein Tag auf einem
Zwischencommit ohne eigene Push-Läufe oder CodeQL-Analyse wird nach zehn Minuten
abgelehnt.
Als Vorabversion markierte Releases werden nicht produktiv ausgerollt. Beide
Ziele haben getrennte Concurrency-Gruppen; ein laufendes Testdeployment blockiert
kein Release.

Die Testinstanz:

- ist durch Basic Auth in Traefik geschützt (`/opt/stacks/traefik/auth/omxfc-test.htpasswd`,
  Zugangsdaten liegen nur für den Server-Admin lesbar in dessen Home-Verzeichnis unter `omxfc-test-zugang.txt`) und sendet
  `X-Robots-Tag: noindex, nofollow`. Nur `/up` bleibt für den Healthcheck offen.
- verwendet die Compose-Datei [deploy/test-instance/compose.yml](deploy/test-instance/compose.yml)
  mit eigenem Projektnamen, eigenen Volumes, Netzwerk und Rollback-Tags
  (`omxfc-test-rollback:*`). Sie ist eine Vorlage für `/opt/stacks/omxfc-test`;
  dort liegen wie bei der Produktion zusätzlich `.env.production` und eine Kopie
  von `deploy/nginx/laravel.conf`. Fehlt diese, bricht das Deployment vor jeder
  Downtime ab.
- wurde am 12.12.2026 einmalig mit einer Kopie der Produktionsdatenbank und von
  `storage/app` befüllt. Sie enthält daher echte Mitgliederdaten.
- versendet keine Mails (`MAIL_MAILER=log`) und hat Maddraxikon-Sync,
  -Verknüpfung, -Auszeichnungen, -Bewertungen sowie Cover- und
  Bildersuche-Synchronisation abgeschaltet. Datenbank- und Typesense-Zugangsdaten
  unterscheiden sich von der Produktion.

Den Datenstand der Testinstanz neu aus der Produktion zu übernehmen, ist ein
bewusster manueller Schritt (Dump aus `maddrax-db` in `maddrax-test-db`
einspielen, danach `sessions` und `jobs` leeren und
`php artisan kompendium:rebuild-index` in `maddrax-test-app` ausführen).

Der GitHub-Deployment-Workflow nutzt ab Laravel 13.25 den globalen
Queue-Pause-Mechanismus. Vor dem Containerwechsel nimmt der Worker keine neuen
Jobs mehr an und wird mit einem großzügigen Timeout beendet. Die neuen Worker
starten nach Migrationen und Cacheaufbau; die Pause wird erst nach erfolgreichen
Healthchecks aufgehoben. Beim ersten
Deployment von einer älteren Laravel-Version wird die Pause per Feature-Check
übersprungen.

Nach erfolgreich abgeschlossenen Healthchecks bereinigt der Workflow abgelaufene
Rollback-Sätze einschließlich ihrer Tags, unbenutzten Codevolumes und privaten
Backups. Der neueste Satz und die letzten sieben Tage bleiben erhalten, auf der
Testinstanz höchstens die drei neuesten Sätze; aktive
Compose-Eingaben und referenzierte Ressourcen werden geschützt. Zusätzlich werden
alte, unreferenzierte Images dieses Repositories entfernt. Datenbank-, Typesense-
und Storage-Volumes werden durch diese Bereinigung nicht entfernt.

### Hochgeladene Bilder

Beim Upload legt die Anwendung kleinere WebP-Fassungen neben das Original. Die
Datenbank enthält weiterhin nur den Pfad des Originals:

| Upload | Fassungen |
|--------|-----------|
| Profilfoto | `-large` (höchstens 1200 px), `-medium` (320 × 320), `-small` (128 × 128) |
| AG-Logo | `-medium` (höchstens 800 × 480) |
| Fanfiction-Bild | `-large` (1280 px breit), `-small` (640 px breit) |
| Romantausch-Foto | `-large` (höchstens 1600 px), `-medium` (höchstens 800 px), `-small` (320 × 320) |

Bilder über 40 Megapixel und Dateien, die sich nicht verkleinern lassen, lehnt
das Formular mit einer Meldung ab. Von animierten GIFs zeigen die Fassungen das
erste Einzelbild.

Fehlende Fassungen, etwa von älteren Uploads, ergänzt dieser Befehl. Mit
`--dry-run` zählt er nur:

```bash
php artisan images:create-variants
```

Das Deployment führt ihn nach dem Ende des Wartungsmodus aus. Bis eine Fassung
existiert, zeigen die Seiten das Original. Schlägt ein Bild fehl, nennt das
Protokoll Art, ID, Pfad und Ursache, und das Deployment läuft weiter.

`deploy/nginx/laravel.conf` liefert die Fassungen mit einem Jahr Browser-Cache
aus. Das Deployment ersetzt diese Datei nicht: Nach Änderungen muss sie in
`/opt/stacks/omxfc-test` und `/opt/stacks/omxfc` von Hand kopiert und Nginx neu
geladen werden.

## Nützliche Artisan-Befehle

| Zweck | Befehl |
|-------|--------|
| Server starten | `php artisan serve` |
| Datenbankmigrationen ausführen | `php artisan migrate` |
| Migrationen rückgängig machen | `php artisan migrate:rollback` |
| Datenbank frisch aufsetzen | `php artisan migrate:fresh` |
| Route-Cache leeren | `php artisan route:clear` |
| Application-Cache leeren | `php artisan cache:clear` |
| Romane indexieren | `php artisan romane:index` |
| Romane neu indexieren | `php artisan romane:index --fresh` |
| Romandaten aller Serien aus dem Maddraxikon abrufen und atomar übernehmen | `php artisan books:refresh` |
| Abruf der Hauptserie als prüfbaren Kandidaten vorbereiten | `php artisan books:refresh --series=maddrax --dry-run` |
| Vorhandene Romandaten aller Serien aus Snapshots oder bisherigen JSON-Dateien importieren | `php artisan books:import` |
| Rezensionen importieren | `php artisan reviews:import-old --fresh` |
| Alle Serien crawlen (Maddrax, Hardcover, Mission Mars, 2012, Das Volk der Tiefe, Die Abenteurer) | `php artisan crawlnovels` |
| "Mission Mars"-Romane crawlen | `php artisan crawlmissionmars` |
| "2012"-Mini-Serie crawlen | `php artisan crawl2012` |
| "Das Volk der Tiefe"-Romane crawlen | `php artisan crawlvolkdertiefe` |
| "Die Abenteurer"-Romane crawlen | `php artisan crawlabenteurer` |
| Hardcover crawlen | `php artisan crawlhardcovers` |
| Sitemap generieren | `php artisan sitemap:generate` |
| Mitgliederkarte aktualisieren | `php artisan member-map:refresh` |
| Öffentlichen Vereinskalender initial füllen oder aktualisieren | `php artisan calendar:refresh` |
| Alle Queues kontrolliert pausieren | `php artisan queue:pause --all` |
| Globale Queue-Pause aufheben | `php artisan queue:resume --all` |

Weitere Befehle stehen über `php artisan list` zur Verfügung.

### Vereinskalender und Nutzungsstatistik

`/termine` zeigt die nächsten sechs Monate aus zwei Quellen. Für Online-Treffen
führt die Tabelle `meetings`, die auch `/treffen` und die Kommandozentrale nutzen.
Gepflegt wird sie unter „Treffen verwalten“. Öffentlich erscheinen nur Titel und
Zeiten aktiver Treffen. Alle anderen Termine kommen aus dem Google-Kalender. Ein
Google-Termin entfällt, wenn am selben Tag ein Treffen mit passendem Titel
stattfindet. Dafür muss ein Titel mit dem anderen beginnen („CHATDRAX“ und
„CHATDRAX 2.0“).

Google-Termine liest die Seite ausschließlich aus dem Cache. Der
Scheduler lädt den öffentlichen iCalendar-Feed alle 15 Minuten. Webserver und
Scheduler müssen denselben persistenten Cache nutzen. Nach der ersten
Installation oder nach dem Leeren des Caches kann `php artisan calendar:refresh`
die Liste sofort füllen. Bei Abruffehlern bleibt der letzte Stand höchstens
24 Stunden verfügbar. Nach 30 Minuten erscheint ein Warnhinweis. Fehlt der
Cache-Eintrag, bleibt der externe Link zu Google Kalender nutzbar.

Für die Migrationen `2026_12_26_120000_aggregate_visit_statistics` und
`2026_12_26_120100_aggregate_kompendium_search_statistics` ist ein
Wartungsfenster ohne Schreibzugriffe auf beide Statistiken erforderlich.
Sie prüfen jeweils die Summen und entfernen anschließend die zugehörigen
Einzelprotokolle. Das Kompendium zählt Suchanfragen nach Tag, Quelle und
Ergebnis sowie hybride Suchen und Laufzeiten ab einer Sekunde. Suchtexte,
Konten, Rollen und genaue Zeitpunkte werden nicht übernommen.

Aus den Summen lassen sich die Einzelprotokolle nicht wiederherstellen.
Rückfall und Löschung vorhandener Sicherungen vorab klären. Der
[Umsetzungsplan](docs/plans/datenschutz-umsetzungsplan.md) beschreibt die Prüfungen.

### Romandaten aus dem Maddraxikon aktualisieren

Für den nächtlichen Abruf stehen `php artisan books:refresh` und der
kompatible Einstieg `php artisan crawlnovels` zur Verfügung. Beide aktualisieren alle Serien.
`php artisan books:refresh --series=maddrax` beschränkt den Abruf auf die
Hauptserie. `books:import` übernimmt bereits vorhandene Daten und ruft das Wiki
nicht ab.

Die Artikelliste stammt aus den Kategorien des Maddraxikons einschließlich ihrer
Folgeseiten. Neue Zyklen wie Blackout ab Band 700 benötigen keine zusätzliche
Bandgrenze oder Namensliste. Noch nicht angelegte Artikel werden nicht angefragt;
angekündigte neue Romane mit künftigem Erscheinungsdatum werden ab ihrem
Erscheinungstag in `Europe/Berlin` übernommen. Bewertungen sind dafür nicht
erforderlich. Die Rezensionen ordnen Zyklen nach ihren Bandnummern, neueste zuerst.

Jede Serie wird einzeln geprüft und freigegeben, die Hauptserie zuerst. Scheitert
eine Serie, behält nur sie ihren bisherigen Stand. Das Kommando endet dann mit
einem Fehler, und die Admins erhalten eine E-Mail mit den betroffenen Serien; bei
`--dry-run` entfällt sie. Der Versand läuft über die Queue und ist unabhängig von
`ERROR_REPORTING_ENABLED`.

Seiten ohne Roman-Infobox (weder „Titel:“ noch „Erstmals erschienen:“) werden mit
einer Warnung im Log übersprungen. Verliert ein bereits bekannter Roman seine
Infobox oder ist sie beschädigt, wird die Serie weiterhin abgelehnt.

Der Abruf nutzt die schlanke Artikelausgabe `action=render`. Das Maddraxikon
erlaubt sie nur freigegebenen Adressen wie dem Produktionsserver. Andernorts
wechselt der Lauf nach der ersten Ablehnung auf die vollständigen, deutlich
langsameren Seiten. Alle Serien teilen sich die Laufzeit aus
`MADDRAXIKON_CRAWLER_MAX_RUNTIME_SECONDS` (Standard: 1800 Sekunden).

Zur Diagnose kann ein Kandidat ohne Änderung des aktiven Datenstands erzeugt
werden:

```bash
php artisan books:refresh --series=maddrax --dry-run
```

Die Ausgabe nennt die Kandidaten-ID, bei `--series=all` eine je Serie. Unter
`storage/app/private/maddrax-candidates/KANDIDATEN-ID/` enthalten `manifest.json`
die Anzahl und höchste Bandnummer sowie `maddrax.json` die geprüften Metadaten.
Bei fehlgeschlagenen Abrufen oder Validierungen nennt das Anwendungslog den Fehler;
der bisherige aktive Stand bleibt erhalten. Ein geprüfter Kandidat kann innerhalb
seiner Gültigkeit freigegeben werden:

```bash
php artisan books:refresh --promote="KANDIDATEN-ID"
```

Die Freigabe aktualisiert den Datenbank-Snapshot und die Buchdaten gemeinsam und
invalidiert anschließend die Datencaches. Sobald ein Snapshot aktiv ist, dient
er als Quelle für Rezensionen und Kompendium-Metadaten; alte JSON-Dateien sind
dann kein Nachweis des aktuellen Datenstands. Für die Kompendium-Suche werden
Romanvolltexte weiterhin separat hochgeladen und indexiert.

### Sitemap erzeugen

Die Sitemap aller öffentlichen Seiten lässt sich mit folgendem Kommando aktualisieren:

```bash
php artisan sitemap:generate
```

Die Datei wird unter `public/sitemap.xml` gespeichert. Aktualisieren Sie die Sitemap regelmäßig und stellen Sie sicher, dass `APP_URL` korrekt gesetzt ist, damit absolute URLs generiert werden.

### Scheduler in Produktion

Im produktiven Docker-Deployment ist der Compose-Dienst `scheduler` mit
`php artisan schedule:work` der verbindliche Scheduler. Der Compose-Dienst
`queue` arbeitet die dabei erzeugten Queue-Jobs ab. Es darf nicht zusätzlich
ein Host-Cronjob mit `schedule:run` oder ein zweiter, abweichend konfigurierter
Queue-Worker aktiv sein.

Nach jedem Deployment muss die Anwendung selbst – nicht nur der laufende
Container – geprüft werden:

```bash
docker compose --env-file .env.production exec -T app php artisan schedule:list
docker compose --env-file .env.production exec -T app php artisan maddraxikon:status --skip-api
docker compose --env-file .env.production logs --tail=100 scheduler queue
```

`schedule:list` muss insbesondere `maddraxikon:scheduler-heartbeat`,
`maddraxikon:sync-job`, `maddraxikon:evaluate-job` und
`maddraxikon:review-ratings-sync-job` enthalten. Meldet der
Status `Recovery nötig: ja`, darf der Rückstand nicht mit einem erzwungenen
normalen Sync übersprungen werden. In diesem Fall ist das gemeldete Zeitfenster
zu prüfen und `maddraxikon:recover` erst anschließend bewusst freizugeben.

Bei Installationen ohne den Compose-Scheduler kann alternativ genau ein
minütlicher Cronjob verwendet werden:

```bash
* * * * * php /path/to/artisan schedule:run >> /dev/null 2>&1
```

## Support

Fragen, Feature-Wünsche oder Bug-Meldungen können über das [GitHub-Issue-Tracking](https://github.com/McNamara84/omxfc-vereinswebseite/issues) oder per Mail an [info@maddraxikon.com](mailto:info@maddraxikon.com) gestellt werden.
