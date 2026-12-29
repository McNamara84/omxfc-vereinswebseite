<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Enums\BaxxPurchaseStatus;
use App\Enums\KassenbuchEntryType;
use App\Enums\Role;
use App\Models\Activity;
use App\Models\BaxxPackage;
use App\Models\BaxxPurchase;
use App\Models\KassenbuchEntry;
use App\Models\Kassenstand;
use App\Models\Reward;
use App\Models\RewardPurchase;
use App\Models\Team;
use App\Models\UserPoint;
use App\Services\Baxx\BaxxPurchaseService;
use App\Services\RewardService;
use App\Services\TeamPointService;
use App\Support\PayPalMe;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(BaxxPurchaseServiceTestFixtures::class);

beforeEach(function (): void {
    $this->service = app(BaxxPurchaseService::class);
    $this->rewards = app(RewardService::class);
    $this->member = $this->createUserWithRole(Role::Mitglied);
    $this->treasurer = $this->createUserWithRole(Role::Kassenwart);
    // Die Migration legt dieses Paket mit 5 Baxx für 20,00 € an.
    $this->package = BaxxPackage::where('baxx', 5)->sole();
});

test('a purchase keeps its own baxx and price when the package changes', function (): void {
    $purchase = $this->service->start($this->member, $this->package->id);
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
    expect(fn () => $this->service->start($this->member, $this->package->id))->toThrow(ValidationException::class)
        ->and(BaxxPurchase::count())->toBe(1)
        ->and($first->fresh()->status)->toBe(BaxxPurchaseStatus::Reported)
        ->and($first->fresh()->reported_at)->not->toBeNull();
});

test('inactive or unknown packages cannot be bought', function (): void {
    $this->package->update(['is_active' => false]);

    foreach ([$this->package->id, 999_999] as $id) {
        expect(fn () => $this->service->start($this->member, $id))
            ->toThrow(ValidationException::class, 'Dieses Paket gibt es nicht mehr. Bitte wähle ein anderes.');
    }

    expect(BaxxPurchase::count())->toBe(0);
});

