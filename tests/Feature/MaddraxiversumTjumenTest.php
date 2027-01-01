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

test('one Tjumen purchase grants the south, Jugra and Jamal-Nenzen without buying a route', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 20);
    $map = $this->actingAs($member)->get('/maddraxiversum')->assertOk();
    $this->assertRegionPlanLocked($map, 'tjumen');
    /** @var list<array{country: string, title: string, cost: int}> $offers */
    $offers = $map->viewData('offers');
    expect(collect($offers)->sole('country', 'tjumen'))->toMatchArray(['title' => 'Oblast Tjumen', 'cost' => 20]);
    $drawing = route('maddraxiversum.region-plan-drawing', ['tjumen', 'z4']);
    $this->get($drawing)->assertForbidden();
    foreach (['s12', 'j12', 'n12', 'gate', 'maze'] as $id) {
        $this->get(route('maddraxiversum.tjumen', ['ittalya', $id]))->assertForbidden();
    }
    expect(collect($this->mapPlaces())->where('planAtlas', 'tjumen'))->toBeEmpty();

    $purchase = route('maddraxiversum.purchase', 'tjumen');
    $this->postJson($purchase, ['cost' => 20])->assertCreated();
    $this->postJson($purchase, ['cost' => 20])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0)
        ->and(MaddraxiversumAccess::forUser($member)->cycles())->toBe([1]);
    $places = collect($this->mapPlaces())->where('planAtlas', 'tjumen');
    expect($places->pluck('name')->all())->toEqualCanonicalizing([
        'Tjumen', 'Chanty-Mansijsk', 'Nydda', 'Yaamal', 'Hafen von Nydda',
        'Myschkin-Ruine', 'Fünf Gräber vor Nydda', 'Bahnquerung in der Taiga',
    ])->and($places->sole('name', 'Nydda'))->toMatchArray([
        'cityPlan' => 'gate', 'lat' => 66.383, 'lon' => 72.561, 'oldid' => 125911,
    ]);
    $this->get($drawing)->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    $this->get(route('maddraxiversum.tjumen', ['welt', 'gate']))->assertForbidden();
    $this->get(route('maddraxiversum.magadan', ['ittalya', 'p1']))->assertForbidden();
    $this->get(route('maddraxiversum.tjumen', ['ittalya', 'plan']))->assertNotFound();
    $levels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    expect(collect($levels)->collapse()->pluck('name')->all())
        ->toContain('Oblast Tjumen', 'Jugra', 'Jamal-Nenzen', 'Ob', 'Irtysch', 'Tura', 'Ob-Bucht')
        ->not->toContain('Krasnojarsk', 'Kasachstan');
    $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()->assertDontSee('Nydda');
});

test('all Tjumen map series reach Z12 and link the two distinct fortresses of 2519', function (): void {
    $this->actingAs($this->unlockedMapMember(['tjumen']));
    $sections = $this->regionPlan('tjumen')['sections'];
    expect($sections)->toHaveCount(60)
        ->and($sections['gate']['diagramImage'])->toBe('plan')
        ->and($sections['wall']['diagramImage'])->toBe('plan')
        ->and($sections['maze']['diagramImage'])->toBe('ruin')
        ->and(collect($sections)->where('group', 'Nydda')->pluck('year')->all())->toBe(array_fill(0, 9, '2519'));
    foreach (['Karte' => 4, 'Tjumen' => 6, 'Jugra' => 6, 'Yaamal' => 6] as $group => $first) {
        expect(collect($sections)->where('group', $group)->pluck('zoom')->all())->toBe(range($first, 12));
    }
    $seen = [];
    foreach ($sections as $id => $section) {
        expect($sections)->toHaveKey($section['next']);
        foreach (['labels', 'links', 'actions'] as $items) {
            foreach (array_column($section[$items] ?? [], 'target') as $target) {
                expect($sections)->toHaveKey($target);
            }
        }
        expect($section['url'])->toStartWith('https://de.maddraxikon.com/index.php?title=')
            ->and($section['oldid'])->toBeInt()->toBeGreaterThan(0);
        if (isset($seen[$section['view']])) {
            continue;
        }
        $seen[$section['view']] = true;
        $response = $this->get(route('maddraxiversum.tjumen', ['ittalya', $id]))->assertOk()
            ->assertHeader('Content-Type', 'image/webp');
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
        if (isset($section['mapImage'])) {
            $size = getimagesizefromstring($response->streamedContent());
            $this->assertNotFalse($size);
            expect(array_slice($size, 0, 3))->toBe([1152, 812, IMAGETYPE_WEBP]);
        }
    }
    expect($seen)->toHaveCount(37);
});

test('MX 85 follows the ARET to Nydda and MX 86 leaves south of the bay without a train detour', function (): void {
    $data = File::json(resource_path('maps/maddraxiversum/journeys.json'));
    $legs = collect($data['legs']);
    $nydda = collect($data['books'])->sole('number', 85);
    $arrival = $legs->sole('book', 85);
    $west = $legs->sole('book', 86);
    $fog = new MaddraxiversumFog(['tjumen']);
    $visible = $fog->visiblePaths($west['path']);
    expect($nydda)->toMatchArray(['region' => 'tjumen', 'point' => [66.383, 72.561]])
        ->and($arrival['estimated'])->toBeTrue()
        ->and($arrival['path'][0])->toBe(array_last($legs->sole('book', 84)['path']))
        ->and(array_last($arrival['path']))->toBe($nydda['point'])
        ->and($fog->visiblePaths($arrival['path']))->toBe([$arrival['path']])
        ->and($west['estimated'])->toBeTrue()
        ->and($west['path'][0])->toBe($nydda['point'])
        ->and($west['path'])->toContain([58.8, 59.3])->not->toContain([67.9, 74.9])
        ->and($visible)->toHaveCount(1)
        ->and($visible[0])->toContain([65.6, 72.9])->not->toContain([58.8, 59.3]);

    $this->actingAs($this->unlockedMapMember(['tjumen'], [4]));
    $response = $this->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk()
        ->assertSee('Nydda')->assertDontSee('Tura-Pass');
    $stages = collect($response->json('legs'));
    expect($stages->sole('book', 85)['path'])->toBe($arrival['path'])
        ->and($stages->sole('path', $visible[0]))->toMatchArray(['estimated' => true])
        ->not->toHaveKeys(['book', 'title', 'place']);
});
