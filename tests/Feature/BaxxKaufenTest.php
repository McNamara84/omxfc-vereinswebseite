<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BaxxPurchaseStatus;
use App\Enums\Role;
use App\Livewire\BaxxKaufen;
use App\Mail\BaxxKaufGemeldet;
use App\Models\BaxxEarningRule;
use App\Models\BaxxPackage;
use App\Models\BaxxPurchase;
use App\Models\BaxxShopSetting;
use App\Models\ReviewBaxxSpecialOffer;
use App\Models\RomantauschBaxxSpecialOffer;
use App\Models\Veranstaltung;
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

test('larger packages show the unit price and whole percent saved over single purchases', function (): void {
    BaxxPackage::factory()->create(['baxx' => 30, 'price_cents' => 10000]);

    $this->actingAs($this->member)->get('/baxx-kaufen')->assertOk()
        ->assertSeeTextInOrder([
            '1 Baxx', '5,00 €',
            '5 Baxx', '20 % gespart!', '20,00 €', '4,00 € pro Baxx',
            '30 Baxx', '33 % gespart!', '100,00 €', '3,33 € pro Baxx',
        ])
        ->assertDontSee('5,00 € pro Baxx');
});

test('savings follow both current prices and round down before the unit price is rounded', function (): void {
    $page = Livewire::actingAs($this->member)->test(BaxxKaufen::class)->assertSee('20 % gespart!');

    BaxxPackage::where('baxx', 1)->update(['price_cents' => 600]);
    $page->call('$refresh')->assertSee('33 % gespart!')->assertDontSee('20 % gespart!');

    $this->package->update(['price_cents' => 2101]);
    $page->call('$refresh')->assertSee('29 % gespart!')->assertSee('4,20 € pro Baxx');
});

test('the unit price remains visible without an active single package', function (): void {
    BaxxPackage::where('baxx', 1)->update(['is_active' => false]);

    $this->actingAs($this->member)->get('/baxx-kaufen')->assertOk()
        ->assertSee('4,00 € pro Baxx')->assertDontSee('gespart!');
});

test('savings below one percent are not advertised', function (int $price): void {
    $this->package->update(['price_cents' => $price]);

    $this->actingAs($this->member)->get('/baxx-kaufen')->assertOk()->assertDontSee('gespart!');
})->with([2476, 2500, 2600]);

test('a saving of exactly one percent is shown', function (): void {
    $this->package->update(['price_cents' => 2475]);

    $this->actingAs($this->member)->get('/baxx-kaufen')->assertOk()->assertSee('1 % gespart!');
});

test('a unit price below one cent is not shown as free', function (): void {
    BaxxPackage::factory()->create(['baxx' => 1000, 'price_cents' => 100]);

    $this->actingAs($this->member)->get('/baxx-kaufen')->assertOk()
        ->assertSee('unter 0,01 € pro Baxx')->assertDontSee('0,00 € pro Baxx');
});

test('members can go directly to open challenges, reviews and swaps to earn baxx', function (): void {
    Livewire::actingAs($this->member)->test(BaxxKaufen::class)
        ->assertSee('Baxx selbst verdienen')
        ->assertSeeHtml('href="'.route('todos.index', ['filter' => 'open']).'"')
        ->assertSeeHtml('href="'.route('reviews.index').'"')
        ->assertSee('1 Baxx pro 10 Rezensionen')
        ->assertSeeHtml('href="'.route('romantausch.index').'"')
        ->assertSee('2 Baxx pro abgeschlossenem Tausch');
});

test('members find the wiki profile, fanfiction, fan meetings and cover ratings with their earning conditions', function (): void {
    config([
        'maddraxikon.features.sync_enabled' => true,
        'maddraxikon.features.awards_enabled' => true,
        'cover-ratings.enabled' => true,
    ]);
    BaxxEarningRule::where('action_key', 'fanfiction_publish')->sole()->update(['points' => 7]);
    BaxxEarningRule::where('action_key', 'cover_rating')->update(['points' => 3, 'every_count' => 20]);
    Veranstaltung::create([
        'titel' => 'Fantreffen', 'slug' => 'baxx-fantreffen', 'status' => 'veroeffentlicht', 'datum_von' => now()->addMonth(),
    ]);

    Livewire::actingAs($this->member)->test(BaxxKaufen::class)
        ->assertSeeHtml('href="'.route('profile.show').'#maddraxikon-account"')
        ->assertSee('Maddraxikon-Artikel bearbeiten')
        ->assertSee('welche Beiträge deines verknüpften Wiki-Kontos zählen')
        ->assertSeeHtml('href="'.route('fanfiction.index').'"')
        ->assertSee('Fanstory zur Veröffentlichung einreichen')
        ->assertSee('7 Baxx bei der ersten Veröffentlichung')
        ->assertSeeHtml('href="'.route('veranstaltungen.aktuell').'"')
        ->assertSee('An Fantreffen teilnehmen')
        ->assertSee('bestätigte Teilnahme')
        ->assertSeeHtml('href="'.route('cover-ratings.index').'"')
        ->assertSee('Cover bewerten')
        ->assertSee('3 Baxx pro 20 erstmals bewertete Cover')
        ->assertSee('u. v. m.');
});

test('the earning links account for unavailable activities and fall back to the calendar', function (): void {
    config(['cover-ratings.enabled' => false, 'maddraxikon.features.awards_enabled' => false]);
    Veranstaltung::query()->aktuell()->update(['status' => 'entwurf']);
    BaxxEarningRule::where('action_key', 'fanfiction_publish')->sole()->update(['is_active' => false]);

    $page = Livewire::actingAs($this->member)->test(BaxxKaufen::class)
        ->assertSeeHtml('href="'.route('termine').'"')
        ->assertSee('Die Baxx-Vergabe für Wiki-Beiträge pausiert derzeit.')
        ->assertDontSee('Fanstory zur Veröffentlichung einreichen')
        ->assertDontSee('Cover bewerten');

    config(['cover-ratings.enabled' => true]);
    BaxxEarningRule::where('action_key', 'cover_rating')->update(['points' => 0]);
    $page->call('$refresh')->assertDontSee('Cover bewerten');
});

test('earning examples use current special offers and hide activities without rewards', function (): void {
    BaxxEarningRule::where('action_key', 'rezension')->update(['is_active' => false]);
    BaxxEarningRule::where('action_key', 'romantausch_swap_complete')->update(['points' => 0]);

    $page = Livewire::actingAs($this->member)->test(BaxxKaufen::class)
        ->assertSee('Challenge übernehmen')
        ->assertDontSee('Rezensionen schreiben')
        ->assertDontSee('Romane tauschen');

    ReviewBaxxSpecialOffer::create(['points' => 2, 'every_count' => 1, 'ends_at' => now()->addDay(), 'is_active' => true]);
    RomantauschBaxxSpecialOffer::create([
        'action_key' => 'romantausch_swap_complete', 'points' => 5, 'every_count' => 3,
        'ends_at' => now()->addDay(), 'is_active' => true,
    ]);

    $page->call('$refresh')->assertSee('2 Baxx pro Rezension')->assertSee('5 Baxx pro 3 abgeschlossene Tauschvorgänge');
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
