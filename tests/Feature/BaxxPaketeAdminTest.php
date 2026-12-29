<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\BaxxPaketeAdmin;
use App\Models\BaxxPackage;
use App\Models\BaxxPurchase;
use App\Models\BaxxShopSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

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
})->with([
    'one euro' => ['2', '1', 100],
    'upper limits' => ['1000', '1000,00', 100000],
    'pasted spaces' => ['3', ' 12,50 ', 1250],
]);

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

test('switching on needs a confirmation, switching off does not', function (): void {
    $this->actingAdmin();
    $tab = Livewire::test(BaxxPaketeAdmin::class)
        ->assertSee('Die Seite ist aus. Mitglieder sehen weder den Menüpunkt noch die Seite.')
        ->set('pageActive', true)->assertSet('showActivateModal', true)->assertSet('pageActive', false)
        ->assertSee('Mitglieder können dann sofort diese Pakete kaufen:');
    expect(BaxxShopSetting::pageIsActive())->toBeFalse();

    $tab->call('activatePage')->assertSet('pageActive', true)->assertSet('showActivateModal', false)
        ->assertSee('Die Seite ist für alle Mitglieder sichtbar.')
        ->assertDispatched('refresh-navigation-menu');
    expect(BaxxShopSetting::pageIsActive())->toBeTrue();

    $tab->set('pageActive', false)->assertSet('showActivateModal', false)
        ->assertDispatched('refresh-navigation-menu');
    expect(BaxxShopSetting::pageIsActive())->toBeFalse();
});

test('a cancelled confirmation leaves the page off', function (): void {
    $this->actingAdmin();
    Livewire::test(BaxxPaketeAdmin::class)->set('pageActive', true)
        ->set('showActivateModal', false)->assertSet('pageActive', false);
    expect(BaxxShopSetting::pageIsActive())->toBeFalse();
});

test('the confirmation lists only active packages', function (): void {
    $this->actingAdmin();
    BaxxPackage::firstWhere('baxx', 1)->update(['is_active' => false]);
    $dialog = fn ($component): string => new Crawler($component->html())->filter('[data-testid="baxx-shop-activate"]')->text();
    $offers = fn ($component): array => new Crawler($component->html())->filter('[data-testid="baxx-shop-activate"] li')->each(fn (Crawler $item): string => trim($item->text()));

    $component = Livewire::test(BaxxPaketeAdmin::class)->set('pageActive', true);
    expect($offers($component))->toBe(['5 Baxx für 20,00 €']);

    BaxxPackage::query()->update(['is_active' => false]);
    $component = Livewire::test(BaxxPaketeAdmin::class)->set('pageActive', true);
    expect($dialog($component))->toContain('Kein Paket ist aktiv.');
});

test('the tab warns when the page is on without any offer', function (): void {
    $this->actingAdmin();
    $warning = 'data-testid="baxx-shop-no-offer"';
    BaxxShopSetting::setPageActive(true);
    Livewire::test(BaxxPaketeAdmin::class)->assertDontSeeHtml($warning);

    BaxxPackage::query()->update(['is_active' => false]);
    Livewire::test(BaxxPaketeAdmin::class)->assertSeeHtml($warning)
        ->set('pageActive', false)->assertDontSeeHtml($warning);
});

test('the tab names pending purchases', function (int $count, ?string $text): void {
    $this->actingAdmin();
    BaxxPurchase::factory()->count($count)->create();
    BaxxPurchase::factory()->confirmed()->create();
    $component = Livewire::test(BaxxPaketeAdmin::class);

    $text === null
        ? $component->assertDontSee('Zu den Baxx-Käufen')
        : $component->assertSee($text)->assertSeeHtml(route('admin.baxx-kaeufe.index'));
})->with([[0, null], [1, '1 Kauf ist noch offen.'], [2, '2 Käufe sind noch offen.']]);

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
})->with([
    'saving' => ['save', []],
    'taking a package out' => ['toggleActive', [1]],
    'asking to switch the page on' => ['$set', ['pageActive', true]],
    'switching the page on' => ['activatePage', []],
]);
