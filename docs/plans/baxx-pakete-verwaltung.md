# Baxx-Pakete verwalten – Implementierungsplan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Projektstand 28.12.2026** · `main` bei `0c26a6086` · Status: am 28.12.2026 freigegeben

**Ziel:** Admins legen unter `/belohnungen/admin` fest, welche Baxx-Pakete es für welchen Euro-Betrag gibt, und schalten die spätere Seite `/baxx-kaufen` ein oder aus. Standard ist „aus“.

**Architektur:** Die Pakete und der Schalter bekommen je eine kleine Tabelle. Bedient werden sie in einer eigenen Livewire-Komponente, die als neuer Tab „Baxx-Pakete“ in der vorhandenen Seite sitzt. `/baxx-kaufen` selbst, PayPal und die Gutschrift folgen in einem eigenen PR.

**Technik:** Laravel 13, Livewire 4, maryUI, Pest. Keine neue Abhängigkeit, kein neues JavaScript. Eine Migration.

**Spezifikation:** Die Abschnitte „Deine Entscheidungen“ bis „Nicht enthalten“ in dieser Datei.

## Deine Entscheidungen vom 28.12.2026

| Frage | Festgelegt |
| --- | --- |
| Was tut der Schalter, solange es die Seite nicht gibt? | Er ist bedienbar und speichert seinen Zustand. Ein Hinweis sagt, dass die Seite noch folgt |
| Was bedeutet der Euro-Betrag? | Fester Betrag. 5 € ergeben genau 1 Baxx |
| Was geht mit bestehenden Paketen? | Bearbeiten und deaktivieren, nicht löschen |
| Welche Angaben hat ein Paket? | Baxx, Betrag und Status. Der Name entsteht daraus, sortiert wird nach Baxx-Menge |

## So sieht es aus

```
 Belohnungen │ Vergaberegeln │ Baxx-Pakete ② │ Freischaltungen │ Statistiken │ Downloads
 ─────────────────────────────────────────────────────────────────────────────────────
 ┌ Seite „Baxx kaufen“ ──────────────────────────────────────────────────────────────┐
 │ (○  ) Seite /baxx-kaufen aktiv                                                    │
 │ Die Seite folgt mit einem späteren Update. Bleibt der Schalter an, ist sie danach │
 │ sofort für die Mitglieder sichtbar.                                               │
 └───────────────────────────────────────────────────────────────────────────────────┘
                                                                     [+ Neues Paket]
 Paket                   Baxx    Betrag     Status     Aktionen
 1 Baxx für 5,00 €       1       5,00 €     ✓ Aktiv    ✎  👁
 5 Baxx für 20,00 €      5       20,00 €    ✓ Aktiv    ✎  👁
```

- **Neues Paket / Bearbeiten:** Ein Dialog mit „Anzahl Baxx“, „Betrag in Euro“ und „Aktiv“. Nach dem Speichern steht das Paket sofort in der Liste.
- **Startpakete:** 1 Baxx für 5,00 € und 5 Baxx für 20,00 €, beide aktiv. Die Migration legt sie an, damit sie auch auf der Testinstanz und in Production vorhanden sind.
- **Zugriff:** Nur die Rolle Admin, wie heute schon auf der ganzen Seite. Vorstand und Kassenwart sehen sie nicht.

### Meine Annahmen, die du ändern kannst

1. Jede Baxx-Menge gibt es nur einmal. Sonst stünden zwei Pakete mit 5 Baxx zu verschiedenen Beträgen nebeneinander. Für einen neuen Betrag bearbeitest du das vorhandene Paket.
2. Erlaubt sind 1 bis 1.000 Baxx und 1,00 € bis 1.000,00 €, auch mit Cent-Beträgen. Die Grenzen fangen Tippfehler ab.
3. Du kannst die Seite auch ohne aktives Paket einschalten. Dann erscheint eine Warnung, eine Sperre gibt es nicht.
4. Neue Pakete sind im Dialog auf „Aktiv“ voreingestellt.
5. Im Adminbereich steht neutral „Betrag“ statt „Spende“. Ob das Wort auf der Kaufseite passt, ist noch zu klären (siehe unten).

### Nicht enthalten

