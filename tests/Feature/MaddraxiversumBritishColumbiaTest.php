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

test('British Columbia costs 20 Baxx and grants three locations independently of Washington and the Expedition', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 20);
    $this->actingAs($member);
    $map = $this->get('/maddraxiversum')->assertOk()->assertDontSee('data-atlas="britisch-kolumbien"', false);
    /** @var list<array{country: string, title: string, cost: int}> $offers */
    $offers = $map->viewData('offers');
    expect(collect($offers)->sole('country', 'britisch-kolumbien'))
        ->toMatchArray(['title' => 'Britisch-Kolumbien', 'cost' => 20]);
    $plan = route('maddraxiversum.britisch-kolumbien', ['ittalya', 'plan']);
    $this->get($plan)->assertForbidden();
    $this->get(route('maddraxiversum.britisch-kolumbien', ['ittalya', 'turm']))->assertForbidden();
    $purchase = route('maddraxiversum.purchase', 'britisch-kolumbien');
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 20])->assertCreated()->assertExactJson(['cost' => 20]);
    $this->postJson($purchase, ['cost' => 20])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $map = $this->get('/maddraxiversum')->assertOk()->assertSee('data-atlas="britisch-kolumbien"', false);
    /** @var list<array{name: string, minZoom: int, planAtlas?: string, cityPlan?: string}> $allPlaces */
    $allPlaces = $map->viewData('places');
    $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()
        ->assertDontSee('Wenkuuwa')->assertDontSee('Felseninsel');
    $places = collect($allPlaces)->where('planAtlas', 'britisch-kolumbien');
    expect($places->pluck('minZoom', 'name')->all())->toBe(['Wenkuuwa' => 6, 'Merril Building' => 12, 'Felseninsel' => 6])
        ->and($places->pluck('cityPlan')->all())->toBe(['plan', 'turm', 'felsen'])
        ->and(array_column($allPlaces, 'name'))->not->toContain('Sjettle', 'Pootland', 'Juneau', 'Skagway');
    $this->get($plan)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get(route('maddraxiversum.britisch-kolumbien', ['welt', 'plan']))->assertForbidden();
    $this->get(route('maddraxiversum.washington', ['ittalya', 'stadtplan']))->assertForbidden();
    /** @var array<int, list<array{name: string, focus?: array<string, int|float>}>> $labels */
    $labels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    expect(array_column($labels[8], 'name'))->toContain('Vancouver Island')
        ->and(array_column($labels[12], 'name'))->toContain('Vancouver Island', 'Königin-Charlotte-Inseln');
    foreach ([6, 7, 8] as $zoom) {
        $label = collect($labels[$zoom])->sole('name', 'British Columbia');
        expect($label['focus'] ?? null)
            ->toBe(['lat' => 49.260872, 'lon' => -123.113952, 'zoom' => $zoom === 6 ? 8 : 12]);
    }
});

