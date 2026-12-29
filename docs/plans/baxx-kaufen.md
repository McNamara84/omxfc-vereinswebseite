# Seite „Baxx kaufen“ – Implementierungsplan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Projektstand 28.12.2026** · `main` bei `49a4f2c15` · Status: Freigegeben am 29.12.2026

**Ziel:** Mitglieder kaufen auf `/baxx-kaufen` ein Baxx-Paket und zahlen über PayPal.me. Kassenwart, Vorstand oder Admin bestätigen den Geldeingang. Erst dann kommen die Baxx aufs Guthaben und die Einnahme ins Kassenbuch.

**Architektur:** Jeder Kauf ist eine Zeile in der neuen Tabelle `baxx_purchases` mit eigener Baxx-Menge und eigenem Betrag. Gekaufte Baxx stehen nur dort und nicht in `user_points`. Das Guthaben rechnet sie an einer einzigen Stelle dazu, Rangliste und Meilensteine bleiben dadurch ohne Eingriff bei verdienten Baxx. Ein Service führt alle Statuswechsel unter Zeilensperren aus.

**Technik:** Laravel 13, Livewire 4, maryUI, Pest. Keine neue Abhängigkeit, kein neues JavaScript. Eine Migration.

**Spezifikation:** Die Abschnitte „Deine Entscheidungen“ bis „Nicht enthalten“ in dieser Datei.

## Deine Entscheidungen vom 28.12.2026

| Frage | Festgelegt |
| --- | --- |
| Zahlungsweg | PayPal.me-Link mit Bestätigung von Hand |
| PayPal-Konto | Dasselbe wie beim Fantreffen (`PAYPAL_ME_USERNAME`) |
| Rangliste, Meilensteine, Abzeichen | Gekaufte Baxx zählen dort nicht, nur beim Ausgeben |
| Bezeichnung | Neutral „Baxx kaufen“, mit Hinweis, dass es keine Zuwendungsbestätigung gibt |
| Kassenbuch | Automatische Einnahme bei Bestätigung, Gebühr als eigene Ausgabe, Gegenbuchung bei Erstattung |
| Wer bestätigt? | Admin, Vorstand und Kassenwart |
| Erstattung | Nur ganz und nur, wenn das Guthaben die gekauften Baxx noch deckt |
| Schalter | Rückfrage beim Einschalten, keine beim Ausschalten |
| Menü | Eigener Menüpunkt mit Tourschritt und Link beim Guthaben |
| Meldung | Mail an den Kassenwart und Dashboard-Aufgabe nach „Ich habe bezahlt“, Mail ans Mitglied nach der Gutschrift |
| Offene Käufe | Höchstens einer je Mitglied, Storno von Hand, nichts verfällt |

**Korrektur zu meiner Frage „Wer bestätigt?“:** Dort stand, der Vorstand dürfe heute nicht ins Kassenbuch buchen. Das stimmt nicht: Die Prüfung in `KassenbuchEntryRequest` lässt ihn zu. Deine Wahl gibt dem Vorstand also kein neues Recht.

## So sieht es aus

**Mitglied, Schritt 1:**

```
 Baxx kaufen
 Du willst eine Belohnung, dir fehlen aber Baxx? Hier kaufst du welche dazu.
 Das Geld kommt dem Verein zugute.
 ┌ 1 Baxx ────────┐ ┌ 5 Baxx ────────┐    Gut zu wissen
 │ 5,00 €         │ │ 20,00 €        │    · Gekaufte Baxx gibst du aus wie verdiente.
 │ [ Kaufen ]     │ │ [ Kaufen ]     │      Für Rangliste und Meilensteine zählen sie nicht.
 └────────────────┘ └────────────────┘    · Für den Kauf gibt es keine Zuwendungsbestätigung.
                                          · Fragen? kassenwart@maddrax-fanclub.de
```

**Schritt 2, nach dem Klick auf „Kaufen“:**

```
 Dein Kauf BX-0012: 5 Baxx für 20,00 €
 1. Zahle 20,00 € über PayPal.              [ Mit PayPal bezahlen ↗ ]
 2. Gib dabei „BX-0012“ als Mitteilung an.
 3. Melde uns danach die Zahlung.           [ Ich habe bezahlt ]
 [ Kauf stornieren ]
```

**Schritt 3, nach „Ich habe bezahlt“:** „Danke! Wir prüfen die Zahlung für BX-0012. Du bekommst eine Mail, sobald deine 5 Baxx gutgeschrieben sind.“ Darunter stehen die letzten fünf Käufe mit Status.

**Kassenwart, Vorstand, Admin** unter „Baxx-Käufe“ im Menü Vorstand:

```
 Offen (2) │ Alle
 Nr.      Mitglied     Paket                Status            Aktionen
 BX-0012  Aruula       5 Baxx für 20,00 €   Zahlung gemeldet  [Bestätigen] [Stornieren]
 BX-0009  Matt         1 Baxx für 5,00 €    Zahlung offen     [Bestätigen] [Stornieren]
 BX-0007  Rulfan       5 Baxx für 20,00 €   Gutgeschrieben    [Erstatten]
```

„Bestätigen“ fragt nach dem Tag des Zahlungseingangs (vorbelegt mit heute) und der PayPal-Gebühr (darf leer bleiben).

### Meine Annahmen, die du ändern kannst