`/baxx-kaufen` und jeder Link dorthin, PayPal, Bestellungen, Gutschriften, Mails, Kassenbuch-Einträge und Verkaufsstatistiken.

### Für den Folge-PR zu klären

Diese Punkte ändern nichts an diesem PR, sollten aber vor der Kaufseite entschieden sein:

- **Rangliste und Meilensteine:** Guthaben, Bestenliste und Dashboard-Meldungen („hat die ersten Baxx verdient“) lesen alle dieselbe Tabelle `user_points`. Gekaufte Baxx würden dort ohne weiteren Eingriff wie verdiente zählen.
- **Zahlungsweg:** Bisher gibt es nur einen PayPal.me-Link mit manueller Bestätigung durch den Vorstand (Fantreffen) und den Spendenbutton. Eine automatische Gutschrift braucht die PayPal-Schnittstelle.
- **„Spende“ mit Gegenleistung:** Wer für sein Geld Baxx bekommt, spendet steuerlich in der Regel nicht. Auch Widerrufsrecht und die PayPal-Option „Freunde & Familie“ spielen hinein. Das ist keine Rechtsberatung, bitte mit Kassenwart oder Steuerberatung klären.
- **Kaufbeleg:** Pakete sind änderbar. Ein Kauf muss Baxx und Betrag deshalb selbst speichern, nicht nur das Paket.
- **„Alle Nutzer“:** Auch Anwärter, oder nur Mitglieder?
- **Schalter:** Die Seite fragt `BaxxShopSetting::pageIsActive()` ab. Der Hinweistext im Adminbereich entfällt dann. Vor dem Deployment prüfen, ob der Schalter schon an ist.

### Geprüfte Ansätze

| Ansatz | Bewertung |
| --- | --- |
| **Eigene Livewire-Komponente im neuen Tab (gewählt)** | Bleibt auf `/belohnungen/admin`, ist für sich testbar und lädt bei Änderungen nicht die ganze Verwaltung neu |
| Alles in `BelohnungenAdmin` ergänzen | Entspricht dem bisherigen Muster, die Klasse hat aber schon 1.013 Zeilen |
| Eigene Unterseite wie „Maddraxikon-Baxx“ | Übersichtlich, liegt aber nicht mehr auf der gewünschten Seite |

| Speicherort des Schalters | Bewertung |
| --- | --- |
| **Tabelle `baxx_shop_settings` mit einer Zeile (gewählt)** | Klarer Datentyp, übersteht Cache-Leerungen, bietet Platz für spätere PayPal-Einstellungen |
| Allgemeine Schlüssel-Wert-Tabelle | Lohnt sich für einen einzigen Schalter nicht |
| `.env` oder Config | Admins könnten sie nicht im Browser ändern |

## Global Constraints

- Eigener Branch `feature/baxx-pakete` von `origin/main`. Der aktuelle Branch `fix/romane-crawler-absichern` ist bereits als #918 gemergt. Commits und Pull Request ohne Attributionszeilen.
- Oberfläche auf Deutsch, Anrede „Du“. Texte exakt wie in Task 2 und 3.
- Geld immer als ganze Cent (`price_cents`). Umrechnung und Anzeige nur über `App\Support\Euro` (`toCents()`, `format()`, `decimal()`).
- Keine Route `/baxx-kaufen` und kein Verweis darauf außerhalb des Adminbereichs.
- `public/changelog.json` bleibt unverändert, es wird erst beim Release gepflegt. `config/navigation.php` und `config/tours.php` bleiben unverändert, weil kein Menüpunkt dazukommt.
- PHP 8.6 gibt es nur im Teststack. `PEST <Argumente>` steht im Folgenden für `node tools/testing/run.mjs php <Argumente>`, `PHP <Argumente>` für `docker compose -f docker-compose.tests.yml run --rm -T --no-deps php php <Argumente>`.

## Review Focus

