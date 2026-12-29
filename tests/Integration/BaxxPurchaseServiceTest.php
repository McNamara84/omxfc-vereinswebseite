<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Enums\BaxxPurchaseStatus;
use App\Enums\Role;
use App\Models\BaxxPackage;
use App\Models\BaxxPurchase;
use App\Services\Baxx\BaxxPurchaseService;
use App\Support\PayPalMe;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(BaxxPurchaseServiceTestFixtures::class);

beforeEach(function (): void {
    $this->service = app(BaxxPurchaseService::class);
    $this->member = $this->createUserWithRole(Role::Mitglied);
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