1. Nach „Ich habe bezahlt“ kann nur noch die Verwaltung stornieren. Sonst verschwände ein Kauf, für den schon Geld unterwegs ist.
2. Die Verwaltung kann auch einen Kauf bestätigen, den das Mitglied nicht gemeldet hat.
3. Ist der Schalter aus, liefert `/baxx-kaufen` auch bei einem offenen Kauf 404. Die Verwaltung kann ihn weiter bestätigen oder stornieren. Der Admin-Tab zeigt, wie viele Käufe offen sind.
4. Wer bestätigen darf, darf das auch beim eigenen Kauf. In der Liste steht, wer bestätigt hat.
5. Das Geld einer Erstattung sendet der Kassenwart in PayPal selbst zurück. Die Website bucht nur Baxx und Kassenbuch. Die PayPal-Gebühr wird dabei nicht zurückgebucht.
6. Im Kassenbuch steht die Kaufnummer statt des Namens, zum Beispiel „Baxx-Kauf BX-0012 (5 Baxx)“.
7. Löscht jemand sein Konto, bleibt der Kauf ohne Bezug zur Person erhalten, damit das Kassenbuch nachvollziehbar bleibt.
8. Die Mail geht an `kassenwart@maddrax-fanclub.de`. Über `PAYPAL_BAXX_EMAIL` lässt sich die Adresse ändern.
9. „Baxx-Käufe“ im Menü Vorstand ist immer sichtbar, auch bei ausgeschaltetem Schalter.
10. Die Datenschutzseite bekommt einen Absatz zu Baxx-Käufen. Den Text findest du in Task 6, bitte lies ihn mit.

### Nicht enthalten

PayPal-Schnittstelle, automatische Zuordnung von Zahlungen, Teilerstattungen, Verkaufsstatistik, Links von anderen Seiten mit fehlendem Guthaben, Änderungen am Zahlungsweg des Fantreffens.

### Vor dem Einschalten zu klären

Der Code kann vorher live gehen, der Schalter sollte bis dahin aus bleiben. Das ist keine Rechts- oder Steuerberatung.

- **Kassenwart oder Steuerberatung:** Wie werden die Einnahmen steuerlich eingeordnet, und braucht die Seite Angaben zum Widerrufsrecht?
- **PayPal-Konto:** Ist der PayPal.me-Link geschäftlich eingestuft? Die README nennt „Freunde & Familie“. Für Verkäufe ist diese Option nicht vorgesehen, die Seite erwähnt sie deshalb nicht.
- **Schalter auf Production und Testinstanz:** Steht er schon auf „an“, ist die Seite nach dem Deployment sofort sichtbar. Vorher im Tab „Baxx-Pakete“ nachsehen.

### Geprüfte Ansätze

| Wo stehen gekaufte Baxx? | Bewertung |
| --- | --- |
| **Eigene Tabelle, Guthaben addiert sie (gewählt)** | Eine geänderte Berechnung in `RewardService::getWalletState()`, die alle Seiten schon nutzen. Rangliste, Meilensteine und Abzeichen bleiben unberührt |
| Buchung in `user_points` mit Kennzeichen | Alle Abfragen für Rang, Bestenliste, Wochenwerte, Profil und Meilensteine müssten sie ausfiltern. Eine vergessene Stelle fällt nicht auf |

| Wo wird bestätigt? | Bewertung |
| --- | --- |
| **Eigene Seite `/admin/baxx-kaeufe` (gewählt)** | Für alle drei Rollen erreichbar und direkt aus Mail und Dashboard verlinkbar |
| Tab unter `/belohnungen/admin` | Diese Seite sehen nur Admins |
| Abschnitt im Kassenbuch | Passt fachlich, die Seite lädt aber schon Mitglieder, Einträge und Anfragen |

## Global Constraints

- Branch `feature/baxx-kaufen` von `origin/main`. Commits und Pull Request ohne Attributionszeilen.
- Oberfläche deutsch mit Anrede „du“, im Satz klein wie auf den Nachbarseiten. Texte exakt wie in diesem Plan.
- Geld immer als ganze Cent. Umrechnung und Anzeige nur über `App\Support\Euro`.
- Gekaufte Baxx erzeugen nie eine Zeile in `user_points`.
- Reihenfolge der Sperren: `users`, dann `baxx_purchases`, dann `kassenstand`. `RewardService` sperrt ebenfalls zuerst `users`.
- Mails erst nach abgeschlossener Transaktion einreihen.
- `public/changelog.json` bleibt unverändert. PayPal-Zugangsdaten kommen nicht vor.
- PHP 8.6 gibt es nur im Teststack. `PEST <Dateien>` steht für Pest im lokalen Dauercontainer aus `omxfc-test-php:local`. Unabhängige Testdateien und Prüfungen laufen gleichzeitig.

## Review Focus

1. Der Admin ändert ein Paket, während ein Kauf offen ist: Link, Liste, Mail und Kassenbuch zeigen weiter den alten Betrag. → Task 1
2. Der Kauf wird erstattet, nachdem die Baxx ausgegeben sind: verständliche Meldung, keine Buchung. → Task 2
3. Das Mitglied hat sein Konto gelöscht, der Kauf ist noch offen: Die Liste lädt, Stornieren geht, Bestätigen meldet den Grund. → Task 2
4. Gebühr als „1.000,00“, höher als der Betrag oder Zahlungsdatum in der Zukunft: Meldung am Feld, kein Serverfehler. → Task 4
5. Der Schalter geht aus, während das Mitglied die Seite offen hat: Der nächste Klick endet mit 404 und ändert nichts. → Task 3

## Dateien

