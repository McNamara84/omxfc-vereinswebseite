<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BaxxPurchaseStatus;
use App\Enums\Role;
use App\Livewire\BaxxKaeufeAdmin;
use App\Mail\BaxxKaufGemeldet;
use App\Mail\BaxxKaufGutgeschrieben;
use App\Models\BaxxPurchase;
use App\Models\KassenbuchEntry;
use App\Models\Reward;
use App\Models\Team;
use App\Services\RewardService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(BaxxKaeufeAdminTestFixtures::class);

// Der Schalter der Kaufseite bleibt in allen Fällen aus: Offene Käufe müssen trotzdem abschließbar sein.
beforeEach(function (): void {
    Mail::fake();
    $this->member = $this->createUserWithRole(Role::Mitglied);
    $this->treasurer = $this->createUserWithRole(Role::Kassenwart);
});

test('only treasurer, board and admins open the list', function (Role $role, int $status): void {
    $this->actingAs($this->createUserWithRole($role))->get('/admin/baxx-kaeufe')->assertStatus($status);
})->with([[Role::Kassenwart, 200], [Role::Vorstand, 200], [Role::Admin, 200], [Role::Mitglied, 403], [Role::Ehrenmitglied, 403]]);

test('mail and dashboard links work while a working group is the active team', function (): void {
    $group = Team::factory()->create(['personal_team' => false]);
    $group->users()->attach($this->treasurer, ['role' => Role::Mitglied->value]);
    $this->treasurer->forceFill(['current_team_id' => $group->id])->save();

    $this->actingAs($this->treasurer->fresh())->get(route('admin.baxx-kaeufe.index'))->assertOk()
        ->assertSee('data-tour-key="board-baxx-purchases"', false);
});

test('losing the role ends every action on an open page', function (string $method): void {
    $purchase = BaxxPurchase::factory()->reported()->for($this->member)->create();
    $page = Livewire::actingAs($this->treasurer)->test(BaxxKaeufeAdmin::class)->call('openConfirm', $purchase->id);
    Team::membersTeam()->users()->updateExistingPivot($this->treasurer->id, ['role' => Role::Mitglied->value]);
    $this->app->forgetScopedInstances();
    $this->actingAs($this->treasurer->fresh());

    $page->call($method, ...(in_array($method, ['confirm', 'refund'], true) ? [] : [$purchase->id]))->assertForbidden();
    expect($purchase->fresh()->status)->toBe(BaxxPurchaseStatus::Reported);
})->with(['openConfirm', 'confirm', 'cancel', 'openRefund', 'refund']);

test('confirming mails the member and works while the shop is off', function (): void {
    $purchase = BaxxPurchase::factory()->reported()->for($this->member)->create();
    Livewire::actingAs($this->treasurer)->test(BaxxKaeufeAdmin::class)
        ->assertSee($purchase->number)
        ->call('openConfirm', $purchase->id)
        ->assertSet('showConfirmModal', true)->assertSet('paidOn', today()->toDateString())->assertSet('gebuehr', '')
        ->set('gebuehr', ' 0,85 ')->call('confirm')->assertHasNoErrors()
        ->assertSet('showConfirmModal', false)
        ->assertSee('Es gibt keine offenen Käufe.');

    expect($purchase->fresh()->status)->toBe(BaxxPurchaseStatus::Confirmed)
        ->and($purchase->fresh()->fee_cents)->toBe(85)
        ->and(app(RewardService::class)->getAvailableBaxx($this->member))->toBe(5);
    Mail::assertQueued(BaxxKaufGutgeschrieben::class, 1);
    Mail::assertQueued(BaxxKaufGutgeschrieben::class, fn (BaxxKaufGutgeschrieben $mail): bool => $mail->hasTo($this->member->email));
});

test('the fee may stay empty and the payment day may lie in the past', function (): void {
    $purchase = BaxxPurchase::factory()->for($this->member)->create();
    $day = today()->subDays(3);
    Livewire::actingAs($this->treasurer)->test(BaxxKaeufeAdmin::class)
        ->call('openConfirm', $purchase->id)->set('paidOn', $day->toDateString())->call('confirm')->assertHasNoErrors();

    expect($purchase->fresh()->fee_cents)->toBe(0)
        ->and($purchase->fresh()->paid_on->isSameDay($day))->toBeTrue()
        ->and(KassenbuchEntry::sole()->buchungsdatum->isSameDay($day))->toBeTrue();
});

