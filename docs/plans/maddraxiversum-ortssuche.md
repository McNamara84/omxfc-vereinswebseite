# Ortssuche für MAPDRAX – Implementierungsplan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Projektstand 27.12.2026** · `main` bei `4d3d30e1f` (mit Georgia) · Status: am 27.12.2026 mit der Freischaltung für 50 Baxx freigegeben

**Ziel:** Unter `/maddraxiversum` finden Mitglieder nach einer Freischaltung für 50 Baxx Orte und Landschaften über ein Suchfeld. Die Karte schwenkt zum Treffer, zoomt bei Bedarf und öffnet bei Orten das Ortsblatt.

**Architektur:** Die Suche läuft im Browser. Ortskatalog und Kartennamen liegen dort bereits vor, schon gefiltert nach den freigeschalteten Gebieten. Ein neues Modul baut daraus einen Suchindex und zeigt Lupe, Suchfeld und Trefferliste. Orts- und Beschriftungsmodul bekommen dafür je eine kleine öffentliche Schnittstelle. Der Server prüft die Freischaltung und liefert erst danach Suchfeld und heutige Namen aus. Die Belohnung folgt dem Muster der Länder und Reisezyklen.

**Technik:** Laravel 13, Blade, Leaflet 1.9, Vanilla-JS über Vite, Vitest, Pest, Playwright mit axe. Keine neue Abhängigkeit. Eine Migration für die Belohnung, eine Route für den Kauf in der Karte.

**Spezifikation:** Die Abschnitte „Deine Entscheidungen“ bis „Namensliste“ in dieser Datei.

## Deine Entscheidungen vom 27.12.2026

| Frage | Festgelegt |
| --- | --- |
| Was ist auffindbar? | Alle 322 Orte mit Ortsblatt und die 320 frei stehenden Kartennamen (Meere, Inseln, Gebirge, Länder) |
| Was passiert bei gesperrten Gebieten? | Neutraler Hinweis. Die Suche nennt keine gesperrten Namen |
| Heutige Namen? | Werden ergänzt. „Köln“ findet Coellen. Die Liste steht unten zur Prüfung |
| Wo sitzt die Suche? | Lupe unter den Zoomknöpfen, auf Desktop und Handy gleich |
| Was kostet die Suche? | Einmalig 50 Baxx. Admins ändern den Preis unter `/belohnungen/admin` |
| Wo wird sie freigeschaltet? | Unter `/belohnungen` und direkt in der Karte |

## So funktioniert die Suche

```
 ┌───┐ ┌─────────────────────────────┐
 │ + │ │ Ort oder Landschaft suchen ×│
 │ − │ │ [ köln                    ] │
 ├───┤ │  Coellen                    │
 │ ⌕ │ │  auch Köln · Stadt          │
 └───┘ │  Skölnirziti                │
       │  Stadt                      │
       │ 2 Treffer                   │
       └─────────────────────────────┘
```

- **Freischalten:** Ohne Freischaltung trägt die Lupe ein Schloss und öffnet den Kaufdialog, den die Karte schon für Länder und Reisezyklen verwendet. Er zeigt Preis, Guthaben und Rest. Nach dem Kauf lädt die Karte am selben Ausschnitt neu und das Suchfeld ist offen.
- **Suchen:** ab zwei Zeichen, höchstens acht Treffer. Groß- und Kleinschreibung, Akzente, Apostrophe, Bindestriche und Leerzeichen spielen keine Rolle. „koeln“ findet dasselbe wie „Köln“, „Genfer See“ dasselbe wie „Genfersee“.
- **Reihenfolge:** genauer Name, Namensanfang, Wortanfang, Wortteil. Bei Gleichstand steht der Kartenname vor dem heutigen Namen, danach gilt das Alphabet.
- **Ort gewählt:** Die Karte zoomt mindestens auf die Stufe, ab der das Zeichen erscheint. Wer schon näher dran ist, behält die Stufe. Danach öffnet sich das Ortsblatt, wie bei einem Klick auf das Zeichen.
- **Landschaft gewählt:** Die Karte wählt eine Stufe, auf der der Name steht, und markiert die Stelle mit einem Ring. Der Ring ist nötig, weil Namen bei Platzmangel entfallen.
- **Tastatur:** Pfeiltasten wählen, Enter öffnet (ohne Auswahl den ersten Treffer), Escape schließt und führt zurück zur Lupe.

### Meine Annahmen, die du ändern kannst

1. Ist eine Ortsart ausgeschaltet, etwa Bunker, schaltet die Wahl eines solchen Treffers sie wieder ein. Ohne sichtbares Zeichen gibt es kein Ortsblatt. „Beschriftungen“ bleibt dagegen unverändert, dort genügt der Ring.
2. Die Suche setzt den Grundzugang voraus und wird wie ein Reisezyklus behandelt: Auch Ehrenmitglieder und Admins schalten sie frei. Nimmt ein Admin sie aus dem Verkauf, zeigt der Dialog „Erscheint mit dem nächsten Update“. Wer sie schon hat, behält sie. In Prüfansichten aus dem Kartenfeedback gibt es weder Suche noch Kauf.
3. Im geöffneten Stadtatlas (Coellen, Millan, Parii …) ist die Lupe ausgeblendet. Der Atlas hat ein eigenes Verzeichnis.
4. Bei der noch gesperrten „Insel der Höllenhunde“ fährt die Karte zum sichtbaren Zeichen, öffnet aber nicht von selbst den Kaufdialog.

### Nicht enthalten

Einzelpunkte in Stadtkarten und Ortsplänen (rund 520), Schauplätze der Reiserouten, die Wiki-Städte für Admins, Tippfehlertoleranz, gespeicherte Suchverläufe und Links direkt auf einen Treffer. Die Einzelpunkte lassen sich später als eigene Trefferart ergänzen.

### Geprüfte Ansätze

| Ansatz | Bewertung |
| --- | --- |
| **Suche im Browser (gewählt)** | Sofortige Treffer, keine neue Serverschnittstelle. Es kann nur gefunden werden, was der Server ohnehin freigibt. Ein Versuch mit allen 638 Einträgen brauchte auf dem Entwicklungsrechner 2,5 ms je Suche |
| Suche auf dem Server | Müsste die Nebelprüfung ein zweites Mal anwenden und bei jedem Tastendruck antworten. Ohne Gewinn bei dieser Datenmenge |
| Vorhandene Typesense-Suche | Der Index ist für alle gleich, die Karte dagegen für jedes Mitglied verschieden. Zu großer Aufwand |

## Namensliste zum Prüfen

Die Zuordnung folgt Koordinaten, Ortsblättern und den Kartendokumenten. Ich habe nicht jeden Namen einzeln im Maddraxikon nachgeschlagen. Orte, deren heutiger Name schon hinterlegt ist (etwa Bryssels, Landán, Waashton), stehen hier nicht.

### Orte (70)

**Ittalya und Suizza** – Rooma → Rom · Millan → Mailand · Paleemo → Palermo · Caglaari → Cagliari · Pompeei → Pompeji · Bolluna → Bologna · Genuu → Genua · Virruna → Verona · Luucca → Lucca · Piisa → Pisa · Montsaa → Monza · Montrejala → Monreale · Züri → Zürich · Baasel → Basel · Geneeva → Genf

**Doyzland** – Coellen → Köln · Ambuur → Hamburg · Ethera → München · Laabsisch → Leipzig · Lybekk → Lübeck · Breemen → Bremen · Aarachne → Aachen · Tysburk → Duisburg · Dysdoor → Düsseldorf · Poruzzia → Dortmund · Münsta → Münster · Pottsdam → Potsdam · Nunbeeg → Nürnberg · Treveer → Trier · Wissmar → Wismar · Flenbuur → Flensburg · Barreut → Bayreuth · Stugaart → Stuttgart · Vreybürg → Freiburg · Reinsbeeg → Rheinsberg · Braandburg → Brandenburg · Fraantu → Frankfurt am Main · Dreesen → Dresden · Waldsasse → Waldsassen · Constanz → Konstanz · Baarmen → Barmen, Wuppertal · Elfenfeld → Elberfeld, Wuppertal · Swelm → Schwelm · Remseyd → Remscheid · Confluenta → Koblenz · Remaajen → Remagen · Luutwiksfeld → Ludwigsfelde · Luukwald → Luckenwalde · Reinkenhaag → Reinkenhagen · Bunker Lybekk → Bunker Lübeck · Bunker Tysburk → Bunker Duisburg · Bunker bei Laabsisch → Bunker bei Leipzig · Orguudoos Höllentor → Bunker Dortmund · Neue Speicherstadt → Bunker Hamburg