1. Betrag als „1.000,00“, „20 €“, leer oder mit 20 Ziffern: verständliche Meldung am Feld, kein Serverfehler. → Task 2
2. Anzahl leer, „2,5“ oder 0: Meldung am Feld. → Task 2
3. Beim Bearbeiten bleibt die Baxx-Menge gleich: Das Paket kollidiert nicht mit sich selbst. → Task 2
4. Bearbeiten abgebrochen, danach „Neues Paket“: leeres Formular ohne alte Fehlermeldungen, das alte Paket bleibt unverändert. → Task 2
5. Der Nutzer verliert die Admin-Rolle bei offenem Tab: Speichern und Umschalten enden mit 403. Die eingebettete Komponente ist einzeln ansprechbar und prüft deshalb selbst. → Task 2

## Dateien

| Datei | Aufgabe |
| --- | --- |
| `database/migrations/2026_12_29_100000_create_baxx_shop_tables.php` | neu, beide Tabellen, Startpakete, Schalter auf „aus“ |
| `app/Models/BaxxPackage.php` | neu, Paket mit Bezeichnung |
| `app/Models/BaxxShopSetting.php` | neu, Schalter lesen und setzen |
| `database/factories/BaxxPackageFactory.php` | neu |
| `app/Livewire/BaxxPaketeAdmin.php` | neu, Pakete und Schalter bedienen |
| `resources/views/livewire/baxx-pakete-admin.blade.php` | neu, Schalter, Tabelle, Dialog |
| `app/Livewire/BelohnungenAdmin.php` | Zähler am neuen Tab |
| `resources/views/livewire/belohnungen-admin.blade.php` | neuer Tab |
| `README.md` | kurzer Abschnitt zur Bedienung |
| `tests/Feature/BaxxPaketeAdminTest.php` | neu |
| `tests/Feature/BelohnungenAdminTest.php` | Zähler und Einbettung |

---

### Task 1: Tabellen und Modelle

**Files:**
- Create: Migration, `app/Models/BaxxPackage.php`, `app/Models/BaxxShopSetting.php`, `database/factories/BaxxPackageFactory.php`
- Test: `tests/Feature/BaxxPaketeAdminTest.php`

**Interfaces:**
- Produces:
  - `BaxxPackage` mit `baxx: int`, `price_cents: int`, `is_active: bool`, `scopeActive(Builder $query): Builder` und dem Attribut `label: string` → `5 Baxx für 20,00 €`
  - `BaxxPackageFactory` mit Zustand `inactive()`. `baxx` ist eindeutig zwischen 10 und 1000, damit es nicht mit den Startpaketen kollidiert.
  - `BaxxShopSetting::pageIsActive(): bool` und `BaxxShopSetting::setPageActive(bool $active): void`

**Tabellen:**

| Tabelle | Spalten |
| --- | --- |
| `baxx_packages` | `id`, `baxx` unsignedInteger unique, `price_cents` unsignedInteger, `is_active` boolean default true, timestamps |
| `baxx_shop_settings` | `id`, `is_active` boolean default false, timestamps |

- [ ] **Step 1: Branch anlegen** – `git fetch origin && git switch -c feature/baxx-pakete origin/main`. Diese Plandatei ist noch nicht versioniert und wandert mit.
- [ ] **Step 2: Tests schreiben.** Kopf der Datei wie in `BelohnungenAdminTest.php` (`CreatesUserWithRole`, `RefreshDatabase`).

```php
test('the shop starts switched off with the two starter packages', function (): void {
    expect(BaxxShopSetting::pageIsActive())->toBeFalse()
        ->and(BaxxPackage::orderBy('baxx')->get(['baxx', 'price_cents', 'is_active'])->toArray())->toBe([
            ['baxx' => 1, 'price_cents' => 500, 'is_active' => true],
            ['baxx' => 5, 'price_cents' => 2000, 'is_active' => true],
        ])
        ->and(BaxxPackage::firstWhere('baxx', 5)->label)->toBe('5 Baxx für 20,00 €');
});

test('the page switch is stored once and defaults to off without a row', function (): void {
    BaxxShopSetting::setPageActive(true);
    BaxxShopSetting::setPageActive(true);
    expect(BaxxShopSetting::pageIsActive())->toBeTrue()->and(BaxxShopSetting::count())->toBe(1);

    BaxxShopSetting::query()->delete();
    expect(BaxxShopSetting::pageIsActive())->toBeFalse();
    BaxxShopSetting::setPageActive(true);
    expect(BaxxShopSetting::pageIsActive())->toBeTrue();
});

test('only active packages are offered', function (): void {
    BaxxPackage::factory()->inactive()->create(['baxx' => 10]);
    expect(BaxxPackage::active()->orderBy('baxx')->pluck('baxx')->all())->toBe([1, 5]);
});
```

