<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\RewardService;
use App\Support\MaddraxiversumFog;
use Illuminate\Support\Facades\File;
use Tests\Support\MaddraxiversumPlacesCache;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    MaddraxiversumPlacesCache::reuse();
    config(['app.testing_minimal_layout' => true]);
});

test('Texx costs 10 Baxx and grants ten places and the atlas only once', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 10);
    $this->actingAs($member);
    $url = route('maddraxiversum.texx', ['ittalya', 'amarillo']);
    $world = route('maddraxiversum.texx', ['welt', 'amarillo']);
    $purchase = route('maddraxiversum.purchase', 'texx');
    $start = $this->get('/maddraxiversum')->assertOk()->assertDontSee('Fort Woodsboro')->assertDontSee('Die Snäkkenfarm');
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee(['Fort Woodsboro', 'Die Snäkkenfarm']);
    $this->assertRegionPlanLocked($start, 'texx');
    expect(collect($start->viewData('offers'))->firstWhere('country', 'texx'))
        ->toMatchArray(['title' => 'Texx', 'cost' => 10]);
    $overview = '/maddraxiversum/karte/ittalya/5/7/13';
    $locked = imagecreatefromstring($this->get($overview)->assertOk()->streamedContent());
    expect(imagecolorat($locked, 16, 16))->toBe(0)
        ->and(imagecolorat($locked, 210, 180))->toBeGreaterThan(0);
    $this->get($url)->assertForbidden();
    $this->get($world)->assertForbidden();
    $this->postJson($purchase, ['cost' => 9])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 10])->assertCreated()->assertExactJson(['cost' => 10]);
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $page = $this->get('/maddraxiversum')->assertOk();
    expect($page->viewData('regionPlans'))->toBe(['texx']);
    $this->get('/maddraxiversum/plan/texx')->assertOk()->assertSee('Die Snäkkenfarm');
    $places = collect($page->viewData('places'))->where('planAtlas', 'texx');
    expect($places->pluck('name')->all())->toEqualCanonicalizing([
        'Dallas', 'Saan’tono', 'Hoosten', 'Corpus Christi', 'Amarillo',
        'Elpaaso', 'Fort Woodsboro', 'Alibates', 'Biisonjäger', 'Paradise',
    ]);
    $planSections = $this->regionPlan('texx')['sections'];
    foreach ($places as $place) {
        expect($planSections)->toHaveKey($place['cityPlan']);
        foreach (range($place['minZoom'], 12) as $zoom) {
            expect($place['layouts'][$zoom]['fogAnchors'])->not->toBeEmpty($place['name'].' '.$zoom);
        }
    }
    $unlocked = imagecreatefromstring($this->get($overview)->assertOk()->streamedContent());
    expect(imagecolorat($unlocked, 16, 16))->toBeGreaterThan(0)
        ->and(imagecolorat($unlocked, 210, 180))->toBe(imagecolorat($locked, 210, 180))
        ->and(imagecolorat($unlocked, 18, 139))->toBe(0);
    $this->get($url)->assertOk();
    $this->get($world)->assertForbidden();
    $this->get(route('maddraxiversum.texx', ['ittalya', 'unbekannt']))->assertNotFound();
    $this->get(route('maddraxiversum.georgia', ['ittalya', 'alentaa']))->assertForbidden();
});

test('Texx keeps its cities on land, the bay open and its neighbours separate', function (): void {
    $sea = new MaddraxiversumFog([]);
    $texx = new MaddraxiversumFog(['texx']);
    foreach ([[29.762778, -95.383056], [29.76126, -95.37648], [27.809583, -97.399694],
        [27.742778, -97.401944], [35.065, -100.46], [31.779167, -106.478889]] as $point) {
        expect($sea->regionAt(...$point))->toBeNull()
            ->and($texx->regionAt(...$point))->toBe('texx');
    }
    foreach ([[27.853, -97.385], [27.742, -96.8]] as $point) {
        expect($sea->regionAt(...$point))->toBe('sea')
            ->and($texx->contains(...$point))->toBeTrue();
    }
    expect($texx->contains(35.15, -103.25))->toBeFalse()
        ->and($texx->contains(31.67, -106.46))->toBeFalse();

    // Ein Querschnitt durch die ehemalige diagonale Lücke der projizierten Pazifa-Grenze.
    $mexico = [[29.3, -105.77], [29.3, -105.22]];
    expect($sea->visiblePaths($mexico))->toBe([])
        ->and($texx->visiblePaths($mexico))->toBe([]);
});

