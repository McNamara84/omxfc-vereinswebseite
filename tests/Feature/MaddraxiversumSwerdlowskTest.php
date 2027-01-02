<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\MaddraxiversumAccess;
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

test('10 Baxx unlock only Swerdlowsk and its four places without a neighbouring region or cycle four', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 10);
    $map = $this->actingAs($member)->get('/karten/erde')->assertOk();
    $this->assertRegionPlanLocked($map, 'swerdlowsk');
    /** @var list<array{country: string, title: string, cost: int}> $offers */
    $offers = $map->viewData('offers');
    expect(collect($offers)->sole('country', 'swerdlowsk'))->toMatchArray(['title' => 'Oblast Swerdlowsk', 'cost' => 10]);
    $this->get(route('karten.erde.swerdlowsk', ['ittalya', 'pass12']))->assertForbidden();
    $labels = route('karten.erde.labels', 'ittalya');
    $this->getJson($labels)->assertOk()->assertDontSee('Swerdlowsk');
    expect(collect($this->mapPlaces())->where('planAtlas', 'swerdlowsk'))->toBeEmpty();

    $purchase = route('karten.erde.purchase', 'swerdlowsk');
    $this->postJson($purchase, ['cost' => 5])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 10])->assertCreated();
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $places = collect($this->mapPlaces());
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0)
        ->and(MaddraxiversumAccess::forUser($member)->cycles())->toBe([1])
        ->and($places->whereIn('planAtlas', ['perm', 'tjumen']))->toBeEmpty()
        ->and($places->where('planAtlas', 'swerdlowsk')->pluck('name')->all())
        ->toEqualCanonicalizing(['Ural', 'Tura-Pass', 'Osthang', 'Außenposten']);
    $this->getJson($labels)->assertOk()->assertSee('Swerdlowsk');
    $this->get(route('karten.erde.swerdlowsk', ['welt', 'pass12']))->assertForbidden();
    $this->get(route('karten.erde.swerdlowsk', ['ittalya', 'pass13']))->assertNotFound();
    $this->getJson(route('karten.erde.journeys', 'ittalya'))->assertOk()->assertDontSee('Tura-Pass');
});

test('the pass and the outpost share a location but retain separate markers and sources through Z12', function (): void {
    $this->actingAs($this->unlockedMapMember(['swerdlowsk']));
    /** @var array<string, array{lat: float, lon: float, minZoom: int, mapTopic: string, oldid: int, layouts: array<int, array{offset?: array{int, int}, fogAnchors: array}>}> $places */
    $places = collect($this->mapPlaces())->where('planAtlas', 'swerdlowsk')->keyBy('name')->all();
    expect($places['Ural'])->toMatchArray(['lat' => 60, 'lon' => 59.5, 'minZoom' => 6])
        ->and($places['Tura-Pass'])->toMatchArray(['lat' => 58.8, 'lon' => 59.3, 'minZoom' => 6, 'estimateKm' => 80, 'estimateZoom' => [6, 8]])
        ->and($places['Außenposten'])->toMatchArray(['lat' => 58.8, 'lon' => 59.3, 'minZoom' => 8, 'type' => 'history'])
        ->and($places['Osthang'])->toMatchArray(['minZoom' => 7]);
    /** @var array<string, array{view: string, zoom: int, origin: array{int, int}, oldid: int, url: string}> $sections */
    $sections = $this->regionPlan('swerdlowsk')['sections'];
    expect($sections)->toHaveCount(21)
        ->and($sections['ural11']['url'])->toEndWith('title=Ural')
        ->and($sections['post11']['url'])->toEndWith('title=Nikati_Rostow');
    foreach ($places as $name => $place) {
        $section = $sections[$place['mapTopic']];
        expect($section['zoom'])->toBe(12)->and($section['oldid'])->toBe($place['oldid'])
            ->and(array_keys($place['layouts']))->toBe(range($place['minZoom'], 12));
        [$x, $y] = $section['origin'];
        $world = 256 << 12;
        expect(($place['lon'] + 180) * $world / 360 - $x)->toBeBetween(575, 577)
            ->and((1 - asinh(tan(deg2rad($place['lat']))) / M_PI) * $world / 2 - $y)->toBeBetween(405, 407);
        foreach ($place['layouts'] as $z => $layout) {
            $this->assertNotEmpty($layout['fogAnchors'], "{$name} Z{$z}");
            if ($name === 'Außenposten') {
                expect($layout['offset'])->toBe($z === 8 ? [146, 81] : [118, 98]);
            }
        }
    }
    foreach (range(9, 12) as $zoom) {
        expect($sections["post{$zoom}"]['view'])->toBe($sections["pass{$zoom}"]['view'])
            ->and($sections["post{$zoom}"]['oldid'])->not->toBe($sections["pass{$zoom}"]['oldid']);
    }
    $views = [];
    foreach ($sections as $id => $section) {
        expect($section['url'])->toStartWith('https://de.maddraxikon.com/index.php?title=')
            ->and($section['oldid'])->toBeGreaterThan(0);
        if (isset($views[$section['view']])) {
            continue;
        }
        $views[$section['view']] = $section['zoom'];
        $image = $this->get(route('karten.erde.swerdlowsk', ['ittalya', $id]))->assertOk()->assertHeader('Content-Type', 'image/webp');
        expect($image->headers->get('Cache-Control'))->toContain('private', 'no-store');
        $this->assertSame([1152, 812, IMAGETYPE_WEBP], array_slice(getimagesizefromstring($image->streamedContent()), 0, 3));
    }
    expect($views)->toHaveCount(17)->and(array_unique(array_values($views)))->toEqualCanonicalizing(range(4, 12));
});

test('the estimated MX 86 leg crosses the Tura pass once and hides the novel marker until Perm is unlocked', function (): void {
    $url = route('karten.erde.journeys', 'ittalya');
    $this->actingAs($this->unlockedMapMember(['swerdlowsk'], [4]));
    $response = $this->getJson($url)->assertOk()->assertDontSee('Die Bunkerliga');
    /** @var array{lat: float, lon: float} $pass */
    $pass = collect($this->mapPlaces())->sole('name', 'Tura-Pass');
    $point = [$pass['lat'], $pass['lon']];
    /** @var array{legs: list<array{book: int, path: list<array{float, float}>}>} $data */
    $data = File::json(resource_path('maps/maddraxiversum/journeys.json'));
    $path = collect($data['legs'])->sole('book', 86)['path'];
    expect(array_slice($path, -3))->toBe([$point, [58.010455, 56.229443], [58.3, 55.7]]);
    $fog = new MaddraxiversumFog(['swerdlowsk']);
    $paths = $fog->visiblePaths($path);
    /** @var list<array{path: list<array{float, float}>, estimated?: bool}> $visible */
    $visible = $response->json('legs');
    $crossing = collect($visible)->sole(fn (array $leg): bool => in_array($point, $leg['path'], true));
    expect($paths)->toContain($crossing['path'])
        ->and($crossing['estimated'])->toBeTrue()
        ->and($crossing)->not->toHaveKeys(['book', 'title', 'place'])
        ->and($crossing['path'])->not->toContain($path[0], $path[count($path) - 1]);

    $this->actingAs($this->unlockedMapMember(['swerdlowsk', 'perm'], [4]));
    $this->getJson($url)->assertOk()->assertSee('Die Bunkerliga');
});