test('invalid payment data stays at the field', function (string $field, string $value, string $message): void {
    $purchase = BaxxPurchase::factory()->reported()->for($this->member)->create();
    $page = Livewire::actingAs($this->treasurer)->test(BaxxKaeufeAdmin::class)->call('openConfirm', $purchase->id)
        ->set($field, $value)->call('confirm')->assertHasErrors($field)->assertSet('showConfirmModal', true);

    // Die Attrappe von x-input zeigt keine Feldfehler, deshalb hier direkt.
    expect($page->errors()->first($field))->toBe($message)
        ->and($purchase->fresh()->status)->toBe(BaxxPurchaseStatus::Reported)
        ->and(KassenbuchEntry::count())->toBe(0);
    Mail::assertNothingQueued();
})->with([
    ['gebuehr', '1.000,00', 'Bitte gib nur eine Zahl ein, zum Beispiel 0,85.'],
    ['gebuehr', '-1', 'Bitte gib nur eine Zahl ein, zum Beispiel 0,85.'],
    ['gebuehr', '0,855', 'Bitte gib nur eine Zahl ein, zum Beispiel 0,85.'],
    ['gebuehr', '99999999999999999999', 'Bitte gib nur eine Zahl ein, zum Beispiel 0,85.'],
    ['gebuehr', '20,00', 'Die Gebühr muss kleiner sein als der Betrag.'],
    ['paidOn', '2099-01-01', 'Das Datum darf nicht in der Zukunft liegen.'],
    ['paidOn', 'gestern', 'Bitte gib ein gültiges Datum an.'],
    ['paidOn', '', 'Bitte gib an, wann die Zahlung eingegangen ist.'],
]);

test('a second confirmation explains itself and sends no mail', function (): void {
    $purchase = BaxxPurchase::factory()->reported()->for($this->member)->create();
    $page = Livewire::actingAs($this->treasurer)->test(BaxxKaeufeAdmin::class)->call('openConfirm', $purchase->id);
    $purchase->update(['status' => BaxxPurchaseStatus::Confirmed, 'confirmed_at' => now()]);

    $page->call('confirm')->assertSet('showConfirmModal', false)
        ->assertDispatched('toast', type: 'error', title: 'Dieser Kauf ist schon abgeschlossen.');
    Mail::assertNothingQueued();
});

test('purchases of deleted accounts stay in the list and can be cancelled', function (): void {
    $purchase = BaxxPurchase::factory()->reported()->create(['user_id' => null]);
    $page = Livewire::actingAs($this->treasurer)->test(BaxxKaeufeAdmin::class)->assertSee('Gelöschtes Konto')
        ->call('openConfirm', $purchase->id)->call('confirm')
        ->assertDispatched('toast', type: 'error', title: 'Das Mitgliedskonto gibt es nicht mehr. Bitte storniere den Kauf.');

    $page->call('cancel', $purchase->id);
    expect($purchase->fresh()->status)->toBe(BaxxPurchaseStatus::Cancelled)
        ->and($purchase->fresh()->closed_by)->toBe($this->treasurer->id);
});

test('a refund is explained, confirmed and booked', function (): void {
    $purchase = BaxxPurchase::factory()->confirmed()->for($this->member)->create();
    Livewire::actingAs($this->treasurer)->withQueryParams(['filter' => 'alle'])->test(BaxxKaeufeAdmin::class)
        ->call('openRefund', $purchase->id)->assertSet('showRefundModal', true)
        ->assertSee('Wir ziehen die 5 Baxx ab und buchen die Erstattung ins Kassenbuch. Sende das Geld erst danach in PayPal zurück.')
        ->call('refund')->assertSet('showRefundModal', false)->assertSee('Erstattet')
        ->assertDispatched('toast', type: 'success', title: 'Erstattung gebucht. Sende jetzt 20,00 € in PayPal zurück.');

    expect($purchase->fresh()->status)->toBe(BaxxPurchaseStatus::Refunded)
        ->and(KassenbuchEntry::sole()->betrag)->toBe('-20.00');
});