| Datei | Aufgabe |
| --- | --- |
| `database/migrations/2026_12_30_100000_create_baxx_purchases_table.php` | neu |
| `app/Enums/BaxxPurchaseStatus.php` | neu, Status mit deutscher Bezeichnung |
| `app/Models/BaxxPurchase.php`, `database/factories/BaxxPurchaseFactory.php` | neu |
| `app/Policies/BaxxPurchasePolicy.php` | neu, Recht `manage` |
| `app/Services/Baxx/BaxxPurchaseService.php` | neu, alle Statuswechsel |
| `app/Support/PayPalMe.php` | neu, baut den Link; `FantreffenZahlungsbestaetigung` nutzt ihn mit |
| `app/Services/KassenbuchService.php` | neue Methode `book()`; `KassenbuchController::addKassenbuchEntry()` nutzt sie mit |
| `app/Services/RewardService.php` | Guthaben um gekaufte Baxx ergänzen |
| `app/Livewire/BaxxKaufen.php`, `resources/views/livewire/baxx-kaufen.blade.php` | neu, Seite für Mitglieder |
| `app/Livewire/BaxxKaeufeAdmin.php`, `resources/views/livewire/baxx-kaeufe-admin.blade.php` | neu, Seite zum Bestätigen |
| `app/Mail/BaxxKaufGemeldet.php`, `app/Mail/BaxxKaufGutgeschrieben.php`, `resources/views/emails/baxx/*.blade.php` | neu |
| `app/Livewire/BelohnungenIndex.php` und Ansicht | „gekauft“, Kontobewegungen, Link |
| `app/Livewire/BaxxPaketeAdmin.php` und Ansicht | Rückfrage, neue Hinweise |
| `app/Services/Dashboard/DashboardMetricsService.php` | Aufgabe „gemeldete Zahlungen“ |
| `app/Support/Navigation/NavigationContext.php`, `NavigationBuilder.php`, `config/navigation.php`, `config/tours.php` | Menüpunkte und Tourschritt |
| `routes/web.php`, `config/services.php`, `.env.example` | Routen, Mailadresse |
| `resources/views/pages/datenschutz.blade.php`, `README.md` | Texte |
| `tests/Feature/BaxxKaufenTest.php`, `BaxxKaeufeAdminTest.php`, `tests/Integration/BaxxPurchaseServiceTest.php` | neu |

---

### Task 1: Kauf anlegen, melden, stornieren

**Files:**
- Create: Migration, Enum, Model, Factory, `BaxxPurchaseService`, `PayPalMe`
- Modify: `app/Livewire/FantreffenZahlungsbestaetigung.php`
- Test: `tests/Integration/BaxxPurchaseServiceTest.php`, `tests/Feature/BaxxMariaDbConcurrencyTest.php`

**Interfaces – Produces:**
- `enum BaxxPurchaseStatus: string` mit `Open`, `Reported`, `Confirmed`, `Cancelled`, `Refunded` (Werte klein geschrieben) und `label(): string` → `Zahlung offen`, `Zahlung gemeldet`, `Gutgeschrieben`, `Storniert`, `Erstattet`
- `BaxxPurchase` mit `number: string` (`BX-` und die ID auf vier Stellen aufgefüllt), `label: string` (`5 Baxx für 20,00 €`), `user(): BelongsTo`, `confirmer(): BelongsTo`, `closer(): BelongsTo`, `scopePending(Builder $query): Builder` (`Open` und `Reported`)
- `BaxxPurchaseFactory` mit den Zuständen `reported()`, `confirmed()`, `cancelled()`, `refunded()`
- `BaxxPurchaseService::start(User $user, int $packageId): BaxxPurchase`, `report(User $user): BaxxPurchase`, `cancelOwn(User $user): BaxxPurchase`
- `PayPalMe::url(int $amountCents): string` → `https://paypal.me/OfficialMaddraxFanclub/20.00EUR?locale.x=de_DE`

**Tabelle `baxx_purchases`:** `id`, `user_id` nullable (`nullOnDelete`), `baxx` und `price_cents` unsignedInteger, `fee_cents` unsignedInteger default 0, `status` string(20) default `open`, `reported_at` nullable, `paid_on` date nullable, `confirmed_at` nullable, `confirmed_by` nullable (`nullOnDelete`), `closed_at` nullable, `closed_by` nullable (`nullOnDelete`), timestamps, Index (`user_id`, `status`), Index (`status`, `created_at`). Kein Verweis auf das Paket: Menge und Betrag im Kauf genügen.

- [ ] **Step 1: Branch anlegen** – `git switch -c feature/baxx-kaufen origin/main`. Diese Plandatei wandert mit.
- [ ] **Step 2: Tests schreiben.** Mitglieder über `createUserWithRole(Role::Mitglied)`.