- [ ] **Step 3: Fehlschlag prüfen.** Run: `PEST tests/Feature/BaxxPaketeAdminTest.php` → FAIL, `BaxxPackage` fehlt.
- [ ] **Step 4: Migration, Modelle und Factory umsetzen.** Die Migration fügt Startpakete und Schalterzeile per `DB::table()->insert()` ein, `down()` entfernt beide Tabellen. `setPageActive()` ändert die vorhandene Zeile und legt nur ohne Zeile eine an. Kein Cache.
- [ ] **Step 5: Tests laufen lassen.** Run: `PEST tests/Feature/BaxxPaketeAdminTest.php` → PASS.
- [ ] **Step 6: Commit** – `Tabellen für Baxx-Pakete und den Schalter der Kaufseite anlegen` (mit dieser Plandatei)

---

### Task 2: Pakete und Schalter bedienen

**Files:**
- Create: `app/Livewire/BaxxPaketeAdmin.php`, `resources/views/livewire/baxx-pakete-admin.blade.php`
- Test: `tests/Feature/BaxxPaketeAdminTest.php`

**Interfaces:**
- Consumes: `BaxxPackage`, `BaxxShopSetting` aus Task 1, `Euro` aus `app/Support`
- Produces: Livewire-Komponente `BaxxPaketeAdmin` (`<livewire:baxx-pakete-admin />`)
  - Eigenschaften `bool $pageActive`, `bool $showModal = false`, `?int $editingId = null`, `string $baxx = ''`, `string $betrag = ''`, `bool $isActive = true`
  - `boot(): void` (403 ohne Rolle Admin, wie `BelohnungenAdmin::boot()`), `mount(): void`, Computed `packages()` nach `baxx` sortiert
  - `updatedPageActive(bool $active): void`, `openCreate(): void`, `openEdit(int $packageId): void`, `save(): void`, `toggleActive(int $packageId): void`
  - Ereignis `baxx-packages-changed` nach jedem neu angelegten Paket

**Prüfregeln und Meldungen** (jeweils mit `bail`, damit `Euro::toCents()` nur gültige Eingaben bekommt):

| Feld | Regel | Meldung |
| --- | --- | --- |
| `baxx` | required | `Bitte gib die Anzahl der Baxx an.` |
| `baxx` | integer | `Bitte gib eine ganze Zahl ein.` |
| `baxx` | between:1,1000 | `Möglich sind 1 bis 1.000 Baxx.` |
| `baxx` | unique, außer beim bearbeiteten Paket | `Für diese Anzahl gibt es schon ein Paket. Bearbeite es in der Liste.` |
| `betrag` | required | `Bitte gib einen Betrag an.` |
| `betrag` | max:10 und `Euro::VALIDATION_RULE` | `Bitte gib nur eine Zahl ohne Tausenderpunkt ein, zum Beispiel 20 oder 20,00.` |
| `betrag` | 100 bis 100000 Cent | `Möglich sind 1,00 € bis 1.000,00 €.` |

**Texte der Ansicht:**

- Feld über dem Schalter: `Seite „Baxx kaufen“`. Schalter: `Seite /baxx-kaufen aktiv`. Hinweis: `Die Seite folgt mit einem späteren Update. Bleibt der Schalter an, ist sie danach sofort für die Mitglieder sichtbar.`
- Warnung, wenn der Schalter an und kein Paket aktiv ist: `Kein Paket ist aktiv. Auf der Seite gäbe es nichts zu kaufen.`
- Tabelle: `Paket`, `Baxx`, `Betrag`, `Status`, `Aktionen`. Status und Aktionen wie in der Belohnungstabelle (`x-badge`, `x-ui.icon-action`).
- Dialog: `Neues Paket` / `Paket bearbeiten`, Felder `Anzahl Baxx` (`type="number"`, `min="1"`), `Betrag in Euro` (`inputmode="decimal"`, Platzhalter `20,00`), `Aktiv`, Knöpfe `Abbrechen` und `Speichern`.
- Toasts: `Paket angelegt`, `Paket aktualisiert`, `Paket aktiviert`, `Paket deaktiviert`, `Seite aktiviert`, `Seite deaktiviert`.
- `data-testid`: `baxx-shop-toggle`, `baxx-package-add`, `baxx-package-save`.

