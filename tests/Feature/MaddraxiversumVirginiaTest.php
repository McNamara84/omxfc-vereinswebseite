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

test('Virginia unlocks the nineteen places and terrain for 30 Baxx separately from Waashton', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 30);
    $this->actingAs($member);
    $plan = route('maddraxiversum.virginia', ['ittalya', 'armystan']);
    $world = route('maddraxiversum.virginia', ['welt', 'armystan']);
    $this->get('/maddraxiversum')->assertOk()->assertDontSee('data-atlas="virginia"', false)
        ->assertDontSee('Armystan')->assertDontSee('Hillside');
    $this->get($plan)->assertForbidden();
    $this->get($world)->assertForbidden();
    $pixel = fn (): int => imagecolorat(imagecreatefromstring($this->get('/maddraxiversum/karte/ittalya/12/1129/1599')
        ->assertOk()->streamedContent()), 114, 135);
    expect($pixel())->toBe(0);
    $purchase = route('maddraxiversum.purchase', 'virginia');
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 30])->assertCreated()->assertExactJson(['cost' => 30]);
    $this->postJson($purchase, ['cost' => 30])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0)
        ->and($pixel())->toBeGreaterThan(0);
    $this->get($world)->assertForbidden();
    $this->get($plan)->assertOk();
    $map = $this->get('/maddraxiversum')->assertOk()->assertSee('data-atlas="virginia"', false);
    $names = array_column($map->viewData('places'), 'name');
    expect($names)->toContain('Armystan', 'Beverley Creek', 'Hillside', 'WCA Freedom', 'Pettigrews Bunker', 'Kleine Stadt', 'Portsmouth (Virginia)')
        ->not->toContain('Waashton', 'Pentagon-Bunker', 'Takeo Industries', 'Portsmouth');
    $levels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    foreach (range(7, 12) as $z) {
        expect(in_array('Virginia', array_column($levels[$z], 'name'), true))->toBe($z <= 9);
    }
});

test('the Potomac separates Virginia and Waashton while the bay remains accessible', function (): void {
    $base = new MaddraxiversumFog;
    $unlocked = new MaddraxiversumFog(['virginia']);
    $capital = new MaddraxiversumFog(['district-of-columbia']);
    $places = collect(File::json(resource_path('maps/maddraxiversum/places.json')));
    expect($places->where('region', 'virginia'))->toHaveCount(19);
    foreach ($places->where('region', 'virginia') as $place) {
        expect($base->regionAt($place['lat'], $place['lon']))->toBeNull($place['name'])
            ->and($capital->regionAt($place['lat'], $place['lon']))->toBeNull($place['name'])
            ->and($unlocked->regionAt($place['lat'], $place['lon']))->toBe('virginia', $place['name']);
    }
    foreach ($places->where('region', 'district-of-columbia') as $place) {
        expect($unlocked->regionAt($place['lat'], $place['lon']))->toBeNull($place['name'])
            ->and($capital->contains($place['lat'], $place['lon']))->toBeTrue();
    }
    expect($base->regionAt(37.13, -76.02))->toBe('sea');
});

test('the Virginia atlas serves private plans at all six levels and a separate Armystan profile', function (): void {
    $this->actingAs($this->unlockedMapMember(['virginia']));
    $data = File::json(resource_path('maps/maddraxiversum/virginia.json'));
    $sections = $data['sections'];
    expect($sections)->toHaveCount(42)
        ->and(array_values(array_unique(array_column($sections, 'zoom'))))->toEqualCanonicalizing(range(7, 12))
        ->and($sections['fort-clark']['year'])->toBe('2012')
        ->and($sections['basis'])->toMatchArray(['year' => '2554', 'exclusionRadius' => 158])
        ->and($sections['naval-station'])->not->toHaveKey('exclusionRadius')
        ->and($sections['grotte']['points'])->toHaveCount(4);
    $ids = [];
    foreach ($sections as $name => $section) {
        expect($sections)->toHaveKey($section['next']);
        $response = $this->get(route('maddraxiversum.virginia', ['ittalya', $name]));
        if ($name === 'grotte') {
            $response->assertNotFound();
            expect($section['profile'])->toBeTrue();
        } else {
            $response->assertOk()->assertHeader('Content-Type', 'image/webp');
            $image = imagecreatefromstring($response->streamedContent());
            expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store')
                ->and([imagesx($image), imagesy($image)])->toBe([1152, 812]);
        }
        foreach ($section['points'] as $point) {
            $ids[] = $point['site'];
            expect($point['direction'])->not->toBeEmpty()
                ->and($sections)->toHaveKey($point['next'])
                ->and($data['sites'][$point['site']]['url'])->toContain('&oldid=');
            if ($name !== 'grotte') {
                expect(imagecolorat($image, $point['x'], $point['y']))->toBeGreaterThan(0, $point['site'])
                    ->and($point['labelX'] + $point['width'])->toBeLessThanOrEqual(1152);
            }
        }
    }
    expect($ids)->toHaveCount(29)->toEqualCanonicalizing(array_keys($data['sites']));
});

test('MX 39 requires Virginia and cycle two and stops the estimated raft track at the river', function (): void {
    $url = route('maddraxiversum.journeys', 'ittalya');
    foreach ([[[], [2]], [['virginia'], []]] as [$countries, $cycles]) {
        $books = $this->actingAs($this->unlockedMapMember($countries, $cycles))->getJson($url)->assertOk()->json('books');
        expect(array_column($books, 'number'))->not->toContain(39);
    }
    $response = $this->actingAs($this->unlockedMapMember(['virginia'], [2]))->getJson($url)->assertOk();
    $book = collect($response->json('books'))->firstWhere('number', 39);
    $raft = collect($response->json('legs'))->firstWhere('title', 'Floß auf dem Roanoke');
    expect($book['point'])->toBe([36.63115, -80.732017])
        ->and($raft['estimated'])->toBeTrue()
        ->and($raft['path'])->toHaveCount(28)->not->toContain($book['point']);
});
