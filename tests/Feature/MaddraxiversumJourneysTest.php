<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\MaddraxiversumAccess;
use App\Support\MaddraxiversumFog;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Tests\Support\MaddraxiversumPlacesCache;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    MaddraxiversumPlacesCache::reuse();
    Config::set('app.testing_minimal_layout', true);
});

test('journeys cover four cycles without inventing journeys for side stories', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->grantJourneyCycles($admin);
    $world = $this->actingAs($admin)->getJson(route('maddraxiversum.journeys', 'welt'))->assertOk();
    $world->assertJsonMissingPath('fogDescriptions')
        ->assertJsonPath('books.37.sub', 'Wiedersehen in Waashton');
    expect($world->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $books = $world->json('books');
    $legs = $world->json('legs');
    expect(array_column($books, 'number'))->toBe(range(1, 99))
        ->and(array_column(array_filter($world->json('cycles'), fn ($cycle) => $cycle['available']), 'name'))
        ->toBe(['Euree', 'Meeraka', 'Expedition', 'Kratersee'])
        ->and(array_column($legs, 'mode'))->toContain('foot', 'ride', 'land', 'rail', 'air', 'sea', 'sub')
        ->and(array_column($legs, 'book'))->not->toContain(34, 35, 43, 52, 55, 56, 62, 71, 74, 76, 80, 87, 90, 92, 94)
        ->and($books[22]['point'])->toBe([46, -28])
        ->and($books[29]['point'])->toBe($books[37]['point']);
    foreach ($legs as $leg) {
        expect($leg['cycle'])->toBe($books[$leg['book'] - 1]['cycle'])
            ->and(count($leg['path']))->toBeGreaterThan(1);
    }
});

test('each traveller has a connected network within each cycle without a ground leg for the orbital flight', function (): void {
    $legs = File::json(resource_path('maps/maddraxiversum/journeys.json'))['legs'];

    // Zuerst verlassen sie die Enklave Richtung Canaral. Nach dem Raumflug
    // schließt die Rückreise aus Texx wieder an derselben Enklave an.
    $flight = collect($legs)->sole('book', 50);
    $return = collect($legs)->sole('book', 53);
    expect(array_column($legs, 'book'))->not->toContain(51)
        ->and($flight['path'][0])->toBe(array_last($return['path']))
        ->and(array_last($flight['path']))->not->toBe($return['path'][0]);

    foreach (['matt', 'aruula'] as $figure) {
        foreach (range(1, 4) as $cycle) {
            $tracks = [];
            foreach ($legs as $index => $leg) {
                if ($leg['cycle'] !== $cycle || ! in_array($leg['who'], [$figure, 'both'], true)) {
                    continue;
                }

                // Abstecher können in der Mitte einer bereits gezeichneten Etappe ansetzen.
                $points = array_fill_keys(array_map(static fn (array $p) => implode(',', $p), $leg['path']), true);
                foreach ($tracks as $key => $track) {
                    if (array_intersect_key($points, $track)) {
                        $points += $track;
                        unset($tracks[$key]);
                    }
                }
                $tracks[$index] = $points;
            }
            $titles = array_column(array_intersect_key($legs, $tracks), 'title');
            $this->assertCount(1, $tracks, $figure.' / '.$cycle.' / '.implode(', ', $titles));
        }
    }
});

test('successive cycles share their transfer points for both travellers', function (): void {
    $legs = collect(File::json(resource_path('maps/maddraxiversum/journeys.json'))['legs']);
    foreach (['matt', 'aruula'] as $figure) {
        $journey = $legs->whereIn('who', [$figure, 'both']);
        foreach (range(1, 3) as $cycle) {
            $end = $journey->where('cycle', $cycle)->last();
            $start = $journey->firstWhere('cycle', $cycle + 1);
            expect(array_last($end['path']))->toBe($start['path'][0]);
        }
    }
});

