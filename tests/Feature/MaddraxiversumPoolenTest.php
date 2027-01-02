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

test('one purchase for 30 Baxx opens Poolen independently of Doyzland and cycle four', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 30);
    $map = $this->actingAs($member)->get('/maddraxiversum')->assertOk();
    $this->assertRegionPlanLocked($map, 'poolen');
    /** @var list<array{country: string, title: string, cost: int}> $offers */
    $offers = $map->viewData('offers');
    expect(collect($offers)->sole('country', 'poolen'))->toMatchArray(['title' => 'Poolen', 'cost' => 30]);
    $this->get(route('maddraxiversum.poolen', ['ittalya', 'jonkathedral12']))->assertForbidden();
    $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->assertDontSee('Poolen');
    expect(collect($this->mapPlaces())->where('planAtlas', 'poolen'))->toBeEmpty();
    $base = new MaddraxiversumFog;
    expect($base->regionAt(54.65, 18.9))->toBe('sea')
        ->and($base->contains(54.350556, 18.652778))->toBeFalse()
        ->and($base->contains(53.404211, 14.550362))->toBeFalse();

    $purchase = route('maddraxiversum.purchase', 'poolen');
    $this->postJson($purchase, ['cost' => 20])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 30])->assertCreated();
    $this->postJson($purchase, ['cost' => 30])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0)
        ->and(MaddraxiversumAccess::forUser($member)->cycles())->toBe([1])
        ->and(collect($this->mapPlaces())->where('planAtlas', 'poolen'))->toHaveCount(31);
    $this->get(route('maddraxiversum.poolen', ['welt', 'jonkathedral12']))->assertForbidden();
    $this->get(route('maddraxiversum.poolen', ['ittalya', 'jonkathedral13']))->assertNotFound();
    $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()->assertDontSee('Wer explodiert, verliert!');
    $fog = new MaddraxiversumFog(['poolen']);
    expect($fog->regionAt(54.733333, 20.483333))->toBe('poolen') // Konrburg nach MX 91
        ->and($fog->contains(54.733333, 20.68))->toBeFalse()
        ->and($fog->contains(52.5186, 13.4083))->toBeFalse()
        ->and($fog->contains(50.735833, 15.739722))->toBeFalse();
});