test('Texx labels and their modern names follow fog and search permissions', function (): void {
    $url = route('maddraxiversum.labels', 'ittalya');
    $member = $this->unlockedMapMember([]);
    $this->grantMapSearch($member);
    $this->actingAs($member)->getJson($url)->assertOk()->assertDontSee('Texx')->assertDontSee('Great Plains');
    $owner = $this->unlockedMapMember(['texx']);
    $this->grantMapSearch($owner);
    $open = $this->actingAs($owner)->getJson($url)->assertOk();
    $open->assertJsonPath('searchNames.Texx', ['Texas'])->assertJsonPath('searchNames.Greet Playns', ['Great Plains']);
    foreach (range(6, 12) as $zoom) {
        $names = collect($open->json('levels.'.$zoom))->keyBy('name');
        expect($names->has('Texx'))->toBe($zoom <= 9);
        if ($zoom >= 7 && $zoom <= 11) {
            expect($names['Greet Playns']['focus'])->toBe(['lat' => 35.065, 'lon' => -100.46, 'zoom' => 12]);
        }
    }
});

test('the Texx atlas links every landmark and keeps its three cutaways separate from the terrain', function (): void {
    $this->actingAs($this->unlockedMapMember(['texx']));
    $catalog = File::json(resource_path('maps/maddraxiversum/texx.json'));
    $sections = $catalog['sections'];
    expect($sections)->toHaveCount(74)
        ->and(array_values(array_unique(array_column($sections, 'zoom'))))->toBe(range(6, 12))
        ->and($sections['fort']['year'])->toBe('2517')
        ->and($sections['woodsboro'])->not->toHaveKey('year')
        ->and($sections['amarillo']['origin'])->toBe($sections['amarillo-damals']['origin']);
    $seen = [];
    foreach ($sections as $id => $section) {
        expect($sections)->toHaveKey($section['next']);
        $response = $this->get(route('maddraxiversum.texx', ['ittalya', $id]));
        if (isset($section['profile'])) {
            $response->assertNotFound();
            expect($id)->toBeIn(['tower', 'keller', 'ciistern'])
                ->and($section['points'])->toHaveCount(4);
        } else {
            $response->assertOk()->assertHeader('Content-Type', 'image/webp');
            $image = imagecreatefromstring($response->streamedContent());
            expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store')
                ->and([imagesx($image), imagesy($image)])->toBe([1152, 812]);
        }
        foreach ($section['points'] as $point) {
            $seen[$point['site']] = true;
            expect($sections)->toHaveKey($point['next'])
                ->and($catalog['sites'][$point['site']]['url'])->toContain('&oldid=')
                ->and($point['direction'])->not->toBeEmpty();
            if (! isset($section['profile'])) {
                expect(imagecolorat($image, $point['x'], $point['y']))->toBeGreaterThan(0, $id.' '.$point['site'])
                    ->and($point['labelX'])->toBeGreaterThanOrEqual(0)
                    ->and($point['labelX'] + $point['width'])->toBeLessThanOrEqual(1152);
            }
        }
    }
    expect(array_keys($seen))->toEqualCanonicalizing(array_keys($catalog['sites']));
});

test('MX 42 rides through the Panhandle and connects to the same Medical Science Center as MX 44 and 53', function (): void {
    $url = route('maddraxiversum.journeys', 'ittalya');
    $this->actingAs($this->unlockedMapMember(['texx']))->getJson($url)->assertOk()->assertDontSee('Woodsboro');
    $this->actingAs($this->unlockedMapMember([], [2, 3]))->getJson($url)->assertOk()->assertDontSee('Woodsboro')->assertDontSee('Amarillo');
    $local = $this->actingAs($this->unlockedMapMember(['texx'], [2, 3]))->getJson($url)->assertOk();
    $books = collect($local->json('books'))->keyBy('number');
    $center = [35.1855, -101.8479];
    $camp = [35.314, -100.997];
    expect($books[42]['point'])->toBe($center)
        ->and($books[53]['point'])->toBe([35.185, -102.002]);
    $stages = collect($local->json('legs'))->where('book', 42);
    expect($stages->sole('title', 'Nachtlager im Waldhain')['path'])->toBe([[35.065, -100.46], [35.18, -100.67], $camp])
        ->and($stages->sole('title', 'Gleiter der Unsterblichen')['path'])->toBe([$camp, $center]);
    $legs = collect(File::json(resource_path('maps/maddraxiversum/journeys.json'))['legs']);
    expect($legs->firstWhere('book', 44)['path'][0])->toBe($center)
        ->and(array_slice($legs->firstWhere('book', 53)['path'], 0, 2))->toBe([$books[53]['point'], $center]);
});