**Übriges Euree** – Amerdaam → Amsterdam · Mühlhausen → Mülhausen · Dabblin → Dublin · Leeinch → Lahinch · Lankroona → Landskrona · Skölnirziti → Tromsø · Monacco → Monaco · Piroos → Piräus

**Welt** – Bayruut → Beirut · Nydda → Nyda · Ansiraana → Antsiranana · Frederikshåb → Paamiut · Coolamba → Columbia · Chaalston → Charleston · Peersburg → St. Petersburg · Bunker Canaral → Bunker Cape Canaveral

### Landschaften (86)

**Kontinente** – Afra → Afrika · Aiaa → Asien · Amraka → Südamerika · Antakis → Antarktis · Ausala → Australien · Euree → Europa · Meeraka → Nordamerika, USA

**Meere, Seen und Flüsse** – Alanta-See → Atlantik · Pazifa-See → Pazifik · Midaa-See → Indischer Ozean · Midmeer → Mittelmeer · Kalter Sund → Ostsee · Aadrya → Adria · Gomex-See → Golf von Mexiko · Gookal-See → Golf von Kalifornien · Paan’ma → Panama · Baas → Gibraltar · Kleines Meer → Genfersee · Gaadasee → Gardasee · Ok’cho’bee-See → Lake Okeechobee · Niaa’ra → Niagara · Großer Strom → Po · Großer Fluss → Rhein · Elb → Elbe · Weesa → Weser · Siek → Sieg · Wuppoh → Wupper · Waanbach-Talsperre → Wahnbachtalsperre · Tamms → Themse · Aaire → Aire

**Länder und Gebiete** – Doyzland → Deutschland · Ittalya → Italien · Suizza → Schweiz · Oystraich → Österreich · Fraace → Frankreich · Beljeq → Belgien · Neland → Niederlande, Holland · Britana → Großbritannien, England · Skoothenland → Schottland · Waals → Wales · Eirii → Irland · Espaana → Spanien · Danmaak → Dänemark · Noorweje → Norwegen · Sveedi → Schweden · Poolen → Polen · Thul’Izela → Island · Groland → Grönland · Kanda → Kanada · Faunland → Neufundland · Yutaan → Yucatán · Brasiil → Brasilien · Toscaana → Toskana · Saadina → Sardinien · Zilija → Sizilien · Ruupod → Ruhrgebiet · Snoodonja → Snowdonia · Nigaara Falls → Niagarafälle · Sylvaania → Pennsylvania · Floydaa → Florida · Calfoonien → Kalifornien · Texx → Texas · Kentky → Kentucky · Looisa → Louisiana · Maiin → Maine · Utaa → Utah · Wooming → Wyoming

**Inseln** – Kosikaa → Korsika · Majooca → Mallorca · Kreeta → Kreta · Koos → Kos · Männerinsel → Bornholm · Zeeland → Seeland · Guunsay → Guernsey · Barbedazz → Barbados · Spizborgh → Spitzbergen · Byorn → Bäreninsel · Srila → Sri Lanka · Blutnadel → Helgoland · Sumra → Sumatra · Fernish’gar’neh → Weihnachtsinsel · Canaral → Cape Canaveral

**Gebirge und Berge** – Eisgebirge → Alpen · Lorly → Loreley · Kilmaaro → Kilimandscharo · Long’Val Caldee → Long Valley Caldera

### Unsichere Zuordnungen

| Kartenname | Möglicher heutiger Name | Warum unsicher | Vorschlag |
| --- | --- | --- | --- |
| Braandburg | Brandenburg | Liegt auf der Karte gut 30 km östlich von Brandenburg an der Havel. Der Name legt die Verbindung nahe | aufnehmen, oben enthalten |
| Blutnadel | Helgoland | Das Meeresdokument nennt die Zuordnung selbst eine Vermutung | aufnehmen, oben enthalten |
| Smörebröd | Roskilde | Position passt fast genau, einen Beleg habe ich nicht gefunden | weglassen |
| Berbow | Wales (Alaska) | Liegt laut Doku nur „beim früheren Wales“ | weglassen |
| Cornock | Castle Cornet | Felseninsel vor Sainpeert, nur Lage und Klang sprechen dafür | weglassen |
| Lanschie | McMurdo-Station | Liegt in derselben Gegend, sonst kein Hinweis | weglassen |
| Meera-See, Sumra-Meer | – | Reichen über mehrere heutige Meere | weglassen |

## Global Constraints

- Eigener Branch `feature/maddraxiversum-ortssuche` von `main`. Commits und Pull Request ohne Attributionszeilen.
- Oberfläche auf Deutsch, Anrede „Du“. Alle Texte exakt wie in Task 5.
- **Bezahlte Funktion:** Ohne Freischaltung liefert der Server weder das Suchfeld noch `searchNames` aus. Der Kauf läuft ausschließlich über `RewardService::purchaseReward()` mit bestätigtem Preis.
- **Spoilerregel:** Namen gesperrter Orte gelangen nie zum Client. Deshalb keine Namensliste im JavaScript-Bündel, sondern nur über Ortskatalog und Beschriftungsendpunkt.
- **`aliases` bleibt unberührt.** Das Feld steuert auch, welche Wiki-Städte freigegeben und ersetzt werden (`MaddraxiversumPlaces::revealsCity()`, `replaces()`). Heutige Namen stehen im neuen Feld `searchNames`.
- Bedienelemente mindestens 44 × 44 px, Schrift im Suchfeld mindestens 16 px (sonst zoomt iOS die Seite).
- Kartenbewegungen mit `{ animate: false }`, wie im übrigen Kartencode.
- `public/changelog.json` und `config/tours.php` bleiben unverändert.
- PHP- und Browsertests laufen im isolierten Teststack (`docker-compose.tests.yml`), weil das Projekt PHP 8.6 verlangt und lokal 8.4 installiert ist. Er kommt ohne Ports und Entwicklungsdatenbank aus. Im Folgenden steht `PEST <Datei>` für `docker compose -f docker-compose.tests.yml run --rm -T --no-deps php php vendor/bin/pest --compact <Datei>` mit den SQLite-Variablen aus `tools/testing/run.mjs`.

## Review Focus

1. Ein Admin schaltet den Kartennebel bei offener Suche um: Die Treffer passen sofort zur neuen Ansicht. Eine verspätete Antwort des alten Katalogs ändert nichts mehr. → Task 5
2. Die Kartennamen laden langsam oder gar nicht: Orte bleiben auffindbar, und „Nichts gefunden“ erscheint nicht vorschnell. → Task 5
3. Der gesuchte Ort gehört zu einer ausgeschalteten Ortsart: Das Ortsblatt öffnet sich trotzdem. → Task 4
4. Das Ziel liegt jenseits der Datumsgrenze (Torkur, Beringsee): Die Karte nimmt den kurzen Weg. → Task 3 und 4
5. Escape in der Suche, während ein Ortsblatt offen ist: Nur die Suche schließt sich. → Task 5
6. Der Preis ändert sich zwischen Öffnen des Dialogs und Kauf, oder die Suche wurde inzwischen in einem anderen Fenster gekauft: keine zweite Abbuchung, neuer Preis braucht eine neue Bestätigung. → Task 1 und 6
7. Alle Länder und Zyklen sind schon gekauft, nur die Suche fehlt: Der Kaufdialog ist trotzdem vorhanden. → Task 6

## Dateien