test('a refund of spent baxx names the reason', function (): void {
    $purchase = BaxxPurchase::factory()->confirmed()->for($this->member)->create();
    app(RewardService::class)->purchaseReward($this->member, Reward::factory()->create(['cost_baxx' => 3]));

    Livewire::actingAs($this->treasurer)->test(BaxxKaeufeAdmin::class)
        ->call('openRefund', $purchase->id)->call('refund')
        ->assertDispatched('toast', type: 'error', title: 'Von den 5 Baxx sind nur noch 2 verfügbar. Ein Admin muss zuerst eine Freischaltung zurücknehmen.');
    expect($purchase->fresh()->status)->toBe(BaxxPurchaseStatus::Confirmed);
});

test('open purchases show reported ones first and the oldest on top', function (): void {
    $open = BaxxPurchase::factory()->for($this->member)->create();
    $firstReported = BaxxPurchase::factory()->reported()->create();
    $secondReported = BaxxPurchase::factory()->reported()->create();
    $closed = BaxxPurchase::factory()->confirmed()->create(['confirmed_by' => $this->treasurer->id]);

    $this->actingAs($this->treasurer)->get('/admin/baxx-kaeufe')->assertOk()
        ->assertSee('Offen (3)')
        ->assertSeeInOrder([$firstReported->number, $secondReported->number, $open->number])
        ->assertDontSee($closed->number);
    $this->get('/admin/baxx-kaeufe?filter=alle')->assertOk()
        ->assertSeeInOrder([$closed->number, $secondReported->number, $firstReported->number, $open->number])
        ->assertSee('Bestätigt von '.$this->treasurer->name);
});

test('switching the filter starts at the first page', function (): void {
    BaxxPurchase::factory()->count(21)->for($this->member)->create();
    $newest = BaxxPurchase::query()->latest('id')->first();

    Livewire::actingAs($this->treasurer)->test(BaxxKaeufeAdmin::class)
        ->assertDontSee($newest->number)
        ->call('gotoPage', 2)->assertSee($newest->number)
        ->set('filter', 'alle')->assertSet('paginators.page', 1)->assertSee($newest->number);
});

test('an empty list says so', function (): void {
    $this->actingAs($this->treasurer)->get('/admin/baxx-kaeufe')->assertOk()->assertSee('Es gibt keine offenen Käufe.');
});

test('the list loads members and actors without extra queries per row', function (): void {
    $countQueries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::actingAs($this->treasurer)->withQueryParams(['filter' => 'alle'])->test(BaxxKaeufeAdmin::class);

        return tap(count(DB::getQueryLog()), fn () => DB::disableQueryLog());
    };
    $create = fn () => BaxxPurchase::factory()->refunded()->create([
        'confirmed_by' => $this->createUserWithRole(Role::Kassenwart)->id,
        'closed_by' => $this->createUserWithRole(Role::Vorstand)->id,
    ]);

    $create();
    $single = $countQueries();
    $create();
    $create();
    expect($countQueries())->toBe($single);
});

test('the credit mail names baxx and purchase number', function (int $baxx, string $subject, string $text): void {
    $purchase = BaxxPurchase::factory()->confirmed()->for($this->member)->create(['baxx' => $baxx]);
    $mail = new BaxxKaufGutgeschrieben($purchase);

    $mail->assertHasSubject($subject);
    $mail->assertSeeInHtml($purchase->number);
    $mail->assertSeeInHtml($text);
    $mail->assertSeeInHtml(route('rewards.index'));
})->with([
    [5, 'Deine 5 Baxx sind da', '5 Baxx gutgeschrieben'],
    [1, 'Dein Baxx ist da', '1 Baxx gutgeschrieben'],
]);

test('the mail to the treasurer links to the list', function (): void {
    new BaxxKaufGemeldet(BaxxPurchase::factory()->reported()->for($this->member)->create())
        ->assertSeeInHtml(route('admin.baxx-kaeufe.index'));
});
