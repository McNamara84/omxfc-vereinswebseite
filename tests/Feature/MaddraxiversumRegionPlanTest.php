<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\WebsiteFeedback\MapFeedbackLink;
use App\Support\MaddraxiversumRegionPlan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\Support\MaddraxiversumPlacesCache;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

const REGION_PLANS = [
    'waashton', 'maryland', 'floydaa', 'virginia', 'tennessee', 'north-carolina', 'south-carolina', 'georgia',
    'texx', 'arkansas', 'new-mexico', 'oklahoma', 'arizona', 'nevada', 'calfoonien', 'oregon', 'washington',
    'britisch-kolumbien', 'yukon', 'alaska', 'tschukotka', 'nordwest-territorien', 'magadan', 'tjumen', 'komi', 'perm', 'poolen',
];

beforeEach(function (): void {
    MaddraxiversumPlacesCache::reuse();
    Config::set('app.testing_minimal_layout', true);
});

test('every region with a plan is listed once', function (): void {
    expect(array_column(MaddraxiversumRegionPlan::cases(), 'value'))->toBe(REGION_PLANS)
        ->and(MaddraxiversumRegionPlan::Waashton->country())->toBe('district-of-columbia')
        ->and(MaddraxiversumRegionPlan::Yukon->country())->toBe('yukon');
});

test('a member gets only unlocked region plans', function (): void {
    $url = fn (string $atlas): string => "/maddraxiversum/plan/{$atlas}";
    $this->get($url('arizona'))->assertRedirect(route('login'));
    $this->actingAs($this->actingMember());
    $this->get($url('arizona'))->assertForbidden();
    $this->actingAs($this->unlockedMapMember([]));
    foreach (REGION_PLANS as $atlas) {
        $this->get($url($atlas))->assertForbidden();
    }
    $this->actingAs($this->unlockedMapMember(['arizona']));
    $response = $this->get($url('arizona'))->assertOk()->assertSee('data-atlas="arizona"', false)->assertSee('Jourlain')
        ->assertDontSee('data-world-image-url')->assertDontSee('data-plan-fog');
    expect($response->headers->get('Cache-Control'))->toContain('private')->toContain('no-store');
    $this->get($url('nevada'))->assertForbidden();
    $this->get($url('gibt-es-nicht'))->assertNotFound();
});

test('Waashton follows the District of Columbia', function (): void {
    $this->actingAs($this->unlockedMapMember(['district-of-columbia']));
    $this->get('/maddraxiversum/plan/waashton')->assertOk()->assertSee('Foggy Bottom');
});

test('admins get every region plan', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin);
    foreach (REGION_PLANS as $atlas) {
        $this->get("/maddraxiversum/plan/{$atlas}")->assertOk()->assertSee("data-atlas=\"{$atlas}\"", false)
            ->assertSee('data-world-image-url')->assertSee('data-plan-fog');
    }
});

test('the map page contains no region plan', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin);
    $page = $this->get('/maddraxiversum')->assertOk()
        ->assertDontSee('data-city-plan', false)->assertDontSee(';base64,', false)
        ->assertDontSee(['data-open-region', 'data-open-guide', 'journey-regions', 'Regionen erkunden'], false)
        ->assertSee('data-region-plans="'.e(json_encode(REGION_PLANS)).'"', false)
        ->assertSee('data-region-plan-url="'.url('/maddraxiversum/plan/__atlas__').'"', false);
    expect($page->viewData('regionPlans'))->toBe(REGION_PLANS);

    $review = app(MapFeedbackLink::class)->url(['lat' => 36.1, 'lng' => -112.1, 'zoom' => 9, 'fog' => true], ['arizona']);
    $this->get($review)->assertOk()->assertSee('data-region-plans="'.e('["arizona"]').'"', false)
        ->assertSee(url('/maddraxiversum/plan/__atlas__').e('?'.parse_url($review, PHP_URL_QUERY)), false);
});

test('all world map topics refer to geography and only special drawings open separately', function (): void {
    $regions = ['tjumen', 'magadan', 'komi', 'perm', 'poolen'];
    $this->actingAs($this->unlockedMapMember($regions));
    $places = collect($this->mapPlaces())->whereIn('planAtlas', $regions);
    expect($places)->toHaveCount(61)
        ->and($places->whereNotNull('cityPlan')->pluck('name')->all())
        ->toEqualCanonicalizing(['Myschkin-Ruine', 'Namenlose Stadt', 'Nydda']);
    foreach ($regions as $region) {
        $catalog = $this->regionPlan($region);
        expect($catalog['worldMap'])->toBeTrue();
        foreach ($places->where('planAtlas', $region) as $place) {
            $topic = $catalog['sections'][$place['mapTopic']];
            expect($topic)->toHaveKeys(['title', 'description', 'url', 'origin'])->not->toHaveKey('diagramImage');
            if (isset($place['cityPlan'])) {
                expect($catalog['sections'][$place['cityPlan']])->toHaveKey('diagramImage');
            }
        }
    }
});