| Datei | Aufgabe |
| --- | --- |
| `database/migrations/2026_12_27_150000_add_maddraxiversum_search.php` | neu, Belohnung „Ortssuche“ |
| `app/Services/MaddraxiversumAccess.php` | Kennung, Prüfung und Angebot der Suche |
| `routes/web.php` | Kauf in der Karte |
| `resources/views/livewire/belohnungen-admin.blade.php`, `partials/maddraxiversum-rewards.blade.php`, `app/Livewire/BelohnungenAdmin.php` | Texte, die bisher nur Länder und Reiserouten nennen |
| `resources/maps/maddraxiversum/places.json` | neues Feld `searchNames` bei 70 Orten |
| `resources/maps/maddraxiversum/label-search-names.json` | neu, Kartenname → heutige Namen |
| `resources/maps/maddraxiversum/labels.json` | `searchName` für die Nebelinseln im Midmeer |
| `app/Http/Controllers/MaddraxiversumController.php` | Kauf, Angebot in der Ansicht, `searchNames` nur mit Freischaltung |
| `resources/js/maddraxiversum-search-index.js` | neu, Index, Rangfolge und Zielauswahl ohne DOM |
| `resources/js/maddraxiversum-search.js` | neu, Lupe, Suchfeld, Trefferliste, Ring |
| `resources/js/maddraxiversum-places.js` | `searchable()` und `show(name)` |
| `resources/js/maddraxiversum-labels.js` | Rückgabe `{ setFog, catalog }` |
| `resources/js/maddraxiversum.js`, `-journeys.js` | Einbindung und gegenseitiges Schließen |
| `resources/js/maddraxiversum-countries.js` | Kauf der Suche im vorhandenen Dialog |
| `resources/views/maddraxiversum/search.blade.php` | neu, Suchfeld und Liste |
| `resources/css/maddraxiversum-search.css` | neu |
| `resources/css/maddraxiversum-millan.css` | Suche im Stadtatlas ausblenden |
| `resources/images/maddraxiversum/search.svg` | neu, Lupe als CSS-Maske |

---

### Task 1: Belohnung und Zugriffsprüfung

**Files:**
- Create: `database/migrations/2026_12_27_150000_add_maddraxiversum_search.php`, `tests/Feature/MaddraxiversumSearchTest.php`
- Modify: `app/Services/MaddraxiversumAccess.php`, `app/Http/Controllers/MaddraxiversumController.php`, `routes/web.php`, `app/Livewire/BelohnungenAdmin.php`, `resources/views/livewire/belohnungen-admin.blade.php`, `resources/views/livewire/partials/maddraxiversum-rewards.blade.php`, `tests/Feature/MaddraxiversumControllerTestFixtures.php`, `tests/Feature/MaddraxiversumCountriesTest.php`

**Interfaces:**
- Produces:
  - `MaddraxiversumAccess::SEARCH = 'ortssuche'`, `canSearch(): bool`, `searchOffer(): ?array{search: true, title: string, cost: int, notice: ?string}`. `extensionSlugs()` enthält die Suche am Ende, dadurch gelten Belohnungstabelle, Preispflege, Sammelfreigabe und Grundzugangspflicht ohne weiteren Code.
  - `POST /maddraxiversum/ortssuche/freischalten` (`maddraxiversum.purchase-search`) mit `{ cost }` → 201 `{ cost }` oder 422 mit zusätzlichem Feld `searchOffer`.
  - Testhilfe `grantMapSearch(User $user): void`.

**Belohnung:** Slug `maddraxiversum-ortssuche`, Titel `Ortssuche`, Kategorie `Maddraxiversum`, 50 Baxx, `sort_order` 19, Beschreibung `Findet Orte und Landschaften auf der Karte, auch unter ihrem heutigen Namen. Erfordert den Grundzugang zum Maddraxiversum.` Aufbau der Migration wie `add_maddraxiversum_georgia`, einschließlich `disabled_by_rollback`.

**Texte:** Überschrift in Belohnungstabelle und Verwaltung `Maddraxiversum · Länder, Reiserouten und Suche`. Zusatz in der Tabellenbeschreibung `Mit der Ortssuche findest du Orte und Landschaften auf der Karte, auch unter ihrem heutigen Namen.` Sammelfreigabe `Die ausgewählten Angebote jetzt zum Kauf freigeben?` und `Wähle mindestens ein Angebot aus.`

- [ ] **Step 1: Tests schreiben** (`MaddraxiversumSearchTest.php`)

```php
test('the search costs 50 baxx, needs the base and is charged once across the map and rewards', function (): void {
    $member = $this->actingMember('Mitglied', 200);
    $this->actingAs($member);
    $shop = app(RewardService::class);
    $search = Reward::where('slug', 'maddraxiversum-ortssuche')->sole();
    $url = route('maddraxiversum.purchase-search');
    $this->postJson($url, ['cost' => 50])->assertUnprocessable()->assertJsonPath('searchOffer', null);
    $this->postJson($url)->assertJsonValidationErrors('cost');
    $this->postJson($url.'?review=x', ['cost' => 50])->assertForbidden();
    expect($search->cost_baxx)->toBe(50)->and($shop->getAvailableBaxx($member))->toBe(200);

    $shop->purchaseReward($member, Reward::where('slug', MaddraxiversumAccess::BASE)->sole());
    expect(MaddraxiversumAccess::forUser($member)->canSearch())->toBeFalse()
        ->and(MaddraxiversumAccess::forUser($member)->searchOffer())
        ->toBe(['search' => true, 'title' => 'Ortssuche', 'cost' => 50, 'notice' => null]);
    $this->postJson($url, ['cost' => 50])->assertCreated()->assertExactJson(['cost' => 50]);
    $this->postJson($url, ['cost' => 50])->assertUnprocessable()->assertJsonPath('searchOffer', null);
    Livewire::test(BelohnungenIndex::class)->call('purchase', $search->id, 50);
    expect($shop->getAvailableBaxx($member))->toBe(50)
        ->and(MaddraxiversumAccess::forUser($member)->canSearch())->toBeTrue()
        ->and(MaddraxiversumAccess::forUser($member)->searchOffer())->toBeNull();
});

test('admins change the search price for both purchase paths', …);      // Preis 65 über openEditReward/saveReward, alter Preis 50 → 422 mit searchOffer.cost 65, Kauf unter /belohnungen für 65
test('a sales stop keeps the search for owners and shows a notice to others', …); // toggleRewardActive, Hinweis COMING_SOON, Kauf 422, publishMapRewards gibt frei
test('honorary members and admins buy the search like everyone else', …);        // canSearch false trotz Grundzugang
test('a refunded base suspends the search and a refunded search removes it', …);
test('the search migration restores a rolled back offer and keeps admin decisions', …); // wie der Zyklustest
```

- [ ] **Step 2: Fehlschlag prüfen.** Run: `PEST tests/Feature/MaddraxiversumSearchTest.php` → FAIL, Belohnung und Route fehlen.
- [ ] **Step 3: Migration, Zugriffsprüfung, Route und Controller umsetzen.** `purchaseSearch()` ruft das vorhandene private `purchase()` mit `MaddraxiversumAccess::SEARCH` auf.
- [ ] **Step 4: Texte anpassen, in `MaddraxiversumCountriesTest` den Preis 50 an die Preisliste anhängen und die neue Überschrift übernehmen.**
- [ ] **Step 5: Tests laufen lassen.** Run: `PEST` für die Dateien Search, Countries und Cycles sowie `BelohnungenIndexTest.php`, `BelohnungenAdminTest.php` → PASS. Dazu Pint für die geänderten PHP-Dateien.
- [ ] **Step 6: Commit** – `Ortssuche als Belohnung für 50 Baxx anlegen`

---

### Task 2: Heutige Namen in Daten und Endpunkt

**Files:**
- Modify: `resources/maps/maddraxiversum/places.json`, `resources/maps/maddraxiversum/labels.json`, `app/Http/Controllers/MaddraxiversumController.php` (`labels()`)
- Create: `resources/maps/maddraxiversum/label-search-names.json`
- Test: `tests/Vitest/maddraxiversum-search-names.test.js` (neu), `tests/Feature/MaddraxiversumLabelsTest.php`

**Interfaces:**
- Consumes: `canSearch()` und `grantMapSearch()` aus Task 1.
- Produces: Ort `{ …, searchNames?: string[] }`. Endpunkt `{ margin, levels, searchNames?: Record<string, string[]> }`, wobei nur Namen vorkommen, die auch in `levels` stehen. Beide Felder fehlen ohne Freischaltung der Suche. Label `{ …, searchName?: string }`.

- [ ] **Step 1: Freigabe der Namensliste einarbeiten.** Hat sich die Liste oben durch die Prüfung geändert, die Zahlen 70 und 86 in den Tests anpassen.

