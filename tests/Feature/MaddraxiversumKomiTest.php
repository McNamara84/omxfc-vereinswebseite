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

test('Komi costs 20 Baxx once and grants neither Tjumen nor an extra journey cycle', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 20);
    $map = $this->actingAs($member)->get('/maddraxiversum')->assertOk();
    $this->assertRegionPlanLocked($map, 'komi');
    /** @var list<array{country: string, title: string, cost: int}> $offers */
    $offers = $map->viewData('offers');
    expect(collect($offers)->sole('country', 'komi'))->toMatchArray(['title' => 'Republik Komi', 'cost' => 20]);
    $this->get(route('maddraxiversum.komi', ['ittalya', 'z12']))->assertForbidden();
    expect(collect($this->mapPlaces())->where('planAtlas', 'komi'))->toBeEmpty();

    $purchase = route('maddraxiversum.purchase', 'komi');
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 20])->assertCreated();
    $this->postJson($purchase, ['cost' => 20])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0)
        ->and(MaddraxiversumAccess::forUser($member)->cycles())->toBe([1]);
    $this->assertRegionPlanLocked($this->get('/maddraxiversum')->assertOk(), 'tjumen');
    $this->get(route('maddraxiversum.komi', ['welt', 'z12']))->assertForbidden();
    $this->get(route('maddraxiversum.komi', ['ittalya', 'z13']))->assertNotFound();

    $places = collect($this->mapPlaces())->where('planAtlas', 'komi');
    expect($places->where('type', 'history')->pluck('name')->all())->toEqualCanonicalizing(['Syktywkar', 'Uchta', 'Petschora', 'Workuta'])
        ->and($places->where('type', 'site')->pluck('name')->all())->toEqualCanonicalizing(['Manaraga', 'Manpupuner']);
    /** @var array<int, list<array{name: string}>> $labels */
    $labels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    expect(collect($labels)->collapse()->pluck('name')->all())
        ->toContain('Republik Komi', 'Wytschegda', 'Sysola', 'Petschora')
        ->not->toContain('Jugra', 'Oblast Tjumen');
});

test('the six Komi series use georeferenced maps through Z12 with working markers and sources', function (): void {
    $this->actingAs($this->unlockedMapMember(['komi']));
    /**
     * @var array<string, array{
     *     view: string, group: string, zoom: int, title: string, next: string,
     *     url: string, oldid?: int, sourceLabel?: string,
     *     links: non-empty-list<array{target: string, name: string, x: int, y: int}>,
     *     labels?: list<array{target?: string}>, actions: list<array{target: string}>
     * }> $sections
     */
    $sections = $this->regionPlan('komi')['sections'];
    foreach (['Karte', 'Syktywkar', 'Uchta', 'Petschora', 'Workuta', 'Manpupuner'] as $group) {
        expect(collect($sections)->where('group', $group)->pluck('zoom')->all())->toBe(range($group === 'Karte' ? 4 : 6, 12));
    }
    /** @var array<int, array{name: string, cityPlan: string}> $komiPlaces */
    $komiPlaces = collect($this->mapPlaces())->where('planAtlas', 'komi')->all();
    foreach ($komiPlaces as $place) {
        $target = $sections[$place['cityPlan']];
        expect($target)->toMatchArray(['zoom' => 12, 'title' => $place['name']])
            ->and($target['links'][0])->toMatchArray(['name' => $place['name'], 'x' => 576, 'y' => 406]);
    }
    $seen = [];
    foreach ($sections as $id => $section) {
        expect($sections)->toHaveKey($section['next']);
        foreach (['labels', 'links', 'actions'] as $items) {
            foreach (array_column($section[$items] ?? [], 'target') as $target) {
                expect($sections)->toHaveKey($target);
            }
        }
        if (isset($section['sourceLabel'])) {
            expect($section['sourceLabel'])->not->toBeEmpty()
                ->and($section['url'])->toStartWith('https://')->not->toContain('maddraxikon.com');
        } else {
            expect($section['url'])->toStartWith('https://de.maddraxikon.com/index.php?title=')
                ->and($section['oldid'] ?? null)->toBeInt()->toBeGreaterThan(0);
        }
        if (isset($seen[$section['view']])) {
            continue;
        }
        $seen[$section['view']] = true;
        $response = $this->get(route('maddraxiversum.komi', ['ittalya', $id]))->assertOk()
            ->assertHeader('Content-Type', 'image/webp');
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
        $size = getimagesizefromstring($response->streamedContent());
        $this->assertNotFalse($size);
        expect(array_slice($size, 0, 3))->toBe([1152, 812, IMAGETYPE_WEBP]);
    }
    expect($seen)->toHaveCount(44);
});

test('Komi does not expose the ARET journey through Jugra and the Tura pass', function (): void {
    /** @var array{legs: list<array{book: int, path: list<array{float, float}>}>} $data */
    $data = File::json(resource_path('maps/maddraxiversum/journeys.json'));
    $legs = collect($data['legs']);
    $komi = new MaddraxiversumFog(['komi']);
    $base = new MaddraxiversumFog;
    foreach ([85, 86] as $book) {
        $path = $legs->sole('book', $book)['path'];
        expect($komi->visiblePaths($path))->toBe($base->visiblePaths($path));
    }
    expect($komi->contains(58.8, 59.3))->toBeFalse()
        ->and($komi->contains(65.04374, 59.75539))->toBeTrue();
});
