<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\MaddraxiversumFog;
use App\Support\MaddraxiversumPlaces;
use Illuminate\Support\Facades\File;
use Tests\Support\MaddraxiversumPlacesCache;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    MaddraxiversumPlacesCache::reuse();
    config(['app.testing_minimal_layout' => true, 'app.testing_minimal_belohnungen_admin' => true]);
});

test('personal map layers do not leak through identical URLs or the admin world view', function (): void {
    $start = $this->actingMember('Ehrenmitglied');
    $owner = $this->unlockedMapMember(['sveedi']);
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $labelUrl = route('maddraxiversum.labels', 'ittalya');
    $routeUrl = route('maddraxiversum.journeys', 'ittalya');
    foreach ([[$owner, true], [$start, false], [$admin, false], [$owner, true]] as [$user, $visible]) {
        $levels = $this->actingAs($user)->getJson($labelUrl)->assertOk()->json('levels');
        $books = $this->getJson($routeUrl)->assertOk()->assertDontSee('Plymeth')->assertDontSee('Caalaj')->json('books');
        $numbers = array_column($books, 'number');
        expect(in_array('Dreizehn Inseln', array_column($levels[10], 'name'), true))->toBe($visible)
            ->and(in_array('Lou’fer-Rin’go', array_column($levels[12], 'name'), true))->toBe($visible)
            ->and(in_array(24, $numbers, true))->toBe($visible)
            ->and(6)->not->toBeIn($numbers);
        $tile = $this->get('/maddraxiversum/karte/ittalya/12/2224/1277')->assertOk();
        expect(imagecolorat(imagecreatefromstring($tile->streamedContent()), 212, 250) !== 0)->toBe($visible);
    }
    $world = $this->actingAs($admin)->get('/maddraxiversum')->assertViewHas('canRevealWorld', true);
    $places = $world->viewData('places');
    $catalog = File::json(resource_path('maps/maddraxiversum/places.json'));
    expect(array_column($places, 'name'))->toEqualCanonicalizing(array_column($catalog, 'name'))
        ->and(array_filter($places, fn ($place) => $place['visibleWithFog']))->toHaveCount(59);
    $this->getJson(route('maddraxiversum.labels', 'welt'))->assertOk()->assertSee('Doggarland');
    $this->actingAs($start)->getJson(route('maddraxiversum.labels', 'welt'))->assertForbidden();
});

test('Sylt and the MX 9 leg respect Doyzland and Suizza independently', function (): void {
    $labels = route('maddraxiversum.labels', 'ittalya');
    $journeys = route('maddraxiversum.journeys', 'ittalya');
    $this->actingAs($this->unlockedMapMember(['suizza']))->getJson($labels)->assertOk()->assertDontSee('Sylt');
    foreach ([false, true] as $suizza) {
        $this->actingAs($this->unlockedMapMember($suizza ? ['suizza', 'doyzland'] : ['doyzland']));
        $names = array_column($this->getJson($labels)->assertOk()->json('levels.10'), 'name');
        $response = $this->getJson($journeys)->assertOk()->assertDontSee('fogText')->assertDontSee('requires');
        $leg = collect($response->json('legs'))->sole(fn ($leg) => ($leg['book'] ?? null) === 9 && $leg['path'][0] === [48.15, 10.94]);
        expect($names)->toContain('Sylt')
            ->and(array_column($response->json('books'), 'number'))->toContain(9)
            ->and($leg['title'])->toBe('Zu Fuß mit den Pilgern')
            ->and($leg['place'])->toBe($suizza ? 'Züri → Ethera' : 'Auf dem Weg nach Ethera');
        if (! $suizza) {
            $this->assertStringNotContainsString('Züri', json_encode($response->json(), JSON_UNESCAPED_UNICODE));
        }
    }

    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin)->getJson(route('maddraxiversum.journeys', 'welt'))->assertOk()
        ->assertJsonFragment(['place' => 'Züri → Ethera'])->assertDontSee('fogText');
});

test('both Sveedi cards mention Beelinn only with Doyzland unlocked', function (): void {
    foreach ([['sveedi'], ['sveedi', 'doyzland']] as $countries) {
        $map = $this->actingAs($this->unlockedMapMember($countries))->get('/maddraxiversum')->assertOk()->assertDontSee('fogText');
        $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee('fogText');
        $places = collect($map->viewData('places'));
        $world = collect((new MaddraxiversumPlaces(new MaddraxiversumFog($countries)))->catalog(true));
        foreach (['Upsalaa', 'Gustaavs-Bunker'] as $name) {
            $description = $places->sole('name', $name)['description'];
            $adminCard = $world->sole('name', $name);
            expect($description)->toContain('Anastaasa')
                ->and(str_contains($description, 'Beelinn'))->toBe(in_array('doyzland', $countries, true))
                ->and($adminCard['description'])->toContain('Beelinn')
                ->and($adminCard['fogText']['description'] ?? $adminCard['description'])->toBe($description);
        }
    }
});

test('journey text and cross-border details respect the purchased end points', function (): void {
    $url = route('maddraxiversum.journeys', 'ittalya');
    $fraace = $this->unlockedMapMember(['fraace'], [4]);
    $justFrance = $this->actingAs($fraace)->getJson($url)->assertOk()->assertDontSee('Folkestone')->assertDontSee('Leeds');
    $tunnel = collect($justFrance->json('books'))->sole('number', 16);
    expect($tunnel['sub'])->toBe('Unter dem Ärmelkanal');
    $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertDontSee('Beljeq');
    $tile = '/maddraxiversum/karte/ittalya/12/2122/1450';
    $this->assertGreaterThan(0, imagecolorat(imagecreatefromstring($this->get($tile)->assertOk()->streamedContent()), 11, 45));

    $both = $this->unlockedMapMember(['fraace', 'britana'], [4]);
    $books = collect($this->actingAs($both)->getJson($url)->assertOk()->json('books'));
    expect($books->sole('number', 16)['sub'])->toBe('Zwischen Caalaj und Folkestone')
        ->and($books->sole('number', 98)['place'])->toBe('Vernon und Leeds');

    $this->actingAs($this->unlockedMapMember(['suizza']))->get('/maddraxiversum/orte')
        ->assertSee('Baasel')->assertDontSee('Berlin')->assertDontSee('Beelinn');
    $this->get('/maddraxiversum')->assertOk()->assertDontSee('Berlin')->assertDontSee('Beelinn');
    $this->actingAs($this->unlockedMapMember(['sveedi']))->get('/maddraxiversum/orte')
        ->assertSee('Stockholm')->assertDontSee('Landán')->assertDontSee('Kobenhachen');
    $this->get('/maddraxiversum')->assertOk()->assertDontSee('Landán')->assertDontSee('Kobenhachen');
});
