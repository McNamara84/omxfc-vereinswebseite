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

test('Tennessee costs 20 Baxx and grants the five places and private atlas independently of Virginia', function (): void {
    $member = $this->actingMember('Ehrenmitglied', 20);
    $this->actingAs($member);
    $url = route('maddraxiversum.tennessee', ['ittalya', 'memvess']);
    $world = route('maddraxiversum.tennessee', ['welt', 'memvess']);
    $purchase = route('maddraxiversum.purchase', 'tennessee');
    $start = $this->get('/maddraxiversum')->assertOk()->assertDontSee('Greaseland')->assertDontSee('Saint Therese');
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee(['Greaseland', 'Saint Therese']);
    $this->assertRegionPlanLocked($start, 'tennessee');
    expect(collect($start->viewData('offers'))->firstWhere('country', 'tennessee'))
        ->toMatchArray(['title' => 'Tennessee', 'cost' => 20]);
    $this->get($url)->assertForbidden();
    $this->get($world)->assertForbidden();
    $this->postJson($purchase, ['cost' => 10])->assertUnprocessable();
    $this->postJson($purchase, ['cost' => 20])->assertCreated()->assertExactJson(['cost' => 20]);
    $this->postJson($purchase, ['cost' => 20])->assertUnprocessable();
    expect(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
    $page = $this->get('/maddraxiversum')->assertOk();
    expect($page->viewData('regionPlans'))->toBe(['tennessee']);
    $this->get('/maddraxiversum/plan/tennessee')->assertOk()->assertSee('Greaseland');
    $places = collect($page->viewData('places'))->where('planAtlas', 'tennessee');
    expect($places->pluck('minZoom', 'name')->all())->toBe([
        'Godswill' => 7, 'Memvess' => 7, 'Lynchburg (Tennessee)' => 8, 'Kingsport' => 10, 'Johnson City' => 10,
    ]);
    $this->get($url)->assertOk();
    $this->get($world)->assertForbidden();
    $this->get(route('maddraxiversum.tennessee', ['ittalya', 'ringgraben']))->assertNotFound();
    $this->get(route('maddraxiversum.tennessee', ['ittalya', 'unbekannt']))->assertNotFound();
});

test('Tennessee and Virginia reveal only their own Lynchburg and state labels', function (): void {
    $tn = new MaddraxiversumFog(['tennessee']);
    $va = new MaddraxiversumFog(['virginia']);
    expect($tn->contains(35.281944, -86.377778))->toBeTrue()
        ->and($va->contains(35.281944, -86.377778))->toBeFalse()
        ->and($va->contains(37.413611, -79.1425))->toBeTrue()
        ->and($tn->contains(37.413611, -79.1425))->toBeFalse();
    $this->actingAs($this->unlockedMapMember(['tennessee']));
    $levels = $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()->json('levels');
    foreach (range(7, 12) as $z) {
        $names = array_column($levels[$z], 'name');
        expect($names)->not->toContain('Virginia')
            ->and(in_array('Tennessee', $names, true))->toBe($z <= 9)
            ->and(in_array('Great Valley', $names, true))->toBe(in_array($z, [9, 10], true))
            ->and(in_array('Douglas Lake', $names, true))->toBe($z >= 10)
            ->and(in_array('French Board', $names, true))->toBe($z >= 11);
    }
    expect(array_column($levels[8], 'name'))->toContain('Appalachen');
});

test('the Tennessee atlas exposes 39 masked map sections and five linked schematic plans', function (): void {
    $this->actingAs($this->unlockedMapMember(['tennessee']));
    $catalog = File::json(resource_path('maps/maddraxiversum/tennessee.json'));
    $sections = $catalog['sections'];
    $profiles = array_filter($sections, fn (array $section): bool => isset($section['drawing']));
    expect($sections)->toHaveCount(44)
        ->and(array_keys($profiles))->toBe(['ringgraben', 'bruecken', 'anwesen', 'erdgeschoss', 'obergeschoss'])
        ->and(array_values(array_unique(array_column($sections, 'zoom'))))->toEqualCanonicalizing(range(7, 12))
        ->and($profiles['ringgraben']['drawing']['layers'])->not->toContain('gefaengnis', 'bruecken')
        ->and($profiles['bruecken']['year'])->toBe('2517')
        ->and($profiles['bruecken']['drawing']['layers'])->toContain('gefaengnis', 'bruecken')
        ->and($sections['erzbergwerke']['year'])->toBe('2449')
        ->and($sections['kampf-am-see']['year'])->toBe('2449');
    $seen = [];
    foreach ($sections as $id => $section) {
        expect($sections)->toHaveKey($section['next']);
        if (isset($profiles[$id])) {
            expect($section['points'])->toHaveCount(6);
            foreach ($section['drawing']['layers'] as $file) {
                expect(File::size(resource_path("maps/maddraxiversum/tennessee/{$file}.svg")))->toBeGreaterThan(0);
            }
        } else {
            $response = $this->get(route('maddraxiversum.tennessee', ['ittalya', $id]));
            $response->assertOk()->assertHeader('Content-Type', 'image/webp');
            $image = imagecreatefromstring($response->streamedContent());
            expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store')
                ->and([imagesx($image), imagesy($image)])->toBe([1152, 812]);
        }
        foreach ($section['points'] as $point) {
            $seen[$point['site']] = true;
            expect($sections)->toHaveKey($point['next'])
                ->and($catalog['sites'][$point['site']]['url'])->toContain('&oldid=')
                ->and($point['direction'])->not->toBeEmpty();
            if (! isset($profiles[$id])) {
                expect(imagecolorat($image, $point['x'], $point['y']))->toBeGreaterThan(0, $id.' '.$point['site'])
                    ->and($point['labelX'])->toBeGreaterThanOrEqual(0)
                    ->and($point['labelX'] + $point['width'])->toBeLessThanOrEqual(1152);
            }
        }
    }
    expect(array_keys($seen))->toEqualCanonicalizing(array_keys($catalog['sites']));
});

test('MX 40 and 41 require both Tennessee and Meeraka and meet at the city markers', function (): void {
    $url = route('maddraxiversum.journeys', 'ittalya');
    foreach ([[['tennessee'], []], [['virginia'], [2]]] as [$countries, $cycles]) {
        $data = $this->actingAs($this->unlockedMapMember($countries, $cycles))->getJson($url)->assertOk();
        expect(array_column($data->json('books'), 'number'))->not->toContain(40, 41);
    }
    $data = $this->actingAs($this->unlockedMapMember(['tennessee'], [2]))->getJson($url)->assertOk();
    $books = array_column($data->json('books'), null, 'number');
    $legs = array_column($data->json('legs'), null, 'title');
    $towns = array_column(File::json(resource_path('maps/maddraxiversum/places.json')), null, 'name');
    foreach ([40 => 'Godswill', 41 => 'Memvess'] as $number => $town) {
        expect($books[$number]['point'])->toBe([$towns[$town]['lat'], $towns[$town]['lon']]);
    }
    expect(array_last($legs['Auf Rages Motorrad']['path']))->toBe($books[40]['point'])
        ->and($legs['Fußweg durch Tennessee']['path'][0])->toBe($books[40]['point'])
        ->and($legs['Fußweg durch Tennessee']['path'])->toContain([35.238679, -86.337476])
        ->and(array_last($legs['Schlomos Cadillac']['path']))->toBe($books[41]['point']);
});
