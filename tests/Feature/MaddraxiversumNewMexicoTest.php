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

test('New Mexico costs 30 Baxx and grants its sites without Texx or Meeraka journeys', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 30);
    $this->actingAs($member);
    $url = route('maddraxiversum.new-mexico', ['ittalya', 'hafenplan']);
    $world = route('maddraxiversum.new-mexico', ['welt', 'hafenplan']);
    $purchase = route('maddraxiversum.purchase', 'new-mexico');
    $start = $this->get('/maddraxiversum')->assertOk()->assertDontSee('Déposito')->assertDontSee('Los Ranchos');
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee(['Déposito', 'Los Ranchos']);
    $this->assertRegionPlanLocked($start, 'new-mexico');
    expect(collect($start->viewData('offers'))->firstWhere('country', 'new-mexico'))
        ->toMatchArray(['title' => 'New Mexico', 'cost' => 30]);
    $this->get($url)->assertForbidden();
    $this->get($world)->assertForbidden();
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 30])->assertCreated()->assertExactJson(['cost' => 30]);
    $this->postJson($purchase, ['cost' => 30])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $page = $this->get('/maddraxiversum')->assertOk();
    expect($page->viewData('regionPlans'))->toBe(['new-mexico']);
    $this->get('/maddraxiversum/plan/new-mexico')->assertOk()->assertSee('Déposito')->assertSee('Arkosphäre');
    $places = collect($page->viewData('places'))->where('planAtlas', 'new-mexico')->keyBy('name');
    expect($places)->toHaveCount(22)
        ->and($places->only(['Déposito', 'Corona', 'Silver City', 'Las Cruces', 'Elpaaso']))->toBeEmpty()
        ->and($places['Zugang zum Zweiten Eden'])->toMatchArray(['minZoom' => 12, 'cityPlan' => 'tiefenplan'])
        ->and($places['Evergreen-Bunker']['layouts'][12]['offset'])->toBe([-37, 75]);
    $planSections = $this->regionPlan('new-mexico')['sections'];
    foreach ($places as $place) {
        expect($planSections)->toHaveKey($place['cityPlan']);
        foreach ($place['layouts'] as $zoom => $layout) {
            expect($layout['fogAnchors'])->not->toBeEmpty($place['name'].' '.$zoom);
        }
    }
    $this->get($world)->assertForbidden();
    $this->get(route('maddraxiversum.new-mexico', ['ittalya', 'unbekannt']))->assertNotFound();
    $this->get(route('maddraxiversum.texx', ['ittalya', 'amarillo']))->assertForbidden();
    $journeys = $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk();
    expect(array_column($journeys->json('legs'), 'cycle'))->not->toContain(2);
});

test('the New Mexico atlas has 48 protected map images and seven navigable diagrams', function (): void {
    $this->actingAs($this->unlockedMapMember(['new-mexico']));
    $catalog = File::json(resource_path('maps/maddraxiversum/new-mexico.json'));
    $sections = $catalog['sections'];
    expect($sections)->toHaveCount(55);
    $seen = [];
    $profiles = [];
    foreach ($sections as $id => $section) {
        expect($sections)->toHaveKey($section['next']);
        $response = $this->get(route('maddraxiversum.new-mexico', ['ittalya', $id]));
        if (isset($section['profile'])) {
            $response->assertNotFound();
            $profiles[] = $id;
            foreach ($section['diagram']['rows'] as $row) {
                foreach ([$row, ...$row['cells']] as $cell) {
                    if (isset($cell['section'])) {
                        expect($sections)->toHaveKey($cell['section']);
                    }
                }
            }

            continue;
        }
        $response->assertOk()->assertHeader('Content-Type', 'image/webp');
        $image = imagecreatefromstring($response->streamedContent());
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store')
            ->and([imagesx($image), imagesy($image)])->toBe([1152, 812]);
        if ($id === 'texx') {
            expect(imagecolorat($image, 700, 596) & 0xFFFFFF)->toBeLessThan(0x040404)
                ->and(imagecolorat($image, 220, 180) & 0xFFFFFF)->toBeGreaterThan(0x040404);
        }
        foreach ($section['points'] as $point) {
            $seen[$point['site']] = true;
            expect($sections)->toHaveKey($point['next'])
                ->and($catalog['sites'][$point['site']]['url'])->toContain('&oldid=')
                ->and($point['labelX'] + $point['width'])->toBeLessThanOrEqual(1152)
                ->and($point['labelY'])->toBeBetween(1, 811);
        }
    }
    expect($profiles)->toBe(['tiefenplan', 'wilder-garten', 'deposito', 'tiefe', 'vergessen', 'tiefengrund', 'felsplan'])
        ->and(array_keys($seen))->toEqualCanonicalizing(array_keys($catalog['sites']));
});

test('New Mexico labels focus on local sites and the Texas border stays closed', function (): void {
    $fog = new MaddraxiversumFog(['new-mexico']);
    expect($fog->contains(31.779167, -106.478889))->toBeFalse()
        ->and($fog->regionAt(32.5345, -107.719))->toBe('new-mexico');
    $url = route('maddraxiversum.labels', 'ittalya');
    $this->actingAs($this->unlockedMapMember([]))->getJson($url)->assertOk()
        ->assertDontSee('New Mexico')->assertDontSee('Cookes Range');
    $levels = $this->actingAs($this->unlockedMapMember(['new-mexico']))->getJson($url)->assertOk()->json('levels');
    foreach (range(7, 12) as $zoom) {
        $names = collect($levels[$zoom])->keyBy('name');
        expect($names->has('New Mexico'))->toBe($zoom <= 9);
        if ($zoom >= 8) {
            expect($names['Staked Plains']['focus'])->toBe(['lat' => 34.9873, 'lon' => -103.3865, 'zoom' => 12]);
        }
    }
    expect(array_column($levels[12], 'name'))->toContain('Rio Grande', 'Iskatán', 'Cookes Range', 'Sandia Mountains');
});

test('MX 44 to 46 link the canyon, volcanic landscape and landing below Sipapu across country unlocks', function (): void {
    $url = route('maddraxiversum.journeys', 'ittalya');
    $result = $this->actingAs($this->unlockedMapMember(['new-mexico'], [2]))->getJson($url)->assertOk()
        ->assertDontSee('Amarillo')->assertDontSee('Lake Mead');
    $books = collect($result->json('books'))->keyBy('number');
    $legs = collect($result->json('legs'));
    $out = $legs->sole('title', 'Auf der Flucht vor den Piigs');
    $back = $legs->sole('title', 'Aus dem Tal der Treks');
    $flight = $legs->sole('book', 45);
    expect($out['mode'])->toBe('foot')
        ->and(array_last($out['path']))->toBe($books[44]['point'])
        ->and($back['path'])->toBe(array_reverse($out['path']))
        ->and($flight['path'][0])->toBe(array_last($back['path']))
        ->and($flight['path'])->toContain([34.865, -108.02])->not->toContain([35, -108.3])
        ->and($books[45]['point'])->toBe([32.5345, -107.719])
        ->and(array_last($flight['path']))->toBe([32.5225, -107.7109]);
    $world = collect(File::json(resource_path('maps/maddraxiversum/journeys.json'))['legs']);
    expect($world->sole('title', 'Absturz am Lake Mead')['path'][0])->toBe(array_last($flight['path']));
    $both = $this->actingAs($this->unlockedMapMember(['texx', 'new-mexico'], [2]))->getJson($url)->assertOk();
    $arrival = collect($both->json('legs'))->sole('title', 'Der eigene Gleiter');
    expect(array_last($arrival['path']))->toBe($out['path'][0]);
});