```php
test('a purchase keeps its own baxx and price when the package changes', function (): void {
    $purchase = $this->service->start($this->member, $this->package->id); // 5 Baxx, 2000 Cent
    $this->package->update(['baxx' => 7, 'price_cents' => 9900]);
    expect($purchase->fresh()->only(['baxx', 'price_cents']))->toBe(['baxx' => 5, 'price_cents' => 2000])
        ->and($purchase->fresh()->status)->toBe(BaxxPurchaseStatus::Open)
        ->and($purchase->label)->toBe('5 Baxx für 20,00 €')
        ->and($purchase->number)->toBe('BX-'.str_pad((string) $purchase->id, 4, '0', STR_PAD_LEFT));
});

test('a member has at most one pending purchase', function (): void {
    $first = $this->service->start($this->member, $this->package->id);
    expect(fn () => $this->service->start($this->member, $this->package->id))
        ->toThrow(ValidationException::class, 'Du hast schon einen offenen Kauf.');
    $this->service->report($this->member);
    expect(fn () => $this->service->start($this->member, $this->package->id))->toThrow(ValidationException::class);
    expect(BaxxPurchase::count())->toBe(1)->and($first->fresh()->reported_at)->not->toBeNull();
});

test('inactive or unknown packages cannot be bought', function (): void {
    $this->package->update(['is_active' => false]);
    foreach ([$this->package->id, 999_999] as $id) {
        expect(fn () => $this->service->start($this->member, $id))
            ->toThrow(ValidationException::class, 'Dieses Paket gibt es nicht mehr. Bitte wähle ein anderes.');
    }
});

test('a member cancels an open purchase but not a reported one', function (): void {
    $this->service->start($this->member, $this->package->id);
    expect($this->service->cancelOwn($this->member)->status)->toBe(BaxxPurchaseStatus::Cancelled);
    $this->service->start($this->member, $this->package->id);
    $this->service->report($this->member);
    expect(fn () => $this->service->cancelOwn($this->member))
        ->toThrow(ValidationException::class, 'Du hast die Zahlung schon gemeldet. Bitte wende dich an den Kassenwart.');
});

test('a payment is reported once', function (): void {
    $this->service->start($this->member, $this->package->id);
    $this->service->report($this->member);
    expect(fn () => $this->service->report($this->member))
        ->toThrow(ValidationException::class, 'Zu dieser Zahlung gibt es keinen offenen Kauf.');
});

test('the payment link carries the exact amount', function (int $cents, string $amount): void {
    config(['services.paypal.me_username' => 'TestKonto']);
    expect(PayPalMe::url($cents))->toBe("https://paypal.me/TestKonto/{$amount}EUR?locale.x=de_DE");
})->with([[500, '5.00'], [2000, '20.00'], [1999, '19.99'], [100_000, '1000.00']]);
```

In `BaxxMariaDbConcurrencyTest` mit neuem Befehl `baxx-start` in `tests/Support/MariaDbBaxxWorker.php`: `parallel purchases leave one pending purchase` → Ergebnis `['ok', 'rejected']`, eine Zeile.

- [ ] **Step 3: Fehlschlag prüfen.** `PEST tests/Integration/BaxxPurchaseServiceTest.php` → FAIL, Klassen fehlen.
- [ ] **Step 4: Umsetzen.** Jede Methode sperrt in einer Transaktion zuerst die Zeile des Mitglieds, dann den Kauf. Meldungen als `ValidationException` unter dem Schlüssel `purchase`. `FantreffenZahlungsbestaetigung` ruft `PayPalMe::url(Euro::toCents(...))` auf.
- [ ] **Step 5: Tests laufen lassen.** `PEST` mit der neuen Datei und den vorhandenen Fantreffen-Tests → PASS.
- [ ] **Step 6: Commit** – `Baxx-Käufe mit eigenem Betrag anlegen, melden und stornieren` (mit dieser Plandatei)

---

### Task 2: Gutschreiben, erstatten, Kassenbuch

**Files:**
- Modify: `app/Services/Baxx/BaxxPurchaseService.php`, `app/Services/KassenbuchService.php`, `app/Http/Controllers/KassenbuchController.php`, `app/Services/RewardService.php`
- Test: `tests/Integration/BaxxPurchaseServiceTest.php`, `tests/Integration/RewardServiceTest.php`, `tests/Feature/BaxxMariaDbConcurrencyTest.php`

**Interfaces:**
- Consumes: Task 1
- Produces:
  - `BaxxPurchaseService::confirm(BaxxPurchase $purchase, User $actor, CarbonInterface $paidOn, int $feeCents = 0): BaxxPurchase`, `cancel(BaxxPurchase $purchase, User $actor): BaxxPurchase`, `refund(BaxxPurchase $purchase, User $actor): BaxxPurchase`
  - `KassenbuchService::book(Team $team, User $actor, KassenbuchEntryType $type, int $amountCents, string $description, CarbonInterface $date): KassenbuchEntry`. Der Betrag kommt positiv herein, Ausgaben werden negativ gespeichert, der Kassenstand ändert sich in derselben Transaktion.
  - `RewardService::getWalletState()` liefert zusätzlich `purchasedBaxx: int` (Summe der Käufe mit Status `Confirmed`). `earnedBaxx` bleibt die Summe der verdienten. `availableBaxx = max(0, earnedBaxx + purchasedBaxx - spentBaxx)`.

**Buchungen:**

| Anlass | Typ | Betrag | Beschreibung | Datum |
| --- | --- | --- | --- | --- |
| Bestätigung | Einnahme | voller Betrag | `Baxx-Kauf BX-0012 (5 Baxx)` | Tag des Zahlungseingangs |
| Bestätigung mit Gebühr | Ausgabe | Gebühr | `PayPal-Gebühr zu Baxx-Kauf BX-0012` | Tag des Zahlungseingangs |
| Erstattung | Ausgabe | voller Betrag | `Erstattung Baxx-Kauf BX-0012 (5 Baxx)` | heute |

- [ ] **Step 1: Tests schreiben.**