test('cycle locks apply to the plan route', function (string $atlas, int $cycle): void {
    $catalog = File::json(resource_path("maps/maddraxiversum/{$atlas}.json"));
    $locked = static fn (array $items): array => array_keys(array_filter($items, static fn (array $item): bool => isset($item['cycle'])));
    $sections = $locked($catalog['sections']);
    $sites = $locked($catalog['sites'] ?? []);
    expect($sections)->not->toBeEmpty();
    $this->actingAs($this->unlockedMapMember([$atlas]));
    $plan = $this->regionPlan($atlas);
    expect(array_intersect($sections, array_keys($plan['sections'])))->toBe([])
        ->and(array_intersect($sites, array_keys($plan['sites'] ?? [])))->toBe([]);
    $this->actingAs($this->unlockedMapMember([$atlas], [$cycle]));
    $plan = $this->regionPlan($atlas);
    expect(array_diff($sections, array_keys($plan['sections'])))->toBe([])
        ->and(array_diff($sites, array_keys($plan['sites'] ?? [])))->toBe([]);
})->with([['oklahoma', 2], ['arizona', 2], ['alaska', 3]]);

test('review links open only the reviewed regions', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin);
    $review = app(MapFeedbackLink::class)->url(['lat' => 36.1, 'lng' => -112.1, 'zoom' => 9, 'fog' => true], ['arizona']);
    $query = '?'.parse_url($review, PHP_URL_QUERY);
    $this->get('/maddraxiversum/plan/arizona'.$query)->assertOk()->assertSee(e($query), false)
        ->assertDontSee('data-plan-fog')->assertDontSee('data-world-image-url');
    $this->get('/maddraxiversum/plan/nevada'.$query)->assertForbidden();
    $this->get('/maddraxiversum/plan/arizona?review=ungueltig')->assertForbidden();
});

test('drawings follow the plan access', function (): void {
    $url = '/maddraxiversum/plan/north-carolina/zeichnung/dorf';
    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs($this->unlockedMapMember(['tennessee']));
    $this->get($url)->assertForbidden();
    $this->actingAs($this->unlockedMapMember(['north-carolina']));
    $response = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    expect($response->headers->get('Cache-Control'))->toContain('private')->toContain('no-store');
    $this->get('/maddraxiversum/plan/north-carolina/zeichnung/gibt-es-nicht')->assertNotFound();
    $this->get('/maddraxiversum/plan/tennessee/zeichnung/nummer')->assertForbidden();
});

test('plans no longer embed drawings', function (string $atlas, array $drawings): void {
    $this->actingAs($this->unlockedMapMember([$atlas]));
    $response = $this->get("/maddraxiversum/plan/{$atlas}")->assertOk()->assertDontSee(';base64,', false);
    foreach ($drawings as $drawing) {
        $response->assertSee(route('maddraxiversum.region-plan-drawing', [$atlas, $drawing]), false);
        $this->get(route('maddraxiversum.region-plan-drawing', [$atlas, $drawing]))->assertOk();
    }
})->with([
    'North Carolina' => ['north-carolina', ['capitol', 'klippe', 'dorf', 'gasthaus', 'station', 'raumplan', 'hauptlabor']],
    'Tennessee' => ['tennessee', ['ringgraben', 'basilika', 'bruecken', 'gefaengnis', 'greaseland', 'erdgeschoss', 'obergeschoss', 'nummer', 'nummer-alt']],
    'Texx' => ['texx', ['tower', 'keller', 'ciistern']],
]);

test('drawings of a reviewed plan keep the review link', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($this->actingMember('Vorstand'));
    $review = app(MapFeedbackLink::class)->url(['lat' => 35.8, 'lng' => -78.6, 'zoom' => 9, 'fog' => true], ['north-carolina', 'tennessee', 'texx']);
    $query = '?'.parse_url($review, PHP_URL_QUERY);
    foreach (['north-carolina' => 'dorf', 'tennessee' => 'nummer', 'texx' => 'keller'] as $atlas => $drawing) {
        $url = route('maddraxiversum.region-plan-drawing', [$atlas, $drawing]);
        $this->get("/maddraxiversum/plan/{$atlas}{$query}")->assertOk()->assertSee($url.$query, false);
        $this->get($url.$query)->assertOk();
        $this->get($url)->assertForbidden();
    }
});

test('plan requests are not counted as page visits', function (): void {
    $this->actingAs($this->unlockedMapMember(['arizona']));
    $this->get('/maddraxiversum/plan/arizona')->assertOk();
    expect(DB::table('visit_counters')->count())->toBe(0);
});
