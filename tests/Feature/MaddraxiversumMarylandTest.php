<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\RewardService;
use App\Services\WebsiteFeedback\MapFeedbackLink;
use App\Support\MaddraxiversumFog;
use Illuminate\Support\Facades\File;
use Tests\Support\MaddraxiversumPlacesCache;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    MaddraxiversumPlacesCache::reuse();
    config(['app.testing_minimal_layout' => true]);
});

test('Maryland keeps the bay and island free but protects the island sheet and the seven plans', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 30);
    $this->actingAs($member);
    $map = $this->get('/maddraxiversum')->assertOk()->assertSee('Insel der Höllenhunde')
        ->assertDontSee('Bootsgrotte')->assertDontSee('Morrowhill Manor');
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee(['Bootsgrotte', 'Morrowhill Manor']);
    expect($map->viewData('regionPlans'))->toBe([]);
    $this->assertRegionPlanLocked($map, 'maryland');
    $preview = collect($map->viewData('placePreviews'))->sole();
    expect($preview)->toMatchArray(['name' => 'Insel der Höllenhunde', 'previewFor' => 'maryland'])
        ->not->toHaveKeys(['description', 'url', 'note', 'source', 'cityPlan']);
    $base = new MaddraxiversumFog;
    $fog = new MaddraxiversumFog(['maryland']);
    foreach ([[39.26, -76.30], [38.895, -76.228]] as $point) {
        expect($base->regionAt(...$point))->toBe('sea')->and($fog->contains(...$point))->toBeTrue();
    }
    $island = '/maddraxiversum/karte/ittalya/12/1179/1561';
    $harbor = '/maddraxiversum/karte/ittalya/12/1176/1561';
    $pixel = fn (string $url, int $x, int $y): int => imagecolorat(imagecreatefromstring($this->get($url)->assertOk()->streamedContent()), $x, $y);
    expect($pixel($island, 224, 151))->toBeGreaterThan(0)->and($pixel($harbor, 74, 52))->toBe(0);
    $plan = route('maddraxiversum.maryland', ['ittalya', 'hoellenhunde']);
    $world = route('maddraxiversum.maryland', ['welt', 'hoellenhunde']);
    $this->get($plan)->assertForbidden();
    $this->get($world)->assertForbidden();
    $purchase = route('maddraxiversum.purchase', 'maryland');
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 30])->assertCreated()->assertExactJson(['cost' => 30]);
    $this->postJson($purchase, ['cost' => 30])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0)
        ->and($pixel($harbor, 74, 52))->toBeGreaterThan(0);
    $map = $this->get('/maddraxiversum')->assertOk()->assertDontSee('data-place-previews')->assertDontSee('Foggy Bottom');
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee('Foggy Bottom');
    expect($map->viewData('regionPlans'))->toBe(['maryland']);
    $this->get('/maddraxiversum/plan/maryland')->assertOk()->assertSee('Bootsgrotte')->assertSee('Morrowhill Manor')
        ->assertDontSee('Foggy Bottom');
    $sites = collect($map->viewData('places'))->where('planAtlas', 'maryland');
    expect($sites)->toHaveCount(7)->and($sites->pluck('cityPlan')->all())->toEqualCanonicalizing(array_keys($this->regionPlan('maryland')['sections']))
        ->and($fog->contains(38.895, -77.036667))->toBeFalse()
        ->and($fog->contains(40.0185, -78.618))->toBeFalse();
    $this->get($world)->assertForbidden();
    $this->get(route('maddraxiversum.waashton', ['ittalya', 'stadtplan']))->assertForbidden();
    $this->get(route('maddraxiversum.maryland', ['ittalya', 'stadtplan']))->assertNotFound();
    $labels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    foreach (range(7, 12) as $z) {
        $names = array_column($labels[$z], 'name');
        expect(in_array('Maryland', $names, true))->toBe($z <= 9)
            ->and(in_array('Battle Creek Cypress Swamp', $names, true))->toBe($z >= 11)
            ->and($names)->not->toContain('Insel der Höllenhunde');
    }
});

test('each Maryland site is selectable inside the correctly masked plan', function (): void {
    $this->actingAs($this->unlockedMapMember(['maryland']));
    $data = File::json(resource_path('maps/maddraxiversum/maryland.json'));
    $fog = new MaddraxiversumFog(['maryland']);
    $ids = [];
    foreach ($data['sections'] as $name => $section) {
        $response = $this->get(route('maddraxiversum.maryland', ['ittalya', $name]))
            ->assertOk()->assertHeader('Content-Type', 'image/webp');
        $image = imagecreatefromstring($response->streamedContent());
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store')
            ->and([imagesx($image), imagesy($image)])->toBe([1152, 812])
            ->and($data['sections'])->toHaveKey($section['next']);
        [$left, $top] = $section['origin'];
        $world = (256 << 12) * $section['scale'];
        foreach ($section['points'] as $point) {
            $ids[] = $point['site'];
            $lat = rad2deg(atan(sinh(M_PI * (1 - 2 * ($top + $point['y']) / $world))));
            $lon = 360 * ($left + $point['x']) / $world - 180;
            expect($fog->regionAt($lat, $lon))->toBe('maryland')
                ->and(imagecolorat($image, $point['x'], $point['y']))->toBeGreaterThan(0)
                ->and($point['direction'])->not->toBeEmpty()
                ->and($point['labelX'] + $point['width'])->toBeLessThanOrEqual(1152)
                ->and($data['sections'])->toHaveKey($point['next'])
                ->and($data['sites'][$point['site']]['url'])->toContain('&oldid=');
        }
    }
    expect($ids)->toHaveCount(29)->toEqualCanonicalizing(array_keys($data['sites']));
});

test('Maryland and Waashton plans respect independent purchases and review snapshots', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin);
    $plan = route('maddraxiversum.maryland', ['ittalya', 'calodine']);
    $world = route('maddraxiversum.maryland', ['welt', 'calodine']);
    $this->get($plan)->assertForbidden();
    $this->get($world)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->actingAs($this->actingMember('Vorstand'));
    $position = ['lat' => 38.949, 'lng' => -76.13, 'zoom' => 12, 'fog' => true];
    $link = app(MapFeedbackLink::class);
    $without = $link->url($position, ['district-of-columbia']);
    $page = $this->get($without)->assertOk()->assertDontSee('Bootsgrotte');
    $this->get('/maddraxiversum/orte?'.parse_url($without, PHP_URL_QUERY))->assertOk()->assertDontSee('Bootsgrotte');
    expect($page->viewData('regionPlans'))->toBe(['waashton']);
    $this->get('/maddraxiversum/plan/maryland?'.parse_url($without, PHP_URL_QUERY))->assertForbidden();
    $this->get($plan.'?'.parse_url($without, PHP_URL_QUERY))->assertForbidden();
    $with = $link->url($position, ['maryland', 'district-of-columbia']);
    $query = '?'.parse_url($with, PHP_URL_QUERY);
    expect($this->get($with)->assertOk()->viewData('regionPlans'))->toBe(['waashton', 'maryland']);
    foreach (['maryland' => 'Bootsgrotte', 'waashton' => 'Foggy Bottom'] as $atlas => $name) {
        $this->get("/maddraxiversum/plan/{$atlas}{$query}")->assertOk()->assertSee($name)->assertDontSee('data-plan-fog');
    }
    $this->get($plan.$query)->assertOk();
    $this->get($world.$query)->assertForbidden();
});