```php
test('confirming credits once and books income and fee', function (): void {
    $purchase = BaxxPurchase::factory()->reported()->for($this->member)->create(['baxx' => 5, 'price_cents' => 2000]);
    $this->service->confirm($purchase, $this->treasurer, today(), 85);
    expect(fn () => $this->service->confirm($purchase, $this->treasurer, today(), 85))
        ->toThrow(ValidationException::class, 'Dieser Kauf ist schon abgeschlossen.');

    expect($this->rewards->getAvailableBaxx($this->member))->toBe(5)
        ->and(KassenbuchEntry::orderBy('id')->pluck('betrag')->all())->toBe(['20.00', '-0.85'])
        ->and(KassenbuchEntry::first()->beschreibung)->toBe("Baxx-Kauf {$purchase->number} (5 Baxx)")
        ->and(Kassenstand::first()->betrag)->toBe('19.15')
        ->and($purchase->fresh()->confirmed_by)->toBe($this->treasurer->id);
});

test('purchased baxx leave ranking, milestones and earned total untouched', function (): void {
    $purchase = BaxxPurchase::factory()->reported()->for($this->member)->create(['baxx' => 100]);
    $this->service->confirm($purchase, $this->treasurer, today());
    $wallet = $this->rewards->getWalletState($this->member);
    expect($wallet['earnedBaxx'])->toBe(0)->and($wallet['purchasedBaxx'])->toBe(100)->and($wallet['availableBaxx'])->toBe(100)
        ->and(UserPoint::count())->toBe(0)
        ->and(Activity::where('action', 'like', 'baxx_milestone_reached_%')->count())->toBe(0)
        ->and(app(TeamPointService::class)->getUserRank($this->member, Team::membersTeam()))->toBeNull();
});

test('purchased baxx can unlock a reward', function (): void {
    BaxxPurchase::factory()->confirmed()->for($this->member)->create(['baxx' => 5]);
    $this->rewards->purchaseReward($this->member, Reward::factory()->create(['cost_baxx' => 4]));
    expect($this->rewards->getAvailableBaxx($this->member))->toBe(1);
});

test('a refund takes the baxx back once and books the money out', function (): void {
    $purchase = BaxxPurchase::factory()->reported()->for($this->member)->create(['baxx' => 5, 'price_cents' => 2000]);
    $this->service->confirm($purchase, $this->treasurer, today());
    $this->service->refund($purchase, $this->treasurer);
    expect(fn () => $this->service->refund($purchase, $this->treasurer))->toThrow(ValidationException::class);
    expect($this->rewards->getAvailableBaxx($this->member))->toBe(0)
        ->and(Kassenstand::first()->betrag)->toBe('0.00')->and(KassenbuchEntry::count())->toBe(2);
});

test('spent baxx block a refund without any booking', function (): void {
    $purchase = BaxxPurchase::factory()->confirmed()->for($this->member)->create(['baxx' => 5]);
    $this->rewards->purchaseReward($this->member, Reward::factory()->create(['cost_baxx' => 3]));
    expect(fn () => $this->service->refund($purchase, $this->treasurer))->toThrow(ValidationException::class,
        'Von den 5 Baxx sind nur noch 2 verfügbar. Ein Admin muss zuerst eine Freischaltung zurücknehmen.');
    expect($purchase->fresh()->status)->toBe(BaxxPurchaseStatus::Confirmed)->and(KassenbuchEntry::count())->toBe(0);
});

test('a purchase of a deleted account can be cancelled but not confirmed', function (): void {
    $purchase = BaxxPurchase::factory()->reported()->create(['user_id' => null]);
    expect(fn () => $this->service->confirm($purchase, $this->treasurer, today()))
        ->toThrow(ValidationException::class, 'Das Mitgliedskonto gibt es nicht mehr. Bitte storniere den Kauf.');
    expect($this->service->cancel($purchase, $this->treasurer)->status)->toBe(BaxxPurchaseStatus::Cancelled);
});
```

Dazu: Ein stornierter Kauf lässt sich weder bestätigen noch erstatten, ein bestätigter nicht stornieren (gleiche Meldung „Dieser Kauf ist schon abgeschlossen.“). In `BaxxMariaDbConcurrencyTest` mit den Befehlen `baxx-confirm` und `baxx-refund`: `parallel confirmation credits and books once` und `a refund racing a reward purchase never overdraws the wallet`.

- [ ] **Step 2: Fehlschlag prüfen.** `PEST tests/Integration/BaxxPurchaseServiceTest.php` → FAIL, Methoden fehlen.
- [ ] **Step 3: Umsetzen.** `addKassenbuchEntry()` ruft `book()` mit `(int) round(abs((float) $data['betrag']) * 100)` auf, das Verhalten bleibt gleich. Beim Erstatten eines Kaufs ohne Mitglied entfällt die Prüfung des Guthabens. Ist das Guthaben wegen alter Käufe ungeklärt (`availableBaxx` ist `null`), erscheint der Warntext aus `getWalletState()`.
- [ ] **Step 4: Tests laufen lassen.** Neue Datei, `RewardServiceTest`, alle `Kassenbuch*Test`, `BaxxMariaDbConcurrencyTest` gegen MariaDB → PASS.
- [ ] **Step 5: Commit** – `Bezahlte Baxx gutschreiben und im Kassenbuch buchen`

---

### Task 3: Seite für Mitglieder

**Files:**
- Create: `app/Livewire/BaxxKaufen.php`, Ansicht, `app/Mail/BaxxKaufGemeldet.php`, `resources/views/emails/baxx/gemeldet.blade.php`
- Modify: `routes/web.php`, `config/services.php`, `.env.example`, `app/Livewire/BelohnungenIndex.php` und Ansicht
- Test: `tests/Feature/BaxxKaufenTest.php`, `tests/Feature/BelohnungenIndexTest.php`