- [ ] **Step 2: Datentest schreiben**

```js
const free = Object.values(labels).flat().filter(label => !label.place);
const place = name => places.find(item => item.name === name);

it('keeps present-day place names apart from the aliases that reveal wiki cities', () => {
    expect(place('Coellen')).toMatchObject({ aliases: ['Coellen (Coellen-Welt)'], searchNames: ['Köln'] });
    expect(place('Baarmen').searchNames).toEqual(['Barmen', 'Wuppertal']);
    expect(places.filter(item => item.searchNames)).toHaveLength(70);
    for (const { name, aliases = [], searchNames = [] } of places) {
        expect(searchNames.filter(value => [name, ...aliases].includes(value))).toEqual([]);
    }
});

it('lists present-day names only for free-standing map names', () => {
    expect(Object.keys(searchNames).filter(name => !free.some(label => label.name === name))).toEqual([]);
    expect(Object.keys(searchNames)).toHaveLength(86);
    expect(searchNames).toMatchObject({ Eisgebirge: ['Alpen'], 'Midaa-See': ['Indischer Ozean'], Midmeer: ['Mittelmeer'] });
});

it('tells the Nebelinseln in the Midmeer from those in the Nordmeer', () => {
    expect(free.filter(label => label.name === 'Nebelinseln').map(label => [label.lat > 70, label.searchName])).toEqual([
        [true, undefined], [true, undefined], ...Array(4).fill([false, 'Nebelinseln (Midmeer)']),
    ]);
});
```

- [ ] **Step 3: PHP-Tests schreiben** (`MaddraxiversumLabelsTest.php`)

```php
test('present-day names accompany only labels that reach the client', function (): void {
    $url = '/maddraxiversum/karte/ittalya/beschriftungen';
    $this->actingAs($member = $this->unlockedMapMember([]));
    $this->getJson($url)->assertOk()->assertJsonMissingPath('searchNames');
    $this->grantMapSearch($member);
    $data = $this->getJson($url)->assertOk()->json();
    $names = collect($data['levels'])->flatten(1)->pluck('name')->unique()->all();
    expect($data['searchNames'])->toMatchArray(['Midmeer' => ['Mittelmeer'], 'Ittalya' => ['Italien']])
        ->not->toHaveKey('Floydaa')
        ->and(array_diff(array_keys($data['searchNames']), $names))->toBe([]);

    $this->actingAs($member = $this->unlockedMapMember());
    $this->grantMapSearch($member);
    expect($this->getJson($url)->json('searchNames'))->toMatchArray(['Floydaa' => ['Florida']]);
});

test('present-day place names follow the visibility of their place', function (): void {
    $base = new MaddraxiversumPlaces(new MaddraxiversumFog([]));
    $places = collect($base->catalog(false));
    expect($places->firstWhere('name', 'Rooma')['searchNames'])->toBe(['Rom'])
        ->and($places->firstWhere('name', 'Coellen'))->toBeNull()
        ->and($places->pluck('searchNames')->flatten()->all())->not->toContain('Köln')
        ->and($base->previews(['maryland'])[0])->not->toHaveKey('searchNames');

    $this->actingAs($member = $this->unlockedMapMember([]));
    expect(collect($this->get('/maddraxiversum')->viewData('places'))->pluck('searchNames')->filter()->all())->toBe([]);
    $this->grantMapSearch($member);
    expect(collect($this->get('/maddraxiversum')->viewData('places'))->firstWhere('name', 'Rooma')['searchNames'])->toBe(['Rom']);
});
```

- [ ] **Step 4: Tests laufen lassen, Fehlschlag prüfen**

Run: `npx vitest run --config vitest.config.js tests/Vitest/maddraxiversum-search-names.test.js` und `PEST tests/Feature/MaddraxiversumLabelsTest.php`
Expected: Vitest scheitert an der fehlenden JSON-Datei, Pest an `searchNames`.

- [ ] **Step 5: Daten eintragen.** `searchNames` in `places.json` direkt hinter `aliases` beziehungsweise `region`. `label-search-names.json` im Format `{"Eisgebirge": ["Alpen"], "Neland": ["Niederlande", "Holland"]}`, alphabetisch sortiert. `"searchName": "Nebelinseln (Midmeer)"` bei den vier Einträgen auf Z9 bis Z12.

- [ ] **Step 6: `labels()` erweitern.** Die Datei nach dem Cache-Zugriff lesen und mit `array_intersect_key` auf die Namen aus `$levels` beschränken. Als `(object)` ausgeben, damit eine leere Liste `{}` bleibt. Der Cache-Schlüssel ändert sich dadurch nicht. `mapContext()` und `authorizeLayer()` geben die Freischaltung als `search` weiter. Fehlt sie, entfallen `searchNames` hier und in den Orten der Ansicht.

- [ ] **Step 7: Tests erneut laufen lassen, dazu `./vendor/bin/pint --test app/Http/Controllers/MaddraxiversumController.php tests/Feature/MaddraxiversumLabelsTest.php`.** Expected: alles grün.

- [ ] **Step 8: Commit** – `Heutige Namen für die Kartensuche ergänzen`

---

### Task 3: Suchindex

**Files:**
- Create: `resources/js/maddraxiversum-search-index.js`
- Test: `tests/Vitest/maddraxiversum-search-index.test.js`

**Interfaces:**
- Produces:
  - `placeEntries(places: object[]): Entry[]`
  - `labelEntries(catalog: { levels, searchNames? }): Entry[]`
  - `searchEntries(entries: Entry[], query: string, limit = 8): { total: number, results: { entry: Entry, via: string | null }[] }`
  - `labelTarget(entry: Entry, view: { zoom, lat, lon }): { zoom, lat, lon }`
  - `Entry = { kind: 'place' | 'label', name, own: string[], other: string[], category, anchors?: { zoom, lat, lon }[] }`

**Regeln:**
- `own` = `name` und `mapName`. `other` = `aliases` ohne Klammerzusatz am Ende plus `searchNames`. `via` ist der Treffer aus `other`, sonst `null`.
- Normalisieren: Kleinschreibung, Apostrophe (`’ ' ´ \``) entfernen, NFD ohne Akzente, `ß`→`ss`, `ø`→`o`, alle übrigen Zeichen außer Buchstaben und Ziffern zu einem Leerzeichen. Namen zusätzlich mit `ä`→`ae`, `ö`/`ø`→`oe`, `ü`→`ue` indexieren.
- Rang: 0 gleich, 1 Anfang, 2 Wortanfang, 3 Wortteil. Bei 0, 1 und 3 werden Leerzeichen auf beiden Seiten ignoriert. Danach `own` vor `other`, dann `localeCompare(…, 'de')` über `entry.name`. Jeder Eintrag erscheint einmal mit seinem besten Rang.
- Labels mit `place` auslassen, die übrigen nach `searchName ?? name` gruppieren. Kategorie nach `kind` des ersten Ankers: `continent` Kontinent, `sea` Gewässer, `island` Insel, `range` Gebirge, `peak` Berg, `landscape` Landschaft, `country` und `region` Gebiet. Orte ohne `category` (Vorschau) erhalten „Ortsblatt noch gesperrt“.
- `labelTarget`: aktuellen Zoom auf den Bereich von der ersten Stufe bis erste Stufe + 2 begrenzen und davon die nächstgelegene vorhandene Stufe nehmen, bei Gleichstand die kleinere. Auf dieser Stufe den Anker mit dem geringsten Abstand zur Kartenmitte wählen, Längengrade über die Datumsgrenze gerechnet.

- [ ] **Step 1: Tests schreiben**