test('the Kratersee route follows the two coastal estimates and links the caves to the railway', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->grantJourneyCycles($admin);
    $world = $this->actingAs($admin)->getJson(route('maddraxiversum.journeys', 'welt'))->assertOk();
    $books = array_column($world->json('books'), null, 'number');
    $legs = collect($world->json('legs'))->whereIn('cycle', [3, 4]);
    $taiga = $legs->sole('book', 84);
    expect($legs)->toHaveCount(64)
        ->and($books[51]['point'])->toBeNull()
        ->and($books[75]['point'])->toBe([63.3, 132.7])
        ->and($books[79]['point'])->toBe([62, 129.7])
        ->and($books[82]['point'])->toBe([57.5, 120])
        ->and($books[83]['point'])->toBe([61.7, 129.5])
        ->and($books[84]['point'])->toBeNull()
        ->and($taiga['estimated'])->toBeTrue()
        ->and($taiga['path'][0])->toBe($books[83]['point'])
        ->and(array_last($taiga['path']))->toBe($legs->sole('book', 85)['path'][0])
        ->and(max(array_column($taiga['path'], 0)))->toBeGreaterThan(67);
});

test('fog omits unlocated novels and keeps the crossing of the date line out of the Atlantic', function (): void {
    $this->actingAs($this->unlockedMapMember([], [3, 4]));
    $response = $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()
        ->assertDontSee('Ruland')->assertDontSee('Jakutsk')->assertDontSee('Waashton')
        ->assertDontSee('Amarillo')->assertDontSee('Sibirische Taiga')->assertDontSee('Mont Reyy');

    $books = collect($response->json('books'))->whereIn('cycle', [3, 4]);
    expect($books->pluck('number')->all())->toBe([58, 59, 82, 98]);
    $response->assertDontSee('Leeds')->assertDontSee('Amerdaam');
    $member = $this->unlockedMapMember(null, [2, 3, 4]);
    $this->grantMapSearch($member);
    $more = $this->actingAs($member)->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk();
    expect(collect($more->json('books'))->where('cycle', 1)->pluck('number')->all())->toBe(range(1, 24))
        ->and(collect($more->json('books'))->whereIn('cycle', [3, 4])->pluck('number')->all())
        ->toBe([50, 52, 53, 54, 57, 58, 59, 60, 61, 63, 64, 65, 66, 67, 68, 69, 70, 72, 73, 74, 75, 79, 82, 83, 85, 86, 91, 93, 95, 97, 98, 99]);
    $map = $this->get('/maddraxiversum')->assertOk()->assertDontSee('data-country-offers')->assertDontSee('data-country-dialog');
    expect($this->mapPlaces())->toHaveCount(565)->and($map->viewData('offers'))->toBe([]);
    $bering = [];
    foreach (collect($response->json('legs'))->where('cycle', 3) as $leg) {
        expect($leg)->not->toHaveKey('book');
        if (max(array_column($leg['path'], 0)) > 60) {
            foreach ($leg['path'] as [$lat, $lon]) {
                expect($lat)->toBeGreaterThan(60)->and(abs($lon))->toBeGreaterThan(160);
                $bering[] = $lon;
            }
        }
    }
    expect($bering)->not->toBeEmpty();
    $fog = new MaddraxiversumFog;
    $crossing = [[61, 179], [61, -179]];
    expect($fog->visiblePaths($crossing))->toBe([$crossing])
        ->and($fog->visiblePaths(array_reverse($crossing)))->toBe([array_reverse($crossing)])
        ->and($fog->visiblePaths([[48, 179], [48, -179]]))->toBe([[[48, 179], [48, -179]]])
        // Auf Höhe der Aleuten schneidet der Weg vor der Datumsgrenze eine Insel.
        ->and($fog->visiblePaths([[52, 179], [52, -179]]))->toHaveCount(2)
        ->and($fog->visiblePaths([[83, 179], [83, -179]]))->toBe([[[83, 179], [83, -179]]]);
});

