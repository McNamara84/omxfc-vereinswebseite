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

test('Magadan costs 20 Baxx and grants all its sites and drawings without a journey purchase', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 20);
    $map = $this->actingAs($member)->get('/maddraxiversum')->assertOk();
    $this->assertRegionPlanLocked($map, 'magadan');
    /** @var list<array{country: string, title: string, cost: int}> $offers */
    $offers = $map->viewData('offers');
    expect(collect($offers)->sole('country', 'magadan'))->toMatchArray(['title' => 'Oblast Magadan', 'cost' => 20]);
    $image = route('maddraxiversum.magadan', ['ittalya', 'p1']);
    $drawing = route('maddraxiversum.region-plan-drawing', ['magadan', 'hohlweg']);
    $this->get($image)->assertForbidden();
    $this->get($drawing)->assertForbidden();
    expect(collect($this->mapPlaces())->where('planAtlas', 'magadan'))->toBeEmpty();

    $this->postJson(route('maddraxiversum.purchase', 'magadan'), ['cost' => 20])->assertCreated();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0)
        ->and(MaddraxiversumAccess::forUser($member)->cycles())->toBe([1]);
    $places = collect($this->mapPlaces())->where('planAtlas', 'magadan');
    expect($places->pluck('name')->all())->toEqualCanonicalizing([
        'Magadan', 'Fünffingerfelsen', 'Ankerplatz der WANJA', 'Uferweg am Ko’yma', 'Spitzer Felsen',
        'Hohlweg zur Festung', 'Namenlose Stadt', 'Quelle des Ko’yma', 'Hügelkette am Ko’yma',
    ]);
    $this->get($image)->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get($drawing)->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    $this->get(route('maddraxiversum.magadan', ['welt', 'p1']))->assertForbidden();
    $this->get(route('maddraxiversum.tschukotka', ['ittalya', 'festung']))->assertForbidden();
    $this->get(route('maddraxiversum.magadan', ['ittalya', 'hafen']))->assertNotFound();
    $levels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    expect(collect($levels)->collapse()->pluck('name')->all())->toContain('Oblast Magadan', 'Ko’yma')
        ->not->toContain('Tschukotka', 'Jakutien');
});

test('Magadan links all map views, the ten historic stations and the separate MX 141 account', function (): void {
    $this->actingAs($this->unlockedMapMember(['magadan']));
    $sections = $this->regionPlan('magadan')['sections'];
    expect($sections)->toHaveCount(45)
        ->and(collect($sections)->where('group', 'Karte')->pluck('zoom')->all())->toBe(range(4, 12))
        ->and(collect($sections)->where('group', 'Ko’yma')->pluck('zoom')->all())->toBe(range(7, 12))
        ->and(collect($sections)->where('group', 'Festung')->pluck('year')->all())->toBe(array_fill(0, 10, '2521'));
    $seen = [];
    foreach ($sections as $id => $section) {
        expect($sections)->toHaveKey($section['next']);
        foreach ($section['links'] ?? [] as $link) {
            expect($sections)->toHaveKey($link['target']);
        }
        expect($section['url'])->toStartWith('https://de.maddraxikon.com/')->toContain('&oldid=');
        if (isset($seen[$section['view']])) {
            continue;
        }
        $seen[$section['view']] = true;
        $response = $this->get(route('maddraxiversum.magadan', ['ittalya', $id]))->assertOk();
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
        if (isset($section['mapImage'])) {
            $content = $response->streamedContent();
            $size = getimagesizefromstring($content);
            $this->assertNotFalse($size);
            expect(array_slice($size, 0, 3))->toBe([1152, 812, IMAGETYPE_WEBP]);
            if ($section['view'] === 'z12') {
                // In beiden Buchten darf zwischen Land und freier See kein Nebelstreifen stehen.
                $image = imagecreatefromstring($content);
                $this->assertNotFalse($image);
                foreach ([[190, 627], [944, 532]] as [$x, $y]) {
                    $color = imagecolorsforindex($image, imagecolorat($image, $x, $y));
                    expect($color['blue'])->toBeGreaterThan($color['red']);
                }
            }
        }
    }
    expect($seen)->toHaveCount(19);
});

test('the northern leg of MX 73 closes the exact gap between Tschukotka and Jakutien', function (): void {
    $path = collect(File::json(resource_path('maps/maddraxiversum/journeys.json'))['legs'])->sole('book', 73)['path'];
    $neighbours = new MaddraxiversumFog(['tschukotka', 'jakutien']);
    $north = new MaddraxiversumFog(['magadan']);
    $parts = $neighbours->visiblePaths($path);
    // Die kurzen Passagen über freies Wasser an der Datumsgrenze bleiben auch ohne Land sichtbar.
    $water = (new MaddraxiversumFog)->visiblePaths($path);
    $visible = $north->visiblePaths($path);
    $middle = array_pop($visible);
    expect($parts)->toHaveCount(2)
        ->and($visible)->toBe($water)
        ->and($middle[0])->toBe(array_last($parts[0]))
        ->and(array_last($middle))->toBe($parts[1][0])
        ->and($north->contains(65.009, 151.995))->toBeFalse()
        ->and($north->contains(68.75, 161.329167))->toBeFalse()
        ->and((new MaddraxiversumFog(['tschukotka', 'magadan', 'jakutien']))->visiblePaths($path))->toBe([$path]);
});

test('Magadan has private terrain at every site and masks even the scaled parent blocks', function (): void {
    $root = resource_path('maps/maddraxiversum');
    $levels = File::json($root.'/magadan/coverage.json');
    foreach (File::json($root.'/places.json') as $place) {
        if ($place['region'] !== 'magadan') {
            continue;
        }
        foreach (range(7, 12) as $z) {
            $x = (int) floor(($place['lon'] + 180) * (1 << $z) / 360);
            $y = (int) floor((1 - asinh(tan(deg2rad($place['lat']))) / M_PI) * (1 << $z) / 2);
            $ranges = array_chunk($levels[$z][$y] ?? [], 2);
            $this->assertTrue(array_any($ranges, fn ($range) => $range[0] <= $x && $x <= $range[1]), "{$place['name']} Z{$z}");
        }
    }
    foreach ([[], ['magadan']] as $countries) {
        $this->actingAs($this->unlockedMapMember($countries));
        foreach ([[4, 60.18, 150.0], [5, 61.13, 152.0], [6, 62.22, 158.0], [12, 62.55, 154.0],
            [12, 62.52198, 151.9883], [12, 59.566667, 150.8]] as [$z, $lat, $lon]) {
            $x = (int) floor(($lon + 180) * (256 << $z) / 360);
            $y = (int) floor((1 - asinh(tan(deg2rad($lat))) / M_PI) * (256 << $z) / 2);
            $tile = $this->get("/maddraxiversum/karte/ittalya/{$z}/".intdiv($x, 256).'/'.intdiv($y, 256))->assertOk();
            $image = imagecreatefromstring($tile->streamedContent());
            $this->assertNotFalse($image);
            expect(imagecolorat($image, $x % 256, $y % 256) > 0)->toBe($countries !== []);
        }
    }
});
