<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\BaxxPackage;
use App\Models\BaxxShopSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

test('the shop starts switched off with the two starter packages', function (): void {
    expect(BaxxShopSetting::pageIsActive())->toBeFalse()
        ->and(BaxxPackage::orderBy('baxx')->get(['baxx', 'price_cents', 'is_active'])->toArray())->toBe([
            ['baxx' => 1, 'price_cents' => 500, 'is_active' => true],
            ['baxx' => 5, 'price_cents' => 2000, 'is_active' => true],
        ])
        ->and(BaxxPackage::firstWhere('baxx', 5)->label())->toBe('5 Baxx für 20,00 €');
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