test('fog filters journeys and the novel list before sharing the catalogue', function (): void {
    $this->actingAs($this->unlockedMapMember([], [2, 3, 4]));
    $url = route('maddraxiversum.journeys', 'ittalya');
    $route = $this->getJson($url.'?nebel=aus')->assertOk()->assertDontSee('Las Vegas')->assertDontSee('Amarillo')
        ->assertDontSee('Waashton')->assertDontSee('Kennedy Center')->assertJsonMissingPath('fogDescriptions');
    $books = array_column($route->json('books'), null, 'number');
    foreach ([32, 33] as $number) {
        expect($books[$number]['body'])->not->toBeEmpty();
    }
    $route->assertDontSee('Caalaj')->assertDontSee('Plymeth')->assertDontSee('Amerdaam');
    expect(array_keys($books))->toBe([1, 2, 3, 4, 5, 16, 23, 32, 33, 58, 59, 82, 98])
        ->and($route->headers->get('Cache-Control'))->toContain('private', 'no-store')
        ->and(array_column($route->json('books'), 'number'))->not->toContain(21, 22, 24, 35, 38, 42, 46, 49);
    $hits = 0;
    Event::listen(CacheHit::class, static function (CacheHit $event) use (&$hits): void {
        if (str_starts_with($event->key, 'maddraxiversum.journeys.fog.')) {
            $hits++;
        }
    });
    $this->actingAs($this->unlockedMapMember([], [2, 3, 4]))->getJson($url)->assertExactJson($route->json());
    expect($hits)->toBe(1);
});

test('the MX 14 bunker stage crosses the shared Doyzland and Beljeq border intact', function (): void {
    $this->actingAs($this->unlockedMapMember(['fraace', 'doyzland', 'beljeq']));
    $legs = $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()->json('legs');
    $stage = collect($legs)->sole('title', 'Zu Fuß zum Bunker');
    expect($stage['book'])->toBe(14)
        ->and($stage['body'])->not->toBeEmpty()
        ->and($stage['path'])->toBe([[50.775, 6.083], [50.7, 5.95]]);
});

test('the shared MX 16 ride skirts the North Sea inlets and meets the walk to the Euro Tunnel at Caalaj', function (): void {
    $url = route('maddraxiversum.journeys', 'ittalya');
    $this->actingAs($this->unlockedMapMember(['beljeq']))->getJson($url)->assertOk()
        ->assertDontSee('Caalaj')->assertDontSee('Auf dem Frekkeuscher');

    $this->actingAs($this->unlockedMapMember(['beljeq', 'fraace', 'britana']));
    $catalogue = $this->getJson($url)->assertOk()->json();
    $stages = collect($catalogue['legs'])->where('book', 16);
    $ride = $stages->sole('mode', 'ride');
    $walk = $stages->sole('mode', 'foot');
    $rail = $stages->sole('mode', 'rail');
    $caalaj = collect(File::json(resource_path('maps/maddraxiversum/places.json')))->sole('name', 'Caalaj');

    expect($ride['who'])->toBe('both')
        ->and($ride['path'][0])->toBe(collect($catalogue['books'])->sole('number', 15)['point'])
        ->and(array_last($ride['path']))->toBe([$caalaj['lat'], $caalaj['lon']])
        ->and($walk['path'][0])->toBe(array_last($ride['path']))
        ->and(array_last($walk['path']))->toBe($rail['path'][0]);

    // Die Küstenmaske erfasst die schmale Landzunge von Caalaj nur teilweise.
    // Östlich der Stadt darf auch zwischen den Wegpunkten kein Ritt auf offener See liegen.
    foreach ((new MaddraxiversumFog)->visiblePaths($ride['path']) as $part) {
        expect(max(array_column($part, 1)))->toBeLessThan($caalaj['lon']);
    }
});