test('a member cancels an open purchase but not a reported one', function (): void {
    $this->service->start($this->member, $this->package->id);
    $cancelled = $this->service->cancelOwn($this->member);
    expect($cancelled->status)->toBe(BaxxPurchaseStatus::Cancelled)
        ->and($cancelled->closed_by)->toBe($this->member->id)
        ->and($cancelled->closed_at)->not->toBeNull();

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

test('purchases of other members stay untouched', function (): void {
    $other = BaxxPurchase::factory()->create();

    expect(fn () => $this->service->report($this->member))->toThrow(ValidationException::class)
        ->and(fn () => $this->service->cancelOwn($this->member))->toThrow(ValidationException::class)
        ->and($other->fresh()->status)->toBe(BaxxPurchaseStatus::Open);
});

test('the payment link carries the exact amount', function (int $cents, string $amount): void {
    config(['services.paypal.me_username' => 'TestKonto']);

    expect(PayPalMe::url($cents))->toBe("https://paypal.me/TestKonto/{$amount}EUR?locale.x=de_DE");
})->with([[500, '5.00'], [2000, '20.00'], [1999, '19.99'], [100_000, '1000.00']]);

test('each status has a german label', function (BaxxPurchaseStatus $status, string $label): void {
    expect($status->label())->toBe($label);
})->with([
    [BaxxPurchaseStatus::Open, 'Zahlung offen'],
    [BaxxPurchaseStatus::Reported, 'Zahlung gemeldet'],
    [BaxxPurchaseStatus::Confirmed, 'Gutgeschrieben'],
    [BaxxPurchaseStatus::Cancelled, 'Storniert'],
    [BaxxPurchaseStatus::Refunded, 'Erstattet'],
]);

test('confirming credits once and books income and fee', function (): void {
    $purchase = BaxxPurchase::factory()->reported()->for($this->member)->create();
    $this->service->confirm($purchase, $this->treasurer, today()->subDays(2), 85);
    expect(fn () => $this->service->confirm($purchase, $this->treasurer, today(), 85))
        ->toThrow(ValidationException::class, 'Dieser Kauf ist schon abgeschlossen.');

    $purchase->refresh();
    [$income, $fee] = KassenbuchEntry::orderBy('id')->get()->all();
    expect($this->rewards->getAvailableBaxx($this->member))->toBe(5)
        ->and(KassenbuchEntry::count())->toBe(2)
        ->and($income->only(['betrag', 'beschreibung', 'created_by']))->toBe([
            'betrag' => '20.00',
            'beschreibung' => "Baxx-Kauf {$purchase->number} (5 Baxx)",
            'created_by' => $this->treasurer->id,
        ])
        ->and($income->typ)->toBe(KassenbuchEntryType::Einnahme)
        ->and($income->buchungsdatum->isSameDay(today()->subDays(2)))->toBeTrue()
        ->and($fee->only(['betrag', 'beschreibung']))->toBe([
            'betrag' => '-0.85',
            'beschreibung' => "PayPal-Gebühr zu Baxx-Kauf {$purchase->number}",
        ])
        ->and($fee->typ)->toBe(KassenbuchEntryType::Ausgabe)
        ->and($fee->buchungsdatum->isSameDay(today()->subDays(2)))->toBeTrue()
        ->and(Kassenstand::sole()->betrag)->toBe('19.15')
        ->and($purchase->only(['confirmed_by', 'fee_cents']))->toBe(['confirmed_by' => $this->treasurer->id, 'fee_cents' => 85])
        ->and($purchase->paid_on->isSameDay(today()->subDays(2)))->toBeTrue()
        ->and($purchase->confirmed_at)->not->toBeNull();
});

test('confirming without a fee books only the income', function (): void {
    $purchase = BaxxPurchase::factory()->for($this->member)->create();
    $this->service->confirm($purchase, $this->treasurer, today());

    expect(KassenbuchEntry::sole()->betrag)->toBe('20.00')
        ->and(Kassenstand::sole()->betrag)->toBe('20.00');
});

test('purchased baxx leave ranking, milestones and earned total untouched', function (): void {
    $purchase = BaxxPurchase::factory()->reported()->for($this->member)->create(['baxx' => 100]);
    $this->service->confirm($purchase, $this->treasurer, today());

    $wallet = $this->rewards->getWalletState($this->member);
    expect($wallet['earnedBaxx'])->toBe(0)
        ->and($wallet['purchasedBaxx'])->toBe(100)
        ->and($wallet['availableBaxx'])->toBe(100)
        ->and(UserPoint::count())->toBe(0)
        ->and(Activity::where('action', 'like', 'baxx_milestone_reached_%')->count())->toBe(0)
        ->and(app(TeamPointService::class)->getUserRank($this->member, Team::membersTeam()))->toBeNull();
});

test('only confirmed purchases of the member count as purchased baxx', function (): void {
    foreach (['reported', 'cancelled', 'refunded'] as $state) {
        BaxxPurchase::factory()->{$state}()->for($this->member)->create();
    }
    BaxxPurchase::factory()->confirmed()->for($this->treasurer)->create();
    expect($this->rewards->getWalletState($this->member)['purchasedBaxx'])->toBe(0);

    BaxxPurchase::factory()->confirmed()->for($this->member)->count(2)->create();
    expect($this->rewards->getWalletState($this->member)['purchasedBaxx'])->toBe(10);
});

test('purchased baxx can unlock a reward', function (): void {
    BaxxPurchase::factory()->confirmed()->for($this->member)->create();
    $this->rewards->purchaseReward($this->member, Reward::factory()->create(['cost_baxx' => 4]));

    expect($this->rewards->getAvailableBaxx($this->member))->toBe(1);
});

test('a refund takes the baxx back once and books the money out', function (): void {
    $purchase = BaxxPurchase::factory()->reported()->for($this->member)->create();
    $this->service->confirm($purchase, $this->treasurer, today()->subMonth());
    $this->service->refund($purchase, $this->treasurer);
    expect(fn () => $this->service->refund($purchase, $this->treasurer))
        ->toThrow(ValidationException::class, 'Dieser Kauf ist schon abgeschlossen.');

    $entry = KassenbuchEntry::orderByDesc('id')->first();
    expect($this->rewards->getAvailableBaxx($this->member))->toBe(0)
        ->and(KassenbuchEntry::count())->toBe(2)
        ->and($entry->only(['betrag', 'beschreibung']))->toBe([
            'betrag' => '-20.00',
            'beschreibung' => "Erstattung Baxx-Kauf {$purchase->number} (5 Baxx)",
        ])
        ->and($entry->buchungsdatum->isToday())->toBeTrue()
        ->and(Kassenstand::sole()->betrag)->toBe('0.00')
        ->and($purchase->fresh()->status)->toBe(BaxxPurchaseStatus::Refunded)
        ->and($purchase->fresh()->closed_by)->toBe($this->treasurer->id);
});

test('spent baxx block a refund without any booking', function (): void {
    $purchase = BaxxPurchase::factory()->confirmed()->for($this->member)->create();
    $this->rewards->purchaseReward($this->member, Reward::factory()->create(['cost_baxx' => 3]));

    expect(fn () => $this->service->refund($purchase, $this->treasurer))->toThrow(
        ValidationException::class,
        'Von den 5 Baxx sind nur noch 2 verfügbar. Ein Admin muss zuerst eine Freischaltung zurücknehmen.',
    )
        ->and($purchase->fresh()->status)->toBe(BaxxPurchaseStatus::Confirmed)
        ->and(KassenbuchEntry::count())->toBe(0);
});

test('an unclear wallet blocks a refund with its own warning', function (): void {
    $purchase = BaxxPurchase::factory()->confirmed()->for($this->member)->create();
    RewardPurchase::factory()->create(['user_id' => $this->member->id, 'wallet_team_id' => null]);

    expect(fn () => $this->service->refund($purchase, $this->treasurer))
        ->toThrow(ValidationException::class, $this->rewards->getWalletState($this->member)['warning'])
        ->and($purchase->fresh()->status)->toBe(BaxxPurchaseStatus::Confirmed);
});

test('closed purchases cannot change again', function (string $state, string $action): void {
    $purchase = BaxxPurchase::factory()->{$state}()->for($this->member)->create();
    $before = $purchase->fresh()->status;
    $run = fn () => $action === 'confirm'
        ? $this->service->confirm($purchase, $this->treasurer, today())
        : $this->service->{$action}($purchase, $this->treasurer);

    expect($run)->toThrow(ValidationException::class, 'Dieser Kauf ist schon abgeschlossen.')
        ->and($purchase->fresh()->status)->toBe($before)
        ->and(KassenbuchEntry::count())->toBe(0);
})->with([
    ['cancelled', 'confirm'], ['cancelled', 'cancel'], ['cancelled', 'refund'],
    ['confirmed', 'confirm'], ['confirmed', 'cancel'],
    ['refunded', 'confirm'], ['refunded', 'cancel'], ['refunded', 'refund'],
]);

test('an unpaid purchase cannot be refunded', function (): void {
    $purchase = BaxxPurchase::factory()->reported()->for($this->member)->create();

    expect(fn () => $this->service->refund($purchase, $this->treasurer))
        ->toThrow(ValidationException::class, 'Dieser Kauf ist noch nicht gutgeschrieben.');
});

test('a purchase of a deleted account can be cancelled but not confirmed', function (): void {
    $purchase = BaxxPurchase::factory()->reported()->for($this->member)->create();
    $this->member->delete();

    expect($purchase->fresh()->user_id)->toBeNull()
        ->and(fn () => $this->service->confirm($purchase, $this->treasurer, today()))
        ->toThrow(ValidationException::class, 'Das Mitgliedskonto gibt es nicht mehr. Bitte storniere den Kauf.')
        ->and($this->service->cancel($purchase, $this->treasurer)->status)->toBe(BaxxPurchaseStatus::Cancelled);
});

test('a confirmed purchase of a deleted account can still be refunded', function (): void {
    $purchase = BaxxPurchase::factory()->confirmed()->create(['user_id' => null]);
    $this->service->refund($purchase, $this->treasurer);

    expect($purchase->fresh()->status)->toBe(BaxxPurchaseStatus::Refunded)
        ->and(KassenbuchEntry::sole()->betrag)->toBe('-20.00');
});