```js
const place = (name, extra = {}) => ({ name, category: 'Stadt', ...extra });
const label = (name, lat, lon, extra = {}) => ({ name, kind: 'sea', lat, lon, ...extra });
const hits = (entries, query) => searchEntries(entries, query).results.map(({ entry, via }) => via ? `${entry.name} ← ${via}` : entry.name);

const cities = placeEntries([
    place('Skölnirziti', { searchNames: ['Tromsø'] }),
    place('Coellen', { aliases: ['Coellen (Coellen-Welt)'], searchNames: ['Köln'] }),
    place('Pottsdam', { aliases: ['Pottsdam (Stadt)'], searchNames: ['Potsdam'] }),
    place('Nuu’ork', { aliases: ["Nuu'ork", 'New York'] }),
    place('Peersburg', { searchNames: ['St. Petersburg'] }),
]);

it.each([
    ['Köln', ['Coellen ← Köln', 'Skölnirziti']], ['KOELN', ['Coellen ← Köln', 'Skölnirziti']],
    ['tromsö', ['Skölnirziti ← Tromsø']], ["nuu'ork", ['Nuu’ork']], ['new york', ['Nuu’ork ← New York']],
    ['St Petersburg', ['Peersburg ← St. Petersburg']], ['welt', []], ['stadt', []],
])('finds places for %s', (query, expected) => expect(hits(cities, query)).toEqual(expected));

it('ranks exact names, beginnings, words and fragments in that order', () => {
    expect(hits(placeEntries(['Newport', 'Dorf Portus', 'Portsmouth', 'Port'].map(name => place(name))), 'port'))
        .toEqual(['Port', 'Portsmouth', 'Dorf Portus', 'Newport']);
});

it('prefers a map name over an equal present-day name and keeps both Portsmouths apart', () => {
    expect(hits(placeEntries([place('Waashton', { aliases: ['Washington'] }), place('Washington')]), 'washington'))
        .toEqual(['Washington', 'Waashton ← Washington']);
    expect(hits(placeEntries([place('Portsmouth (Virginia)', { mapName: 'Portsmouth' }), place('Portsmouth')]), 'portsmouth'))
        .toEqual(['Portsmouth', 'Portsmouth (Virginia)']);
});

it('waits for two characters and caps the list at eight', () => {
    const many = placeEntries(Array.from({ length: 12 }, (_, i) => place('Ort ' + i)));
    expect(searchEntries(many, ' o')).toEqual({ total: 0, results: [] });
    const { total, results } = searchEntries(many, 'ort');
    expect([total, results.length]).toEqual([12, 8]);
});

const catalog = {
    levels: {
        5: [label('Nebelinseln', 78.4, 19.7, { kind: 'island' })],
        6: [label('Beringsee', 58, 170), label('Beringsee', 58, -177)],
        7: [label('Hormus', 26.8, 56.5, { kind: 'island' }), label('Kosikaa', 42.4, 9, { kind: 'island' })],
        9: [label('Nebelinseln', 38.8, 14.9, { kind: 'island', searchName: 'Nebelinseln (Midmeer)' }), label('Kosikaa', 42.5, 9.1, { kind: 'island' })],
        12: [label('Hormus', 26.9, 56.4, { kind: 'island' }), label('Palast', 69.6, 18.9, { place: 'Skölnirziti' })],
    },
    searchNames: { Kosikaa: ['Korsika'] },
};

it('groups map names, skips details of open place cards and names their kind', () => {
    const entries = labelEntries(catalog);
    expect(entries.map(entry => [entry.name, entry.category])).toEqual([
        ['Nebelinseln', 'Insel'], ['Beringsee', 'Gewässer'], ['Hormus', 'Insel'], ['Kosikaa', 'Insel'], ['Nebelinseln (Midmeer)', 'Insel'],
    ]);
    expect(hits(entries, 'korsika')).toEqual(['Kosikaa ← Korsika']);
});

it.each([
    ['Hormus', { zoom: 8, lat: 0, lon: 0 }, { zoom: 7, lat: 26.8, lon: 56.5 }],
    ['Kosikaa', { zoom: 8, lat: 0, lon: 0 }, { zoom: 7, lat: 42.4, lon: 9 }],
    ['Kosikaa', { zoom: 12, lat: 0, lon: 0 }, { zoom: 9, lat: 42.5, lon: 9.1 }],
    ['Beringsee', { zoom: 3, lat: 58, lon: 179 }, { zoom: 6, lat: 58, lon: -177 }],
])('targets a level where %s is written', (name, view, target) => {
    expect(labelTarget(labelEntries(catalog).find(entry => entry.name === name), view)).toEqual(target);
});
```

- [ ] **Step 2: Fehlschlag prüfen.** Run: `npx vitest run --config vitest.config.js tests/Vitest/maddraxiversum-search-index.test.js` → FAIL, Modul fehlt.
- [ ] **Step 3: Die vier Funktionen nach den Regeln oben umsetzen.** Normalisierte Schlüssel beim Bau der Einträge einmal berechnen, nicht bei jedem Tastendruck. Sie dürfen als weiteres Feld am `Entry` liegen.
- [ ] **Step 4: Test erneut laufen lassen** → PASS.
- [ ] **Step 5: Commit** – `Suchindex für Orte und Landschaften hinzufügen`

---

### Task 4: Schnittstellen von Orts- und Beschriftungsmodul

**Files:**
- Modify: `resources/js/maddraxiversum-places.js`, `resources/js/maddraxiversum-labels.js`, `resources/js/maddraxiversum.js` (Zeilen 161 und 239)
- Test: `tests/Vitest/maddraxiversum-places.test.js`, `tests/Vitest/maddraxiversum-labels.test.js`, `tests/Vitest/maddraxiversum.test.js`

**Interfaces:**
- Produces:
  - `mountMapPlaces(…)` liefert zusätzlich `searchable(): object[]` und `show(name: string): { enabled: boolean } | null`. `enabled` ist `true`, wenn dafür eine Ortsart eingeschaltet wurde.
  - `mountMapLabels(…)` liefert `{ setFog(active: boolean): void, catalog(): Promise<{ levels, searchNames } | null> }` statt der bisherigen Funktion. `catalog()` gilt für die aktuelle Nebelansicht, lehnt nie ab und liefert bei einem Fehler `null`.

- [ ] **Step 1: Tests für die Orte schreiben**

```js
it('lists only places the current layer may show', () => {
    root.dataset.places = JSON.stringify(JSON.parse(root.dataset.places)
        .map(place => place.name === 'Berbow' ? { ...place, visibleWithFog: false } : place));
    const layer = mount();
    const names = () => layer.searchable().map(place => place.name);
    expect(names()).toContain('Coellen');
    expect(names()).not.toContain('Berbow');
    expect(layer.show('Berbow')).toBeNull();
    layer.setFog(false);
    expect(names()).toContain('Berbow');
});

it('moves to a found place, zooms only as far as needed and opens its card', () => {
    const layer = mount();
    expect(layer.show('Coellen')).toEqual({ enabled: false });
    expect(map.getZoom()).toBe(7);
    expect(card.hidden).toBe(false);
    expect(card.textContent).toContain('Coellen');
    expect(document.activeElement.id).toBe('place-title');
    map.setZoom(11);
    layer.show('Rooma');
    expect(map.getZoom()).toBe(11);
    expect(card.textContent).toContain('Rooma');
});

it('switches a hidden category back on and remembers it', () => {
    const layer = mount();
    filter('city');
    cities.click();
    expect(layer.show('Coellen')).toEqual({ enabled: true });
    expect(cities.checked).toBe(true);
    expect(JSON.parse(localStorage.getItem('omxfc.maddraxiversum.places')).city).toBe(true);
    filter('bunker');
    expect(layer.show('Hardt-Bunker')).toEqual({ enabled: true });
    expect(card.textContent).toContain('Hardt-Bunker');
});

it('takes the short way across the date line', () => {
    const layer = mount();
    map.setView([60, 179], 9);
    layer.show('Torkur');
    expect(map.getCenter().lng).toBeGreaterThan(180);
});

it('moves to a locked preview without opening the purchase dialog', () => {
    const request = vi.fn();
    root.addEventListener('countryrequest', request);
    const all = JSON.parse(root.dataset.places);
    const island = all.find(place => place.name === 'Insel der Höllenhunde');
    root.dataset.places = JSON.stringify(all.filter(place => place !== island));
    root.dataset.placePreviews = JSON.stringify([{ ...island, previewFor: 'maryland' }]);
    expect(mount().show(island.name)).toEqual({ enabled: false });
    expect(request).not.toHaveBeenCalled();
    expect(document.activeElement).toBe(pin(island.name));
});
```

- [ ] **Step 2: Tests für die Beschriftungen schreiben**