test('all 31 Poolen locations have separate markers and a protected source at Z12', function (): void {
    $this->actingAs($this->unlockedMapMember(['poolen']));
    /** @var array<string, array{lat: float, lon: float, mapTopic: string, layouts: array<int, array{offset?: array{int, int}, fogAnchors: array}>, oldid: int}> $places */
    $places = collect($this->mapPlaces())->where('planAtlas', 'poolen')->keyBy('name')->all();
    expect(array_keys($places))->toEqualCanonicalizing([
        'Waarza', 'Jonkathedral', 'Königsschloss', 'Community Waarza', 'Dreifaltigkeitskirche', 'Weixelbrücke',
        'Weixel', 'Schloss Wilanow', 'Lomianki', 'Gdaans', 'Zum goldenen Anker', 'Festung', 'Wasserwerk',
        'Zeltstadt', 'Avarron', 'Kathal', 'Gdynia', 'Stcezetcin', 'Kathedrale', 'Oda', 'Konrburg', 'Deutsch-Eylau',
        'Gut von Traven', 'Posna', 'Breslaa', 'Lodsch', 'Kraka', 'Blin', 'Reezoow', 'Preeysi', 'Riesengebirge',
    ]);
    /** @var array<string, array{view: string, zoom: int, origin: array{int, int}, oldid: int, url: string}> $sections */
    $sections = $this->regionPlan('poolen')['sections'];
    expect($sections)->toHaveCount(102)
        ->and(array_unique(array_column($sections, 'view')))->toHaveCount(90)
        ->and(array_unique(array_column($sections, 'zoom')))->toEqualCanonicalizing(range(4, 12));
    $markers = [];
    foreach ($places as $name => $place) {
        $section = $sections[$place['mapTopic']];
        expect($section['zoom'])->toBe(12)
            ->and($section['oldid'])->toBe($place['oldid'])
            ->and($section['url'])->toStartWith('https://de.maddraxikon.com/index.php?title=');
        foreach ($place['layouts'] as $z => $layout) {
            expect($layout['fogAnchors'])->not->toBeEmpty();
            $world = 256 << $z;
            $x = ($place['lon'] + 180) * $world / 360;
            $y = (1 - asinh(tan(deg2rad($place['lat']))) / M_PI) * $world / 2;
            if ($z === 12) {
                expect($x - $section['origin'][0])->toBeBetween(0, 1152)
                    ->and($y - $section['origin'][1])->toBeBetween(0, 812);
            }
            [$dx, $dy] = $layout['offset'] ?? [0, 0];
            foreach ($markers[$z] ?? [] as $other => [$u, $v]) {
                $this->assertGreaterThanOrEqual(44, max(abs($x + $dx - $u), abs($y + $dy - $v)), "Z{$z} {$name} / {$other}");
            }
            $markers[$z][$name] = [$x + $dx, $y + $dy];
        }
    }
    foreach (array_unique(array_column($sections, 'view')) as $view) {
        $path = resource_path("maps/maddraxiversum/poolen/{$view}.webp");
        $this->assertSame([1152, 812, IMAGETYPE_WEBP], array_slice(getimagesize($path), 0, 3));
    }
    $image = $this->get(route('maddraxiversum.poolen', ['ittalya', 'jonkathedral12']))->assertOk()->assertHeader('Content-Type', 'image/webp');
    expect($image->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $this->assertSame([1152, 812, IMAGETYPE_WEBP], array_slice(getimagesizefromstring($image->streamedContent()), 0, 3));
});

test('MX 91 follows the GePe checkpoints and MX 93 leaves from its finish without revealing the next country', function (): void {
    $url = route('maddraxiversum.journeys', 'ittalya');
    $this->actingAs($this->unlockedMapMember(['doyzland'], [4]));
    $this->getJson($url)->assertOk()->assertDontSee('Wer explodiert, verliert!');
    $this->actingAs($this->unlockedMapMember(['poolen'], [4]));
    $response = $this->getJson($url)->assertOk()->assertDontSee('Ankunft in Beelinn');
    /** @var array<string, array{lat: float, lon: float}> $places */
    $places = collect($this->mapPlaces())->keyBy('name')->all();
    $checkpoints = array_map(fn (string $name): array => [$places[$name]['lat'], $places[$name]['lon']],
        ['Weixelbrücke', 'Königsschloss', 'Jonkathedral', 'Schloss Wilanow', 'Lomianki', 'Jonkathedral']);
    /** @var list<array{number: int, point: array{float, float}}> $books */
    $books = $response->json('books');
    expect(collect($books)->sole('number', 91)['point'])->toBe($checkpoints[2]);
    /** @var array{legs: list<array{book: int, path: list<array{float, float}>}>} $data */
    $data = File::json(resource_path('maps/maddraxiversum/journeys.json'));
    $legs = collect($data['legs']);
    $race = $legs->sole('book', 91)['path'];
    expect(array_values(array_filter($race, fn (array $point): bool => in_array($point, $checkpoints, true))))->toBe($checkpoints)
        ->and($legs->sole('book', 93)['path'][0])->toBe(array_last($race));
    $fog = new MaddraxiversumFog(['poolen']);
    /** @var list<array{path: list<array{float, float}>, estimated?: bool}> $visible */
    $visible = $response->json('legs');
    foreach ([91, 93] as $number) {
        $paths = $fog->visiblePaths($legs->sole('book', $number)['path']);
        expect($paths)->not->toBeEmpty();
        foreach ($paths as $path) {
            $part = collect($visible)->sole('path', $path);
            expect($part['estimated'] ?? false)->toBeTrue();
        }
    }
});