test('the MX 20 slave caravan stays on land past the coastal cave all the way to Plymeth', function (): void {
    $this->actingAs($this->unlockedMapMember(['britana']));
    $catalogue = $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()->json();
    $books = array_column($catalogue['books'], null, 'number');
    $stage = collect($catalogue['legs'])->sole('book', 20);
    $path = $stage['path'];
    [$lat, $lon] = $books[20]['point'];
    $sea = new MaddraxiversumFog;

    expect($stage)->toMatchArray(['cycle' => 1, 'who' => 'both', 'mode' => 'foot'])
        ->and($path[0])->toBe($books[19]['point'])
        ->and($path)->toContain($books[20]['point'])
        ->and(array_last($path))->toBe($books[21]['point'])
        // Auch zwischen den Wegpunkten darf kein Stück des Fußwegs im freien Meer liegen.
        ->and($sea->visiblePaths($path))->toBe([])
        // Die Höhle liegt am Ufer der Bucht. Knapp 220 m nördlich liegt bereits Wasser.
        ->and($sea->contains($lat, $lon))->toBeFalse()
        ->and($sea->contains($lat + 0.002, $lon))->toBeTrue();
});

test('MX 32 and 33 reach the shelf by water through the mouth of Chesapeake Bay', function (): void {
    $url = route('maddraxiversum.journeys', 'ittalya');
    $this->actingAs($this->unlockedMapMember([], [2]));
    $open = $this->getJson($url)->assertOk()->assertDontSee('Waashton')->json();
    $books = array_column($open['books'], null, 'number');
    $dive = collect($open['legs'])->sole('title', 'Unter Wasser zur KIEW');
    $path = $dive['path'];
    $drytor = array_search($books[33]['point'], $path, true);

    expect($dive['mode'])->toBe('sub')
        ->and($path[0])->toBe($books[32]['point'])
        ->and($drytor)->toBeInt()->toBeGreaterThan(1)->toBeLessThan(count($path) - 2)
        ->and(array_last($path))->toBe([39, -72.9])
        ->and((new MaddraxiversumFog)->visiblePaths($path))->toBe([$path]);

    $this->actingAs($this->unlockedMapMember(['district-of-columbia'], [2]));
    $legs = collect($this->getJson($url)->assertOk()->json('legs'));
    $out = $legs->sole('title', 'Man’tan');
    $back = $legs->sole('title', 'Zurück in Waashton');
    expect($out['mode'])->toBe('sub')
        ->and(array_last($out['path']))->toBe($path[0])
        ->and($back['mode'])->toBe('mixed')
        ->and($back['path'][0])->toBe(array_last($path));

    foreach ([$out, $back] as $leg) {
        // Der direkte Weg würde die Halbinsel zwischen Bucht und Alanta-See schneiden.
        expect(array_any($leg['path'], fn ($p) => $p[0] < 37.1 && $p[1] > -76.2 && $p[1] < -75.5))->toBeTrue();
    }
});

test('both 3-MAT journeys stay inland and meet the hike to the raft in Floydaa', function (): void {
    $states = ['district-of-columbia', 'virginia', 'north-carolina', 'south-carolina', 'georgia', 'floydaa'];
    $this->actingAs($this->unlockedMapMember($states, [2]));
    $data = $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()->json();
    $books = array_column($data['books'], null, 'number');
    $legs = collect($data['legs']);
    $out = $legs->sole('place', 'Waashton → Floydaa')['path'];
    $back = $legs->sole('place', 'Floydaa → Waashton')['path'];
    $walk = $legs->sole('title', 'Durch den Sumpf')['path'];
    $raft = $legs->sole('title', 'Mit dem Floß zur Insel')['path'];
    $sea = new MaddraxiversumFog;

    expect($out[0])->toBe($books[30]['point'])
        ->and(array_last($out))->toBe($walk[0])
        ->and($back[0])->toBe($walk[0])
        ->and($back)->toContain([38.89224, -77.0594])
        ->and(array_last($back))->toBe($books[37]['point'])
        ->and(array_last($walk))->toBe($raft[0])
        ->and($sea->visiblePaths($raft))->toBe([$raft]);

    // Auch zwischen den Stützpunkten sind nur kurze Gewässerquerungen plausibel.
    foreach ([$out, $back, $walk] as $path) {
        foreach ($sea->visiblePaths($path) as $crossing) {
            $km = 0;
            for ($i = 1; $i < count($crossing); $i++) {
                [$lat, $lon] = $crossing[$i - 1];
                [$nextLat, $nextLon] = $crossing[$i];
                $km += 111.32 * hypot($nextLat - $lat, ($nextLon - $lon) * cos(deg2rad($lat)));
            }
            $this->assertLessThan(0.5, $km, json_encode($crossing, JSON_THROW_ON_ERROR));
        }
    }
});