```js
it('shares one catalogue request between the map and the search', async () => {
    const layer = mount();
    const [first, second] = await Promise.all([layer.catalog(), layer.catalog()]);
    expect(http.get).toHaveBeenCalledOnce();
    expect(first).toBe(second);
    expect(first.levels[6][0].name).toBe('Alanta-See');
});

it('loads names for the search while labels stay switched off and retries after an error', async () => {
    localStorage.setItem('omxfc.maddraxiversum.labels', 'off');
    vi.spyOn(console, 'error').mockImplementation(() => {});
    http.get.mockRejectedValueOnce(new Error('offline'));
    const layer = mount();
    expect(http.get).not.toHaveBeenCalled();
    expect(await layer.catalog()).toBeNull();
    expect((await layer.catalog()).levels[6]).toHaveLength(1);
    await paint();
    expect(names()).toEqual([]);
    layer.setFog(false);
    await layer.catalog();
    expect(http.get).toHaveBeenLastCalledWith('/world', expect.anything());
});
```

- [ ] **Step 3: Fehlschlag prüfen.** Run: `npx vitest run --config vitest.config.js tests/Vitest/maddraxiversum-places.test.js tests/Vitest/maddraxiversum-labels.test.js` → die neuen Tests scheitern.

- [ ] **Step 4: `searchable()` und `show()` umsetzen.** Reihenfolge in `show()`: Ort und Nebelfreigabe prüfen, nötige Schalter setzen (`cityToggle` und `filters` passend zu `visible()`, bei `cave` und `tech` den Schalter `tech`), dafür `change` mit `bubbles: true` auslösen, `map.setView(markerPosition(place, zoom), zoom, { animate: false })` mit `zoom` zwischen `minZoom` und 12, zuletzt `open(place)`. Bei `previewFor` statt `open` das Zeichen fokussieren. In `searchable()` bei aktivem Nebel `fogText.category` bevorzugen.

- [ ] **Step 5: Laden in `maddraxiversum-labels.js` herauslösen.** Eine Funktion je URL mit gemerktem Promise ersetzt `loading`. Nach einem Fehler wird das Promise verworfen. `refresh()` und `catalog()` nutzen sie gemeinsam. Das Zeichnen ändert sich nicht.

- [ ] **Step 6: Aufrufer anpassen.** `maddraxiversum.js` verwendet `labels?.setFog(fogActive)`. In `maddraxiversum.test.js` liefert der Mock `{ setFog: setLabelFog, catalog: vi.fn() }`. In `maddraxiversum-labels.test.js` drei Stellen `const changeFog = mount()` auf `const { setFog: changeFog } = mount()` umstellen.

- [ ] **Step 7: Alle Kartentests laufen lassen.** Run: `npx vitest run --config vitest.config.js tests/Vitest/maddraxiversum` → PASS.
- [ ] **Step 8: Commit** – `Orte und Kartennamen für die Suche zugänglich machen`

---

### Task 5: Lupe, Suchfeld und Trefferliste

**Files:**
- Create: `resources/js/maddraxiversum-search.js`, `resources/css/maddraxiversum-search.css`, `resources/images/maddraxiversum/search.svg`, `resources/views/maddraxiversum/search.blade.php`
- Modify: `resources/views/maddraxiversum/index.blade.php` (Include direkt nach `maddraxiversum.journeys`, nur mit `$canSearch`), `resources/js/maddraxiversum.js`, `resources/js/maddraxiversum-journeys.js`, `resources/js/maddraxiversum-labels.js`, `resources/js/maddraxiversum-countries.js`, `resources/css/maddraxiversum-millan.css`
- Test: `tests/Vitest/maddraxiversum-search.test.js` (neu), `tests/Vitest/maddraxiversum-journeys.test.js`, `tests/Feature/MaddraxiversumSearchTest.php`

**Interfaces:**
- Consumes: Funktionen aus Task 3, `places.searchable()`, `places.show(name)`, `labels.catalog()`, `mapLongitude(lon, center, fog)`.
- Produces: `mountMapSearch(root, map, { places, labels, signal, fog }): { setFog(active: boolean): void } | undefined`. Ohne `#map-search` im DOM passiert nichts, bis Task 6 dafür das gesperrte Angebot ergänzt. `labels` darf fehlen.
- Kartenereignisse: `searchopen` beim Öffnen, `searchchange` nach jeder Größenänderung des Felds.

**Markup** (`search.blade.php`, reines HTML ohne Blade-Direktiven, damit der Test es mit `?raw` laden kann):

```html
<form id="map-search" class="journey-panel map-search" role="search" aria-label="Orte auf der Karte suchen" hidden>
    <header>
        <label for="map-search-input">Ort oder Landschaft suchen</label>
        <button type="button" data-map-search-close aria-label="Suche schließen"><img src="/images/maddraxiversum/close.svg" width="19" height="19" alt=""></button>
    </header>
    <input id="map-search-input" type="text" role="combobox" aria-expanded="false" aria-controls="map-search-results"
           aria-autocomplete="list" aria-describedby="map-search-status" autocomplete="off" autocapitalize="off"
           spellcheck="false" enterkeyhint="search" maxlength="60" placeholder="z. B. Rooma oder Rom">
    <ul id="map-search-results" role="listbox" aria-label="Treffer" hidden></ul>
    <p id="map-search-status" role="status"></p>
</form>
<p class="sr-only" role="status" data-map-search-note></p>
```

**Texte:**

| Zustand | Text |
| --- | --- |
| weniger als zwei Zeichen | `Mindestens zwei Buchstaben eingeben.` |
| Treffer | `1 Treffer`, `5 Treffer`, `8 von 25 Treffern. Gib mehr Buchstaben ein.` |
| kein Treffer, Kartennamen laden noch | `Kartennamen werden geladen …` |
| kein Treffer mit Nebel | `Nichts gefunden. Orte in gesperrten Gebieten erscheinen erst nach der Freischaltung.` |
| kein Treffer ohne Nebel | `Nichts gefunden.` |
| Kartennamen nicht geladen, mit Treffern | `2 Treffer. Landschaften konnten nicht geladen werden.` |
| Kartennamen nicht geladen, ohne Treffer | Text ohne Treffer, danach ` Landschaften konnten nicht geladen werden.` |
| zweite Zeile eines Treffers | `Stadt` oder `auch Köln · Stadt` |
| Ansage nach Landschaft | `Eisgebirge ist auf der Karte mit einem Ring markiert.` |
| Ansage nach eingeschalteter Ortsart | `Die Ortsart von Hardt-Bunker war ausgeblendet und ist wieder eingeschaltet.` |

- [ ] **Step 1: Tests der Oberfläche schreiben.** Echte Leaflet-Karte (`[45, 10]`, Zoom 6), Markup per `?raw` neben `#map`, `places = { searchable: () => entries, show: vi.fn(() => ({ enabled: false })) }`, `labels = { catalog: vi.fn(async () => catalog) }`. Der Katalog enthält „Eisgebirge“ (`searchNames: ['Alpen']`) auf Z4 bis Z6. `type(value)` setzt das Feld und löst `input` aus. `type` und `tick` warten danach einen `setTimeout` ab. `entries` enthält anfangs Skölnirziti (Stadt) und Coellen (Stadt, `searchNames: ['Köln']`).