**Interfaces:**
- Consumes: Task 1 und 2
- Produces: Route `baxx-kaufen` (`/baxx-kaufen`, dieselbe Gruppe wie `rewards.index`), `BaxxKaufGemeldet(BaxxPurchase $purchase)` als `ShouldQueue`, Config `services.paypal.baxx_email` aus `PAYPAL_BAXX_EMAIL`, Vorgabe `kassenwart@maddrax-fanclub.de`
- Livewire-Methoden `buy(int $packageId)`, `report()`, `cancel()`. `report()` und `cancel()` nehmen keine ID an, sie wirken immer auf den eigenen offenen Kauf.

- [ ] **Step 1: Tests schreiben.**

```php
test('the page is missing while the switch is off', function (Role $role): void {
    $this->actingAs($this->createUserWithRole($role))->get('/baxx-kaufen')->assertNotFound();
})->with([[Role::Mitglied], [Role::Admin]]);

test('members see only active packages', function (): void {
    BaxxShopSetting::setPageActive(true);
    BaxxPackage::factory()->inactive()->create(['baxx' => 10, 'price_cents' => 3500]);
    $this->actingAs($this->member)->get('/baxx-kaufen')->assertOk()
        ->assertSee('5 Baxx')->assertSee('20,00 €')->assertDontSee('35,00 €')
        ->assertSee('Für den Kauf gibt es keine Zuwendungsbestätigung.');
});

test('buying leads to the payment steps and reporting mails the treasurer once', function (): void {
    Mail::fake();
    BaxxShopSetting::setPageActive(true);
    $page = Livewire::actingAs($this->member)->test(BaxxKaufen::class)->call('buy', $this->package->id);
    $purchase = BaxxPurchase::sole();
    $page->assertSee($purchase->number)->assertSeeHtml(PayPalMe::url(2000))->assertSee('Ich habe bezahlt');
    Mail::assertNothingQueued();
    $page->call('report')->assertSee('Danke!')->assertDontSee('Ich habe bezahlt')->call('report');
    Mail::assertQueued(BaxxKaufGemeldet::class, 1);
    Mail::assertQueued(BaxxKaufGemeldet::class, fn ($mail) => $mail->hasTo('kassenwart@maddrax-fanclub.de'));
});

test('an open page stops working once the switch is off', function (): void {
    BaxxShopSetting::setPageActive(true);
    $page = Livewire::actingAs($this->member)->test(BaxxKaufen::class);
    BaxxShopSetting::setPageActive(false);
    $page->call('buy', $this->package->id)->assertNotFound();
    expect(BaxxPurchase::count())->toBe(0);
});
```

Weitere Fälle: Gäste landen auf der Anmeldung, Anwärter werden wie überall abgewiesen. Ohne aktives Paket steht dort „Zurzeit gibt es keine Pakete.“ Fremde Käufe tauchen nicht auf. In `BelohnungenIndexTest`: „3 Baxx verdient · 5 Baxx gekauft · 0 Baxx ausgegeben“, der gekaufte Teil erscheint nur bei mehr als 0. Kontobewegungen zeigen „Baxx-Kauf BX-…“ mit +5 und nach der Erstattung „Erstattung · Baxx-Kauf BX-…“ mit −5. Der Link „Baxx kaufen“ erscheint nur bei eingeschaltetem Schalter.

- [ ] **Step 2: Fehlschlag prüfen.** `PEST tests/Feature/BaxxKaufenTest.php` → FAIL, Route fehlt.
- [ ] **Step 3: Umsetzen.** `boot()` prüft den Schalter bei jeder Anfrage mit `abort_unless(..., 404)`. Der PayPal-Link öffnet mit `target="_blank" rel="noopener noreferrer"`. Aufbau mit `x-member-page`, `x-ui.page-header`, `x-ui.panel`. Fehler aus dem Service erscheinen als Toast. Betreff der Mail: `Baxx-Kauf BX-0012: Zahlung prüfen`, Inhalt: Name, Paket, Kaufnummer, Link zu „Baxx-Käufe“.
- [ ] **Step 4: Tests laufen lassen** → PASS.
- [ ] **Step 5: Commit** – `Seite /baxx-kaufen für Mitglieder anlegen`

---

### Task 4: Zahlungen bestätigen

**Files:**
- Create: `app/Livewire/BaxxKaeufeAdmin.php`, Ansicht, `app/Policies/BaxxPurchasePolicy.php`, `app/Mail/BaxxKaufGutgeschrieben.php`, `resources/views/emails/baxx/gutgeschrieben.blade.php`
- Modify: `routes/web.php`, `app/Services/Dashboard/DashboardMetricsService.php`
- Test: `tests/Feature/BaxxKaeufeAdminTest.php`, vorhandener Dashboard-Test

**Interfaces:**
- Consumes: Task 1 und 2
- Produces: Route `admin.baxx-kaeufe.index` (`/admin/baxx-kaeufe`, Middleware `vorstand-or-kassenwart`), `BaxxPurchasePolicy::manage(User $user): bool` für `Admin`, `Vorstand`, `Kassenwart`, `BaxxKaufGutgeschrieben(BaxxPurchase $purchase)` als `ShouldQueue`
- Livewire: `$filter` (`offen` oder `alle`, in der URL), `openConfirm(int $id)`, `confirm()`, `cancel(int $id)`, `openRefund(int $id)`, `refund()`, Formularfelder `$paidOn` und `$gebuehr` als String