- [ ] **Step 1: Tests schreiben**

```php
test('an admin creates a package that appears in the sorted list', function (): void {
    $this->actingAdmin();
    $component = Livewire::test(BaxxPaketeAdmin::class)->call('openCreate')
        ->set('baxx', '3')->set('betrag', '12,50')->call('save')
        ->assertHasNoErrors()->assertSet('showModal', false)->assertDispatched('baxx-packages-changed')
        ->assertSee('3 Baxx für 12,50 €');
    expect($component->instance()->packages()->pluck('label')->all())
        ->toBe(['1 Baxx für 5,00 €', '3 Baxx für 12,50 €', '5 Baxx für 20,00 €']);
    $this->assertDatabaseHas('baxx_packages', ['baxx' => 3, 'price_cents' => 1250, 'is_active' => true]);
});

test('an admin changes the price of a package without colliding with itself', function (): void {
    $this->actingAdmin();
    $package = BaxxPackage::firstWhere('baxx', 5);
    Livewire::test(BaxxPaketeAdmin::class)->call('openEdit', $package->id)
        ->assertSet('baxx', '5')->assertSet('betrag', '20,00')
        ->set('betrag', '18')->set('isActive', false)->call('save')->assertHasNoErrors();
    expect($package->refresh()->price_cents)->toBe(1800)->and($package->is_active)->toBeFalse()
        ->and(BaxxPackage::count())->toBe(2);
});

test('invalid input is explained at the field and saves nothing', function (string $field, string $value, string $message): void {
    $this->actingAdmin();
    $component = Livewire::test(BaxxPaketeAdmin::class)->call('openCreate')
        ->set('baxx', '7')->set('betrag', '30')->set($field, $value)->call('save')
        ->assertHasErrors($field)->assertSet('showModal', true);
    expect($component->errors()->first($field))->toContain($message)
        ->and(BaxxPackage::count())->toBe(2);
})->with([
    'no baxx' => ['baxx', '', 'Bitte gib die Anzahl der Baxx an.'],
    'fractional baxx' => ['baxx', '2,5', 'Bitte gib eine ganze Zahl ein.'],
    'zero baxx' => ['baxx', '0', 'Möglich sind 1 bis 1.000 Baxx.'],
    'too many baxx' => ['baxx', '1001', 'Möglich sind 1 bis 1.000 Baxx.'],
    'existing amount' => ['baxx', '5', 'Für diese Anzahl gibt es schon ein Paket.'],
    'no price' => ['betrag', '', 'Bitte gib einen Betrag an.'],
    'thousands separator' => ['betrag', '1.000,00', 'ohne Tausenderpunkt'],
    'currency sign' => ['betrag', '20 €', 'ohne Tausenderpunkt'],
    'overflow' => ['betrag', '99999999999999999999', 'ohne Tausenderpunkt'],
    'below one euro' => ['betrag', '0,99', 'Möglich sind 1,00 € bis 1.000,00 €.'],
    'above the limit' => ['betrag', '1000,01', 'Möglich sind 1,00 € bis 1.000,00 €.'],
]);

test('the limits and surrounding spaces are allowed', function (string $baxx, string $betrag, int $cents): void {
    $this->actingAdmin();
    Livewire::test(BaxxPaketeAdmin::class)->call('openCreate')
        ->set('baxx', $baxx)->set('betrag', $betrag)->call('save')->assertHasNoErrors();
    $this->assertDatabaseHas('baxx_packages', ['baxx' => (int) $baxx, 'price_cents' => $cents]);
})->with([['2', '1', 100], ['1000', '1000,00', 100000], ['3', ' 12,50 ', 1250]]);

test('a new package starts empty after an abandoned edit', function (): void {
    $this->actingAdmin();
    $package = BaxxPackage::firstWhere('baxx', 5);
    Livewire::test(BaxxPaketeAdmin::class)->call('openEdit', $package->id)
        ->set('betrag', 'abc')->call('save')->assertHasErrors('betrag')
        ->set('showModal', false)->call('openCreate')
        ->assertHasNoErrors()->assertSet('editingId', null)
        ->assertSet('baxx', '')->assertSet('betrag', '')->assertSet('isActive', true);
    expect($package->refresh()->price_cents)->toBe(2000);
});

test('packages can be taken out of the offer and put back', function (): void {
    $this->actingAdmin();
    $package = BaxxPackage::firstWhere('baxx', 1);
    $component = Livewire::test(BaxxPaketeAdmin::class)->call('toggleActive', $package->id);
    expect($package->refresh()->is_active)->toBeFalse();
    $component->call('toggleActive', $package->id);
    expect($package->refresh()->is_active)->toBeTrue();
});

test('the switch is stored and warns when nothing is on offer', function (): void {
    $this->actingAdmin();
    $warning = 'Kein Paket ist aktiv.';
    Livewire::test(BaxxPaketeAdmin::class)->assertSet('pageActive', false)
        ->assertSee('Die Seite folgt mit einem späteren Update.')
        ->set('pageActive', true)->assertDontSee($warning);
    expect(BaxxShopSetting::pageIsActive())->toBeTrue();

    BaxxPackage::query()->update(['is_active' => false]);
    Livewire::test(BaxxPaketeAdmin::class)->assertSet('pageActive', true)->assertSee($warning)
        ->set('pageActive', false)->assertDontSee($warning);
    expect(BaxxShopSetting::pageIsActive())->toBeFalse();
});

test('other roles are rejected', function (Role $role): void {
    $this->actingMember($role);
    Livewire::test(BaxxPaketeAdmin::class)->assertForbidden();
})->with([Role::Mitglied, Role::Kassenwart, Role::Vorstand]);

test('an open tab stops working once the admin role is gone', function (string $method, array $arguments): void {
    $this->actingAdmin();
    $component = Livewire::test(BaxxPaketeAdmin::class);
    $this->actingVorstand();
    $component->call($method, ...$arguments)->assertForbidden();
    expect(BaxxShopSetting::pageIsActive())->toBeFalse()->and(BaxxPackage::active()->count())->toBe(2);
})->with([['save', []], ['toggleActive', [1]], ['$set', ['pageActive', true]]]);
```