test('changing a journey or a fog polygon invalidates the filtered journeys and suppresses partial reports', function (): void {
    $this->actingAs($this->actingMember('Ehrenmitglied'));
    $url = route('maddraxiversum.journeys', 'ittalya');
    $data = '{"cycles":[{"available":true}],"books":[{"number":1,"cycle":1,"point":[0,-150],"region":"sea"}],"legs":[{"book":1,"cycle":1,"who":"both","mode":"air","title":"Flug","path":[[0,-150],[0,-149]]}]}';
    $updated = str_replace('Flug', 'Reise', $data);
    $polygon = '{"test":[[-152,-2],[-148,-2],[-148,2],[-152,2]]}';
    $files = File::partialMock();
    $files->shouldReceive('get')->with(resource_path('maps/maddraxiversum/journeys.json'))
        ->andReturn($data, $updated, $updated);
    $files->shouldReceive('get')->with(resource_path('maps/maddraxiversum/pazifa.json'))
        ->andReturn($polygon, $polygon, str_replace('-148', '-149.5', $polygon));

    $this->getJson($url)->assertOk()->assertJsonPath('legs.0.title', 'Flug');
    $this->getJson($url)->assertOk()->assertJsonPath('legs.0.title', 'Reise');
    $this->getJson($url)->assertOk()->assertJsonMissingPath('legs.0.title')
        ->assertJsonMissingPath('legs.0.book')->assertJsonPath('legs.0.path.1.1', -149.5);
});

test('journeys split at gaps in the fog and preserve continuous stretches across overlapping regions', function (): void {
    $files = File::partialMock();
    $files->shouldReceive('get')->with(resource_path('maps/maddraxiversum/pazifa.json'))
        ->andReturn('{"west":[[-160,-2],[-150,-2],[-150,2],[-160,2]],"east":[[-145,-2],[-140,-2],[-140,2],[-145,2]],"overlap":[[-142,-2],[-138,-2],[-138,2],[-142,2]]}');
    $fog = new MaddraxiversumFog;
    expect($fog->visiblePaths([[0, -155], [0, -144], [0, -139]]))
        ->toEqual([[[0, -155], [0, -150]], [[0, -145], [0, -144], [0, -139]]])
        ->and($fog->visiblePaths([[0, -170], [0, -148]]))->toEqual([[[0, -160], [0, -150]]])
        ->and($fog->visiblePaths([[0, -148], [0, -147]]))->toBe([]);
});

test('a fully unlocked map leaves most of the production memory limit unused', function (): void {
    // Auf dem Server gelten 128 MB je Anfrage, in der Testsuite 1 GB. Reiserouten
    // brauchen beide Kantenverzeichnisse und daneben noch Platz für die Küsten.
    $fog = new MaddraxiversumFog(array_keys(MaddraxiversumAccess::COUNTRIES));
    $before = memory_get_usage();
    memory_reset_peak_usage();

    expect($fog->contains(45.46, 9.19))->toBeTrue()
        ->and($fog->visiblePaths([[45.46, 9.19], [45.5, 9.2]]))->toBe([[[45.46, 9.19], [45.5, 9.2]]])
        ->and(memory_get_peak_usage() - $before)->toBeLessThan(64 * 1024 ** 2);
});