```js
it('opens from the button below the zoom controls and returns the focus on Escape', async () => {
    mount();
    expect(toggle().closest('.leaflet-top.leaflet-left')).toBeTruthy();
    expect(toggle().getAttribute('aria-label')).toBe('Orte suchen');
    toggle().click();
    expect(panel().hidden).toBe(false);
    expect(toggle().getAttribute('aria-expanded')).toBe('true');
    expect(document.activeElement).toBe(input());
    const outside = vi.fn();
    root.parentElement.addEventListener('keydown', outside);
    press('Escape');
    expect(panel().hidden).toBe(true);
    expect(document.activeElement).toBe(toggle());
    expect(outside).not.toHaveBeenCalled(); // Ein offenes Ortsblatt bleibt stehen.
});

it('walks through the results with the arrow keys and opens the first one without a selection', async () => {
    mount();
    toggle().click();
    await type('köln');
    expect(options().map(node => node.textContent)).toEqual(['Coellen auch Köln · Stadt', 'Skölnirziti Stadt']);
    expect(status()).toBe('2 Treffer');
    press('ArrowDown');
    expect(input().getAttribute('aria-activedescendant')).toBe(options()[0].id);
    press('ArrowUp');
    expect(options()[1].getAttribute('aria-selected')).toBe('true');
    press('Enter');
    expect(places.show).toHaveBeenLastCalledWith('Skölnirziti');
    expect(panel().hidden).toBe(true);
    toggle().click();
    await type('köln');
    press('Enter');
    expect(places.show).toHaveBeenLastCalledWith('Coellen');
});

it('marks a landscape with a ring until the zoom changes', async () => {
    mount();
    toggle().click();
    await type('alpen');
    options()[0].click();
    expect(map.getZoom()).toBe(6);
    expect(map.getCenter().lat).toBeCloseTo(46.6, 1);
    expect(root.querySelectorAll('.map-search-ring')).toHaveLength(1);
    expect(note()).toBe('Eisgebirge ist auf der Karte mit einem Ring markiert.');
    expect(document.activeElement).toBe(root);
    map.setZoom(7);
    expect(root.querySelector('.map-search-ring')).toBeNull();
});

it('keeps places searchable while map names are loading or missing', async () => {
    let finish;
    labels.catalog.mockReturnValueOnce(new Promise(resolve => { finish = resolve; }));
    mount();
    toggle().click();
    await type('köln');
    expect(status()).toBe('2 Treffer');
    await type('alpen');
    expect(status()).toBe('Kartennamen werden geladen …');
    finish(null);
    await tick();
    expect(status()).toBe('Nichts gefunden. Orte in gesperrten Gebieten erscheinen erst nach der Freischaltung. Landschaften konnten nicht geladen werden.');
});

it('repeats the query after a fog change and ignores the outdated catalogue', async () => {
    let late;
    labels.catalog.mockReturnValueOnce(new Promise(resolve => { late = resolve; }))
        .mockResolvedValueOnce({ levels: {}, searchNames: {} });
    const search = mount();
    toggle().click();
    await type('alpen');
    entries = [{ name: 'Berbow', category: 'Fischerdorf' }];
    search.setFog(false);
    late(catalog);
    await tick();
    expect(status()).toBe('Nichts gefunden.');
    await type('berbow');
    expect(options()).toHaveLength(1);
});

it.each(['journeyopen', 'placeopen', 'millanopen'])('closes when %s fires', event => {
    mount();
    toggle().click();
    map.fire(event);
    expect(panel().hidden).toBe(true);
});

it('announces a category it switched back on', async () => {
    places.show.mockReturnValueOnce({ enabled: true });
    mount();
    toggle().click();
    await type('coellen');
    press('Enter');
    expect(note()).toBe('Die Ortsart von Coellen war ausgeblendet und ist wieder eingeschaltet.');
});
```

Dazu in `maddraxiversum-journeys.test.js`: Nach `map.fire('searchopen')` sind `[data-journey-card]` und `#journey-list` verborgen. In `MaddraxiversumSearchTest.php`: Nur mit freigeschalteter Suche enthält die Seite `id="map-search"`. Mit dem Grundzugang allein, ohne Zugang und in einer Prüfansicht fehlt es.

- [ ] **Step 2: Fehlschlag prüfen.** Run: `npx vitest run --config vitest.config.js tests/Vitest/maddraxiversum-search.test.js` → FAIL, Modul fehlt.

- [ ] **Step 3: `mountMapSearch` umsetzen.**
  - Den Knopf als `L.control({ position: 'topleft' })` anlegen: `leaflet-bar map-search-toggle`, darin `<button type="button" aria-label="Orte suchen" title="Orte suchen" aria-expanded aria-controls="map-search">`. Klickweitergabe an die Karte abschalten.
  - Den Index beim ersten Öffnen bauen. `labels.catalog()` erst dann aufrufen und die Antwort verwerfen, wenn inzwischen `setFog` lief. Lieferte der Katalog `null`, beim nächsten Öffnen erneut laden.
  - Das Feld behält beim Schließen seinen Text. Beim nächsten Öffnen ist er markiert, sodass Tippen ihn ersetzt.
  - Ein Treffer ist `<li role="option"><span>Name</span> <small>zweite Zeile</small></li>`. Das Leerzeichen dazwischen trennt die Teile für Screenreader. Inhalte mit `textContent` setzen, nie mit `innerHTML`. `pointerdown` auf der Liste mit `preventDefault()`, damit das Feld den Fokus behält.
  - Pfeiltasten laufen am Ende um. Tastendrücke im Feld nicht an die Karte weitergeben. `submit` verhindern.
  - Vor der Auswahl das Feld schließen. Bei Orten `places.show(name)`. Bei Landschaften `labelTarget`, `mapLongitude`, `map.setView(…, { animate: false })`, danach den Ring setzen und die Karte fokussieren.
  - Ring: nicht interaktiver `L.marker` mit `L.divIcon({ className: 'map-search-ring', iconSize: [64, 64] })` in eigener Ebene `map-search` (z-index 640, `pointer-events: none`). Entfernen bei `zoomstart`, `placeopen`, `journeyopen`, `millanopen`, Nebelwechsel und nächster Auswahl.
  - Bei `signal.abort` Ereignisse, Knopf und Ring entfernen.

- [ ] **Step 4: Einbinden.** In `maddraxiversum.js` nach `mountMapPlaces` aufrufen, wenn `places` existiert. Nach `places?.setFog(fogActive)` folgt `search?.setFog(fogActive)`. In `maddraxiversum-journeys.js` `searchopen` wie `placeopen` behandeln. In `maddraxiversum-labels.js` und `-countries.js` `searchchange` zu den Ereignissen für das Neuzeichnen ergänzen, damit Namen und Freischaltknöpfe dem Feld ausweichen.

- [ ] **Step 5: Gestaltung.** Farben ausschließlich über die Variablen von `.journey-panel`, die Lupe als CSS-Maske mit `currentColor`.
  - Ab 861 px: `left: 84px; top: 32px; width: min(354px, 100% - 56px)`, also am Platz der Romanliste.
  - Bis 860 px: `inset: 8px 8px auto`, `z-index: 2`. Das Feld liegt oben, damit die Bildschirmtastatur es nicht verdeckt.
  - Trefferliste `max-height: min(50vh, 340px)` mit Scrollen, jede Zeile mindestens 44 px. Aktive Zeile mit Hintergrund und Randstrich, nicht nur mit Farbe.
  - In `maddraxiversum-millan.css` Zeile 33 `.map-search` und `.map-search-toggle` ergänzen.

- [ ] **Step 6: Tests laufen lassen.** Run: `npm run test:vitest`, `PEST tests/Feature/MaddraxiversumSearchTest.php` und `npm run build` → PASS, die Bündelprüfung meldet nichts.
- [ ] **Step 7: Commit** – `Ortssuche auf der MAPDRAX-Karte ergänzen`

---

### Task 6: Freischalten in der Karte

**Files:**
- Modify: `resources/js/maddraxiversum-search.js`, `resources/js/maddraxiversum-countries.js`, `resources/js/maddraxiversum.js`, `resources/css/maddraxiversum-search.css`, `resources/views/maddraxiversum/index.blade.php`, `app/Http/Controllers/MaddraxiversumController.php` (`index()`)
- Test: `tests/Vitest/maddraxiversum-search.test.js`, `tests/Vitest/maddraxiversum-countries.test.js`, `tests/Feature/MaddraxiversumSearchTest.php`

**Interfaces:**
- Consumes: `searchOffer()` und Route aus Task 1, `mountMapSearch` aus Task 5.
- Produces: `data-search-offer` (JSON) und `data-search-purchase` (URL) an `#map`. Ereignis `searchrequest` an `#map` öffnet den Kaufdialog. `refresh(map, undefined, true)` nach dem Kauf der Suche, `purchaseViewport()` liefert dann zusätzlich `search: true`. `mountMapSearch` nimmt die Option `open` und öffnet damit das Feld sofort.

**Texte:** Knopf `Ortssuche freischalten`, bei Verkaufsstopp `Ortssuche · Erscheint mit dem nächsten Update`. Im Dialog nach dem Guthaben ` Die Suche findet Orte und Landschaften auf der Karte, auch unter ihrem heutigen Namen.`

- [ ] **Step 1: Tests schreiben**