- [ ] **Step 2: Fehlschlag prüfen.** Run: `PEST tests/Feature/BaxxPaketeAdminTest.php` → FAIL, `BaxxPaketeAdmin` fehlt.
- [ ] **Step 3: Komponente und Ansicht umsetzen.** `$baxx` und `$betrag` sind Strings, damit geleerte Felder als Validierungsfehler enden und nicht als Typfehler. Beim Öffnen des Dialogs Felder und Fehler zurücksetzen. Betrag im Formular mit Komma: `str_replace('.', ',', Euro::decimal($cents))`. Der Schalter nutzt `wire:model.live="pageActive"` und speichert den Zielzustand, ein Doppelklick kehrt ihn also nicht unbemerkt um.
- [ ] **Step 4: Tests laufen lassen.** Run: `PEST tests/Feature/BaxxPaketeAdminTest.php` → PASS.
- [ ] **Step 5: Commit** – `Baxx-Pakete und Schalter der Kaufseite im Adminbereich bedienen`

---

### Task 3: Tab, Dokumentation und Abnahme

**Files:**
- Modify: `app/Livewire/BelohnungenAdmin.php` (`tabBadges()`), `resources/views/livewire/belohnungen-admin.blade.php`, `README.md`
- Test: `tests/Feature/BelohnungenAdminTest.php`

**Interfaces:**
- Consumes: `<livewire:baxx-pakete-admin />` und Ereignis `baxx-packages-changed` aus Task 2, `BaxxPackage` aus Task 1
- Produces: Tab `packages`, erreichbar über `/belohnungen/admin?activeTab=packages`. `tabBadges()` enthält `'packages' => int`.

- [ ] **Step 1: Tests schreiben.** Im Test `tab badges summarize admin sections` den Eintrag `'packages' => BaxxPackage::count()` nach `'rules'` ergänzen. Dazu neu:

```php
test('the packages tab embeds the package administration and refreshes its badge', function (): void {
    $this->actingAdmin();
    Config::set('app.testing_minimal_belohnungen_admin', false);
    $this->get(route('rewards.admin', ['activeTab' => 'packages']))->assertOk()
        ->assertSeeLivewire(BaxxPaketeAdmin::class)->assertSee('Baxx-Pakete')->assertSee('5 Baxx für 20,00 €');

    $component = Livewire::test(BelohnungenAdmin::class);
    // maryUI schreibt HTML-Kommentare vor den Badge-Wert.
    $badge = '/Baxx-Pakete\s.{0,400}?badge-accent[^>]*>(?:\s|<!--.*?-->)*%d\s/s';
    expect($component->html())->toMatch(sprintf($badge, 2));
    BaxxPackage::factory()->create();
    expect($component->dispatch('baxx-packages-changed')->html())->toMatch(sprintf($badge, 3));
});
```

- [ ] **Step 2: Fehlschlag prüfen.** Run: `PEST tests/Feature/BelohnungenAdminTest.php` → FAIL, `packages` fehlt. Pest bricht nach dem ersten Fehler ab (`stopOnFailure`).
- [ ] **Step 3: Tab einbauen.** Nach „Vergaberegeln“: `name="packages"`, `label="Baxx-Pakete"`, `icon="o-banknotes"`, `badge-class="badge-accent"`. In `BelohnungenAdmin` eine leere Methode mit `#[On('baxx-packages-changed')]`, die nur neu rendert. Beschreibung im Seitenkopf: `Verwalte Belohnungen, Vergaberegeln, Baxx-Pakete, Downloads und Freischaltungen in einer zentralen Administrationsansicht.`
- [ ] **Step 4: README ergänzen.** Neuer Abschnitt vor „Maddraxikon-Baxx-Regeln verwalten“ samt Eintrag im Inhaltsverzeichnis:

```markdown
## Baxx-Pakete verwalten

Admins legen unter `/belohnungen/admin` im Tab „Baxx-Pakete“ fest, wie viele Baxx es
für welchen Euro-Betrag gibt. Zum Start gibt es 1 Baxx für 5 € und 5 Baxx für 20 €.
Pakete lassen sich bearbeiten und deaktivieren, aber nicht löschen.

Der Schalter für die Seite `/baxx-kaufen` ist standardmäßig aus. Die Seite selbst folgt
mit einem späteren Update. Bleibt der Schalter an, ist sie danach sofort sichtbar.
```

- [ ] **Step 5: Tests und Prüfungen laufen lassen.** Die Befehle sind unabhängig voneinander. Erwartet wird überall PASS beziehungsweise keine Meldung.

```
PEST tests/Feature/BelohnungenAdminTest.php tests/Feature/BaxxPaketeAdminTest.php tests/Feature/VerwaltungTest.php
PHP vendor/bin/pint --test
PHP vendor/bin/phpstan analyse --memory-limit=1G
PHP vendor/bin/rector process --dry-run
PHP vendor/bin/pest tests/Arch.php --compact
docker compose -f docker-compose.tests.yml run --rm -T --no-deps browser node node_modules/playwright/cli.js test tests/e2e/dependency-ui.spec.js --project=chromium
```

- [ ] **Step 6: Im Browser abnehmen.** Im Docker-Dev-Stack als Admin, hell und dunkel, bei 1440 px und 375 px Breite:
  - Der Dialog liegt über der ganzen Seite, obwohl er im Tab sitzt. Er schließt mit Escape, und der Fokus bleibt darin.
  - Ein neues Paket erscheint sofort, der Zähler am Tab steigt mit.
  - Der Schalter behält seinen Zustand nach dem Neuladen und steht danach wieder auf „aus“.
  - Die Tabelle lässt sich auf dem Handy bedienen, die Seite selbst scrollt nicht seitlich.
  - `/baxx-kaufen` liefert 404.
- [ ] **Step 7: Commit** – `Tab „Baxx-Pakete“ in die Belohnungsverwaltung einbauen`. Danach Pull Request gegen `main`, sobald du zustimmst.
