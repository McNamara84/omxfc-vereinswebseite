<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BaxxPurchaseStatus;
use App\Enums\Role;
use App\Livewire\BaxxKaufen;
use App\Mail\BaxxKaufGemeldet;
use App\Models\BaxxPackage;
use App\Models\BaxxPurchase;
use App\Models\BaxxShopSetting;
use App\Support\PayPalMe;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(BaxxKaufenTestFixtures::class);

beforeEach(function (): void {
    Mail::fake();
    BaxxShopSetting::setPageActive(true);
    $this->member = $this->createUserWithRole(Role::Mitglied);
    // Die Migration legt dieses Paket mit 5 Baxx für 20,00 € an.
    $this->package = BaxxPackage::where('baxx', 5)->sole();
});

test('the page is missing while the switch is off', function (Role $role): void {
    BaxxShopSetting::setPageActive(false);

    $this->actingAs($this->createUserWithRole($role))->get('/baxx-kaufen')->assertNotFound();
})->with([[Role::Mitglied], [Role::Admin]]);

test('guests have to log in and applicants are turned away', function (): void {
    $this->get('/baxx-kaufen')->assertRedirect('/login');
    $this->actingAs($this->createUserWithRole(Role::Anwaerter))->get('/baxx-kaufen')->assertRedirect();
});

test('members see only active packages', function (): void {
    BaxxPackage::factory()->inactive()->create(['baxx' => 10, 'price_cents' => 3500]);

    $this->actingAs($this->member)->get('/baxx-kaufen')->assertOk()
        ->assertSee('data-art="archiv"', false)
        ->assertSee('1 Baxx')->assertSee('5,00 €')
        ->assertSee('5 Baxx')->assertSee('20,00 €')
        ->assertDontSee('35,00 €')
        ->assertSee('Für den Kauf gibt es keine Zuwendungsbestätigung.')
        ->assertSee('Für Rangliste und Meilensteine zählen sie nicht.')
        ->assertSee('kassenwart@maddrax-fanclub.de');
});

test('the page says so when there is nothing to buy', function (): void {
    BaxxPackage::query()->update(['is_active' => false]);

    $this->actingAs($this->member)->get('/baxx-kaufen')->assertOk()->assertSee('Zurzeit gibt es keine Pakete.');
});

test('buying leads to the payment steps and reporting mails the treasurer once', function (): void {
    $page = Livewire::actingAs($this->member)->test(BaxxKaufen::class)->call('buy', $this->package->id);
    $purchase = BaxxPurchase::sole();
    $page->assertSee($purchase->number)
        ->assertSeeHtml('href="'.PayPalMe::url(2000).'"')
        ->assertSeeHtml('rel="noopener noreferrer"')
        ->assertSee('Ich habe bezahlt')
        ->assertDontSeeHtml('wire:click="buy');
    Mail::assertNothingQueued();

    $page->call('report')->assertSee('Danke!')->assertDontSee('Ich habe bezahlt')->call('report');
    expect($purchase->fresh()->status)->toBe(BaxxPurchaseStatus::Reported);
    Mail::assertQueued(BaxxKaufGemeldet::class, 1);
    Mail::assertQueued(BaxxKaufGemeldet::class, fn (BaxxKaufGemeldet $mail): bool => $mail->hasTo('kassenwart@maddrax-fanclub.de'));
});

test('the open purchase keeps its price after the package changed', function (): void {
    $page = Livewire::actingAs($this->member)->test(BaxxKaufen::class)->call('buy', $this->package->id);
    $this->package->update(['baxx' => 7, 'price_cents' => 9900]);

    $page->call('$refresh')->assertSeeHtml(PayPalMe::url(2000))->assertDontSee('99,00 €');
});

test('an open page stops working once the switch is off', function (string $action): void {
    if ($action !== 'buy') {
        BaxxPurchase::factory()->for($this->member)->create();
    }
    $before = BaxxPurchase::query()->toBase()->get(['id', 'status'])->all();
    $page = Livewire::actingAs($this->member)->test(BaxxKaufen::class);
    BaxxShopSetting::setPageActive(false);

    $page->call($action, ...($action === 'buy' ? [$this->package->id] : []))->assertNotFound();
    expect(BaxxPurchase::query()->toBase()->get(['id', 'status'])->all())->toEqual($before);
    Mail::assertNothingQueued();
})->with(['buy', 'report', 'cancel']);

test('a member cancels an open purchase and can choose again', function (): void {
    $page = Livewire::actingAs($this->member)->test(BaxxKaufen::class)
        ->call('buy', $this->package->id)
        ->call('cancel')
        ->assertSee('Storniert')
        ->assertSeeHtml('wire:click="buy('.$this->package->id.')"');

    $page->call('buy', $this->package->id);
    expect(BaxxPurchase::pending()->count())->toBe(1);
});

test('rejected steps explain the reason', function (): void {
    $page = Livewire::actingAs($this->member)->test(BaxxKaufen::class);
    $this->package->update(['is_active' => false]);

    $page->call('buy', $this->package->id)
        ->assertDispatched('toast', type: 'error', title: 'Dieses Paket gibt es nicht mehr. Bitte wähle ein anderes.');
});

test('members see their last five purchases and none of others', function (): void {
    $own = BaxxPurchase::factory()->count(6)->confirmed()->for($this->member)->create();
    $foreign = BaxxPurchase::factory()->reported()->create();

    $page = $this->actingAs($this->member)->get('/baxx-kaufen')->assertOk()
        ->assertDontSee($own->first()->number)
        ->assertDontSee($foreign->number)
        ->assertDontSee('Danke!');
    $own->skip(1)->each(fn (BaxxPurchase $purchase) => $page->assertSee($purchase->number));
});

test('a single baxx is named in the singular', function (): void {
    BaxxPurchase::factory()->reported()->for($this->member)->create(['baxx' => 1]);

    $this->actingAs($this->member)->get('/baxx-kaufen')->assertSee('dein Baxx gutgeschrieben ist');
});

test('the mail names member, package and purchase number', function (): void {
    $this->member->update(['name' => 'Aruula', 'vorname' => 'Erika', 'nachname' => 'Muster']);
    $purchase = BaxxPurchase::factory()->reported()->for($this->member)->create();
    $mail = new BaxxKaufGemeldet($purchase);

    $mail->assertHasSubject("Baxx-Kauf {$purchase->number}: Zahlung prüfen");
    $mail->assertSeeInHtml('Aruula (Erika Muster)');
    $mail->assertSeeInHtml('5 Baxx für 20,00 €');
    $mail->assertSeeInHtml($purchase->number);
});

test('the mail still renders after the account was deleted', function (): void {
    $purchase = BaxxPurchase::factory()->reported()->create(['user_id' => null]);

    new BaxxKaufGemeldet($purchase)->assertSeeInHtml('Gelöschtes Konto');
});