```js
// maddraxiversum-search.test.js
it('offers the locked search on the same button and asks for the purchase dialog', () => {
    panel().remove();
    root.dataset.searchOffer = JSON.stringify({ search: true, title: 'Ortssuche', cost: 50, notice: null });
    const request = vi.fn();
    root.addEventListener('searchrequest', request);
    mount();
    expect(toggle().getAttribute('aria-label')).toBe('Ortssuche freischalten');
    expect(toggle().getAttribute('aria-haspopup')).toBe('dialog');
    toggle().click();
    expect(request).toHaveBeenCalledOnce();
    expect(labels.catalog).not.toHaveBeenCalled();
});

// maddraxiversum-countries.test.js
it('buys the search from its button in either view and reopens it after the reload', async () => {
    root.dataset.searchPurchase = '/ortssuche/freischalten';
    root.dataset.searchOffer = JSON.stringify({ search: true, title: 'Ortssuche', cost: 50, notice: null });
    http.post.mockRejectedValueOnce({ response: { status: 422, data: {
        offers: [], cycleOffers: {}, searchOffer: { search: true, title: 'Ortssuche', cost: 60, notice: null },
        wallet: { availableBaxx: 70 }, message: 'Preis geändert',
    } } }).mockResolvedValueOnce({ status: 201 });
    mount([], { availableBaxx: 70 })(false); // auch ohne Kartennebel
    root.dispatchEvent(new Event('searchrequest'));
    expect(find('#country-title').textContent).toBe('Ortssuche freischalten');
    expect(find('#country-balance').textContent).toContain('auch unter ihrem heutigen Namen.');
    confirm().click();
    await Promise.resolve();
    expect(confirm().textContent).toBe('Für 60 Baxx freischalten');
    confirm().click();
    await Promise.resolve();
    expect(http.post).toHaveBeenLastCalledWith('/ortssuche/freischalten', { cost: 60 }, expect.anything());
    expect(refresh).toHaveBeenCalledWith(map, undefined, true);
});
```

Dazu: `purchaseViewport()` gibt `search: true` nur bei genau diesem Wert zurück. `mount({ open: true })` zeigt das Feld mit Fokus. In `MaddraxiversumSearchTest.php`: Wer alle Länder und Zyklen, aber nicht die Suche besitzt, bekommt `data-search-offer`, `data-search-purchase` und `data-country-dialog`. Mit Suche fehlen alle drei. In einer Prüfansicht fehlen sie ebenfalls.

- [ ] **Step 2: Fehlschlag prüfen.**
- [ ] **Step 3: Umsetzen.** Die Bedingung für Angebotsdaten und Dialog in `index.blade.php` um `$searchOffer` erweitern. Nach 422 `data-search-offer` erneuern. Das Schloss ist eine zweite CSS-Maske an der Lupe.
- [ ] **Step 4: Tests laufen lassen.** Run: `npx vitest run --config vitest.config.js tests/Vitest/maddraxiversum` und `PEST tests/Feature/MaddraxiversumSearchTest.php` → PASS.
- [ ] **Step 5: Commit** – `Ortssuche direkt in der Karte freischalten`

---

### Task 7: Browsertest, Barrierefreiheit und Dokumentation

**Files:**
- Modify: `tests/e2e/feature-lifecycle.spec.js`, `tests/e2e/create-feature-lifecycle-fixture.php`, `docs/maddraxiversum-orte.md`, `docs/maddraxiversum-laender.md`, `README.md`

**Interfaces:**
- Consumes: `login`, `visitFogMap` und `AxeBuilder` aus der Spec-Datei, Oberfläche aus Task 5.

- [ ] **Step 1: Browsertest schreiben**

```js
test('map search finds present-day names, respects the fog and works on a phone', async ({ page }) => {
    test.setTimeout(90_000);
    await page.setViewportSize({ width: 1440, height: 900 });
    await login(page);
    await visitFogMap(page, 41.9, 12.5, 6);
    const open = page.getByRole('button', { name: 'Orte suchen' });
    const input = page.getByRole('combobox', { name: 'Ort oder Landschaft suchen' });
    const panel = page.getByRole('search', { name: 'Orte auf der Karte suchen' });
    await open.click();
    await input.fill('Köln');
    await expect(panel.getByRole('option').first()).toContainText('Coellen');
    expect((await new AxeBuilder({ page }).include('#map-search').analyze()).violations).toEqual([]);
    await input.press('Enter');
    await expect(page.locator('#place-title')).toContainText('Coellen');
    await expect(page.locator('#place-title')).toBeFocused();

    await open.click();
    await input.fill('Berbow');
    await expect(panel.getByRole('option')).toHaveCount(0);
    await expect(panel.getByText('Orte in gesperrten Gebieten erscheinen erst nach der Freischaltung.')).toBeVisible();
    await page.getByRole('checkbox', { name: 'Kartennebel' }).uncheck();
    await expect(panel.getByRole('option')).toHaveCount(1);

    await page.setViewportSize({ width: 390, height: 844 });
    await input.fill('Alpen');
    const box = await panel.boundingBox();
    expect(box.x).toBeGreaterThanOrEqual(0);
    expect(box.x + box.width).toBeLessThanOrEqual(390);
    await expect(input).toHaveCSS('font-size', /^(1[6-9]|2\d)/);
    await panel.getByRole('option', { name: /Eisgebirge/ }).click();
    await expect(page.locator('.map-search-ring')).toBeInViewport();
    await expect(panel).toBeHidden();
});
```

Der Kauftest nutzt ein eigenes Mitglied mit Grundzugang und genau 50 Baxx (neue Rolle `search-buyer` in der Fixture): Lupe öffnet den Dialog, axe ohne Befund, „Für 50 Baxx freischalten“ bucht einmal, nach dem Neuladen ist das Feld offen und fokussiert, und `/belohnungen` zeigt die Ortssuche als freigeschaltet.

- [ ] **Step 2: Browsertests laufen lassen.** Run: `docker compose -f docker-compose.tests.yml run --rm -T --no-deps browser node node_modules/playwright/cli.js test tests/e2e/feature-lifecycle.spec.js --grep "map search" --project=<Browser>` → PASS in Chromium, Firefox und WebKit.
- [ ] **Step 3: Sichtprüfung** auf 1440 × 900, 390 × 844 und 844 × 390: Lupe unter den Zoomknöpfen, Feld verdeckt weder sich selbst noch die Treffer, Ring auf hellem und dunklem Gelände erkennbar, Lupe im Stadtatlas von Coellen verborgen.
- [ ] **Step 4: Dokumentation.** In `docs/maddraxiversum-orte.md` nach „Kartenebenen“ den Abschnitt „Ortssuche“ mit Umfang, Rangfolge und Verhalten bei gesperrten Gebieten ergänzen. Unter „Pflege des Katalogs“ festhalten: heutige Namen gehören in `searchNames` (Orte) oder `label-search-names.json` (Landschaften), Wiki-Namen weiter in `aliases`, und `searchName` trennt gleichnamige Landschaften. In `docs/maddraxiversum-laender.md` Preis, Kaufwege und Kennung `ortssuche` ergänzen, in der README die Ortssuche bei der Weltkarte nennen.
- [ ] **Step 5: Gesamtprüfung.** Run: `npm run test:vitest`, `PEST --filter=Maddraxiversum`, `./vendor/bin/pint --test`, `npm run build` → alles grün.
- [ ] **Step 6: Commit** – `Ortssuche im Browser prüfen und dokumentieren`

## Fertig, wenn

- „Köln“, „koeln“ und „Coellen“ zum selben Ortsblatt führen und „Alpen“ das Eisgebirge markiert,
- ein Mitglied ohne Doyzland für „Köln“ kein Coellen findet und weder Ortskatalog noch Beschriftungsendpunkt den heutigen Namen ausliefern,
- die Suche für 50 Baxx unter `/belohnungen` und in der Karte freischaltbar ist, genau einmal abgebucht wird und Preisänderungen aus der Verwaltung auf beiden Wegen gelten,
- ohne Freischaltung weder Suchfeld noch heutige Namen ausgeliefert werden,
- die Suche mit Tastatur, Screenreader und auf 390 px Breite bedienbar ist,
- alle Prüfungen aus Task 7 bestanden sind.