- [ ] **Step 1: Tests schreiben.**

```php
test('only treasurer, board and admins open the list', function (Role $role, int $status): void {
    $this->actingAs($this->createUserWithRole($role))->get('/admin/baxx-kaeufe')->assertStatus($status);
})->with([[Role::Kassenwart, 200], [Role::Vorstand, 200], [Role::Admin, 200], [Role::Mitglied, 403]]);

test('confirming mails the member and works while the shop is off', function (): void {
    Mail::fake();
    $purchase = BaxxPurchase::factory()->reported()->for($this->member)->create(['price_cents' => 2000]);
    Livewire::actingAs($this->treasurer)->test(BaxxKaeufeAdmin::class)
        ->call('openConfirm', $purchase->id)->assertSet('paidOn', today()->toDateString())
        ->set('gebuehr', '0,85')->call('confirm')->assertHasNoErrors();
    expect($purchase->fresh()->fee_cents)->toBe(85);
    Mail::assertQueued(BaxxKaufGutgeschrieben::class, fn ($mail) => $mail->hasTo($this->member->email));
});

test('invalid payment data stays at the field', function (string $field, string $value, string $message): void {
    $purchase = BaxxPurchase::factory()->reported()->for($this->member)->create(['price_cents' => 2000]);
    Livewire::actingAs($this->treasurer)->test(BaxxKaeufeAdmin::class)->call('openConfirm', $purchase->id)
        ->set($field, $value)->call('confirm')->assertHasErrors($field)->assertSee($message);
    expect($purchase->fresh()->status)->toBe(BaxxPurchaseStatus::Reported);
})->with([
    ['gebuehr', '1.000,00', 'Bitte gib nur eine Zahl ein, zum Beispiel 0,85.'],
    ['gebuehr', '20,00', 'Die Gebühr muss kleiner sein als der Betrag.'],
    ['gebuehr', '-1', 'Bitte gib nur eine Zahl ein, zum Beispiel 0,85.'],
    ['paidOn', '2099-01-01', 'Das Datum darf nicht in der Zukunft liegen.'],
    ['paidOn', '', 'Bitte gib an, wann die Zahlung eingegangen ist.'],
]);
```

Weitere Fälle: Verliert jemand die Rolle bei offener Seite, endet jede Aktion mit 403. Käufe gelöschter Konten stehen als „Gelöschtes Konto“ in der Liste. „Offen“ zeigt gemeldete vor nicht gemeldeten Käufen, die ältesten zuerst. Die Liste lädt Mitglied und bestätigende Person ohne N+1. Dashboard: Bei gemeldeten Zahlungen sehen die drei Rollen „2 Baxx-Käufe prüfen“ mit Link, bei 0 erscheint nichts, Mitglieder sehen die Aufgabe nie.

- [ ] **Step 2: Fehlschlag prüfen.** `PEST tests/Feature/BaxxKaeufeAdminTest.php` → FAIL.
- [ ] **Step 3: Umsetzen.** `boot()` prüft `can('manage', BaxxPurchase::class)`. Zwanzig Käufe je Seite. „Stornieren“ mit `wire:confirm="Kauf wirklich stornieren? Prüfe vorher, ob dazu Geld eingegangen ist."`. Text im Erstattungsdialog: „Sende zuerst die 20,00 € in PayPal zurück. Danach ziehen wir die 5 Baxx ab und buchen die Erstattung ins Kassenbuch.“ Betreff der Mail: `Deine 5 Baxx sind da`.
- [ ] **Step 4: Tests laufen lassen** → PASS.
- [ ] **Step 5: Commit** – `Zahlungen für Baxx-Käufe bestätigen, stornieren und erstatten`

---

### Task 5: Schalter mit Rückfrage, Menü und Tour

**Files:**
- Modify: `app/Livewire/BaxxPaketeAdmin.php` und Ansicht, `NavigationContext.php`, `NavigationBuilder.php`, `config/navigation.php`, `config/tours.php`
- Test: `BaxxPaketeAdminTest`, `NavigationMenuTest`, `NavigationSearchTest`, `NavigationTourMarkupTest`, `TourControllerTest`

**Interfaces:**
- Consumes: Routen aus Task 3 und 4
- Produces: `NavigationContext::baxxShopIsActive(): bool` (einmal je Anfrage gelesen, wie `hasCurrentEvent()`), Sichtbarkeitsmerkmal `baxxShopActive`, `BaxxPaketeAdmin::$showActivateModal` und `activatePage()`

**Texte im Admin-Tab:**

| Stelle | Text |
| --- | --- |
| Hinweis, aus | `Die Seite ist aus. Mitglieder sehen weder den Menüpunkt noch die Seite.` |
| Hinweis, an | `Die Seite ist für alle Mitglieder sichtbar.` |
| Offene Käufe | `2 Käufe sind noch offen.` mit Link `Zu den Baxx-Käufen` |
| Dialog | Titel `Seite einschalten?`, Text `Mitglieder können dann sofort diese Pakete kaufen:` mit den aktiven Paketen, Knöpfe `Abbrechen` und `Einschalten` |