test('British Columbia links the historical sections without exposing locked routes or Alaskan labels', function (): void {
    $this->actingAs($this->unlockedMapMember(['washington'], [3]));
    $url = route('maddraxiversum.britisch-kolumbien', ['ittalya', 'landung']);
    $this->get($url)->assertForbidden();
    foreach ([[], [3]] as $cycles) {
        $this->actingAs($this->unlockedMapMember(['britisch-kolumbien'], $cycles));
        /**
         * @var array{sites: array<string, mixed>, sections: array<string, array{
         *     year: string, url: string, diagramImage?: string, mapImage?: string, next: string, nextSite?: string,
         *     points: list<array{site: string, next: string, nextSite?: string, direction: string, labelX: int, width: int}>
         * }>} $atlas
         */
        $atlas = $this->get('/maddraxiversum')->assertOk()->viewData('britischKolumbien');
        $sections = $atlas['sections'];
        expect($sections)->toHaveCount($cycles ? 59 : 35)
            ->and(array_column($sections, 'worldLabels'))->toBeEmpty()
            ->and(isset($atlas['sites']['seepunkt']))->toBe((bool) $cycles)
            ->and($sections['passheute']['year'])->toBe('2556')
            ->and($sections['linheute']['year'])->toBe('2556')
            ->and(isset($sections['neu']))->toBe((bool) $cycles);
        foreach (['plan' => 4, 'turm' => 8, 'bahn' => 7, 'buch' => 7, 'fels' => 4, 'trug' => 3] as $id => $count) {
            expect(array_column($sections[$id]['points'], 'pinNumber'))->toBe(range(1, $count))
                ->and($sections[$id]['year'])->toBe('2518');
            $this->get(route('maddraxiversum.britisch-kolumbien', ['ittalya', $id]))->assertOk()->assertHeader('Content-Type', 'image/webp');
        }
        foreach ($sections as $section) {
            $image = $section['diagramImage'] ?? $section['mapImage'] ?? null;
            $this->assertIsString($image);
            $file = resource_path("maps/maddraxiversum/britisch-kolumbien/{$image}.webp");
            $size = getimagesize($file);
            $this->assertNotFalse($size, $file);
            $this->assertSame([1152, 812, IMAGETYPE_WEBP], array_slice($size, 0, 3));
            expect($section['url'])->toStartWith('https://de.maddraxikon.com/')->toContain('&oldid=');
            foreach ([$section, ...$section['points']] as $link) {
                expect($sections)->toHaveKey($link['next']);
                if (isset($link['nextSite'])) {
                    expect(array_column($sections[$link['next']]['points'], 'site'))->toContain($link['nextSite']);
                }
                if (isset($link['site'])) {
                    expect($atlas['sites'])->toHaveKey($link['site'])
                        ->and($link['direction'])->not->toBeEmpty()
                        ->and($link['labelX'])->toBeGreaterThan(0)
                        ->and($link['labelX'] + $link['width'])->toBeLessThan(1152);
                }
            }
        }
        if (! $cycles) {
            $this->get($url)->assertNotFound();
            $this->get(route('maddraxiversum.britisch-kolumbien', ['ittalya', 'getrennt']))->assertNotFound();
        }
    }
    $result = $this->get($url)->assertOk();
    expect($result->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $image = imagecreatefromstring($result->streamedContent());
    $this->assertNotFalse($image);
    expect([imagesx($image), imagesy($image)])->toBe([1152, 812]);
});

test('the rock belongs to British Columbia while the Pacific approach stays open', function (): void {
    $sea = new MaddraxiversumFog;
    $province = new MaddraxiversumFog(['britisch-kolumbien']);
    foreach ([[49.260872, -123.113952], [49.2875, -123.116944], [52.759256, -131.5769],
        [49.5929495, -125.702557], [59.78694, -135.09156]] as $point) {
        expect($sea->contains(...$point))->toBeFalse()
            ->and($province->regionAt(...$point))->toBe('britisch-kolumbien');
    }
    foreach ([[52.5, -130.5], [52.76, -131.557], [49.45, -123.926]] as $point) {
        expect($sea->regionAt(...$point))->toBe('sea')
            ->and($province->contains(...$point))->toBeTrue();
    }
    // Burrard Inlet and the water by the peninsula must not have a seam in the fog.
    foreach ([[49.303, -123.114], [49.274, -123.242], [49.314, -123.131]] as $point) {
        expect($province->contains(...$point))->toBeTrue();
    }
    foreach ([[47.606111, -122.331944], [59.458333, -135.313889], [60.72, -135.06], [53.5461, -113.4938]] as $point) {
        expect($province->contains(...$point))->toBeFalse();
    }
});

test('MX 61 and 63 to 65 link the straits, eastern landing, Chilkoot Pass and lake chain', function (): void {
    /**
     * @var array{
     *     books: list<array{number: int, point: array{float, float}}>,
     *     legs: list<array{book: int, mode: string, estimated?: bool, path: list<array{float, float}>}>
     * } $data
     */
    $data = File::json(resource_path('maps/maddraxiversum/journeys.json'));
    $books = array_column($data['books'], 'point', 'number');
    $legs = collect($data['legs'])->whereIn('book', [61, 63, 64, 65])->where('mode', 'land')->unique('book');
    expect($legs)->toHaveCount(4);
    foreach ($legs as $leg) {
        expect($leg['estimated'] ?? false)->toBeTrue();
    }
    $paths = array_column($legs->all(), 'path', 'book');
    expect(array_last($paths[61]))->toBe($books[61])
        ->and($paths[63][0])->toBe($books[61])
        ->and($books[63])->toBe([52.759256, -131.5769])
        ->and($paths[63])->toContain([49.459645, -124.043198], [52.76, -131.557])
        ->and(array_last($paths[63]))->toBe([52.75773, -131.56891])
        ->and($paths[64][0])->toBe(array_last($paths[63]))
        ->and(array_last($paths[64]))->toBe($books[64])
        ->and($paths[65][0])->toBe($books[64])
        ->and($paths[65])->toContain([59.449962, -135.319977], [59.692352, -135.239639], [59.783706, -135.09407], [59.846539, -135.00206])
        ->and($paths[65])->not->toContain([59.8, -135])
        ->and(array_last($paths[65]))->toBe([60.006195, -135.004807]);
    $url = route('maddraxiversum.journeys', 'ittalya');
    $this->actingAs($this->unlockedMapMember(['washington'], [3]))->getJson($url)
        ->assertOk()->assertDontSee('Wenkuuwa')->assertDontSee('Felseninsel');
    $json = $this->actingAs($this->unlockedMapMember(['britisch-kolumbien'], [3]))->getJson($url)
        ->assertOk()->assertDontSee('Sjettle')->assertDontSee('Pootland')->assertDontSee('Missionsstation');
    /** @var list<array{number: int, place: string}> $visible */
    $visible = $json->json('books');
    expect(collect($visible)->whereBetween('number', [61, 65])->pluck('place')->all())
        ->toBe(['Wenkuuwa', 'Felseninsel']);
});