**Menü:** „Baxx kaufen“ nach „Belohnungen einlösen“ (`tour_key` `baxx-buy`, Icon `o-shopping-cart`, `visibility_flag` `baxxShopActive`, Suchbegriffe `Baxx-Pakete`, `PayPal`). „Baxx-Käufe“ nach „Auktionen verwalten“ für Admin, Vorstand und Kassenwart (`tour_key` `board-baxx-purchases`, Icon `o-credit-card`).

**Tour:** Schritt `baxx-buy` nach `baxx-rewards`, Titel „Baxx kaufen“, Text „Fehlen dir Baxx für eine Belohnung, kaufst du hier ein Paket dazu.“ Version des Hauptmenüs von 8 auf 9. Ist der Menüpunkt ausgeblendet, überspringt der Tour-Ablauf den Schritt selbst, wie heute bei „Aktuelle Veranstaltung“.

- [ ] **Step 1: Tests schreiben.**

```php
test('switching on needs a confirmation, switching off does not', function (): void {
    $tab = Livewire::actingAs($this->admin)->test(BaxxPaketeAdmin::class)
        ->set('pageActive', true)->assertSet('showActivateModal', true)->assertSet('pageActive', false);
    expect(BaxxShopSetting::pageIsActive())->toBeFalse();
    $tab->call('activatePage')->assertSet('pageActive', true)->assertSet('showActivateModal', false);
    expect(BaxxShopSetting::pageIsActive())->toBeTrue();
    $tab->set('pageActive', false)->assertSet('showActivateModal', false);
    expect(BaxxShopSetting::pageIsActive())->toBeFalse();
});

test('the menu entry follows the switch', function (bool $active): void {
    BaxxShopSetting::setPageActive($active);
    $html = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()->getContent();
    expect(str_contains($html, 'data-tour-key="baxx-buy"'))->toBe($active)
        ->and(str_contains($html, '/baxx-kaufen'))->toBe($active);
})->with([[true], [false]]);
```

Dazu: Die Menüsuche findet „Baxx kaufen“ nur bei eingeschaltetem Schalter. Der Tourschritt steht direkt nach `baxx-rewards`, seine Anker stimmen mit dem Menü überein (nach dem Muster von `bildersuche tour step matches …`). Vorhandene Erwartungen anpassen: Tour-Version 9, 39 und 38 Schritte, der entfallene Hinweistext im Admin-Tab. Der Test für die Zahl der Navigationsabfragen erlaubt höchstens 7. Reicht das nicht, steigt die Grenze auf 8, denn das Lesen des Schalters ist eine gewollte neue Abfrage.

- [ ] **Step 2: Fehlschlag prüfen** → FAIL, Eigenschaft und Menüpunkt fehlen.
- [ ] **Step 3: Umsetzen.**
- [ ] **Step 4: Tests laufen lassen.** Alle fünf Testdateien gleichzeitig, dazu Vitest für die Touren → PASS.
- [ ] **Step 5: Commit** – `Baxx kaufen in Menü und Tour aufnehmen, Einschalten bestätigen lassen`

---

### Task 6: Texte, Gesamtprüfung, Pull Request

**Files:**
- Modify: `README.md`, `resources/views/pages/datenschutz.blade.php`
- Test: `tests/Feature/LegalPagesContentTest.php`

**Absatz auf der Datenschutzseite**, am Ende von „Veranstaltungen, Bestellungen und PayPal“:

> Wenn du Baxx kaufst, speichern wir Baxx-Menge, Betrag, Kaufnummer, Status und Zeitpunkte sowie, wer die Zahlung bestätigt hat. Kassenwart, Vorstand und Administration nutzen diese Angaben, um den Zahlungseingang zu prüfen, die Baxx gutzuschreiben und den Kauf zu verbuchen (Art. 6 Abs. 1 lit. b und c DSGVO). Im Kassenbuch steht die Kaufnummer und nicht dein Name. Wird dein Konto gelöscht, bleibt der Kauf ohne Verbindung zu deinem Konto erhalten.

**README**, Abschnitt „Baxx-Pakete verwalten“: Ablauf des Kaufs, Rollen, Kassenbuch-Buchungen, Erstattung, Schalter mit Rückfrage, `PAYPAL_ME_USERNAME` und `PAYPAL_BAXX_EMAIL`. Der Satz „Die Seite selbst folgt mit einem späteren Update“ entfällt.

- [ ] **Step 1: Test ergänzen** – `assertSeeText('Wenn du Baxx kaufst')` auf der Datenschutzseite, danach Texte einfügen.
- [ ] **Step 2: Prüfungen gleichzeitig laufen lassen:** volle Pest-Suite (`--parallel --processes=6`), MariaDB-Suite, `pint --test`, PHPStan, `rector process --dry-run`, Vitest. Alles grün.
- [ ] **Step 3: Im Browser prüfen**, am Desktop und bei 375 × 812, hell und dunkel:
  - Schalter aus: 404, kein Menüpunkt, kein Link beim Guthaben.
  - Einschalten mit Rückfrage, Abbrechen lässt den Schalter aus.
  - Kaufen, PayPal-Link mit richtigem Betrag (nur ansehen, nicht bezahlen), melden, bestätigen, Guthaben und Kassenbuch ansehen, erstatten.
  - Liste und Dialoge auf dem Handy ohne seitliches Scrollen der Seite, Bedienung mit der Tastatur.
- [ ] **Step 4: Eigenständiger Review des ganzen Branches**, Befunde beheben.
- [ ] **Step 5: Commit** – `Baxx-Kauf in README und Datenschutz beschreiben`, dann Pull Request öffnen. Gemergt wird erst nach deiner Zustimmung.
