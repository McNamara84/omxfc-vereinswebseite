<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\WebsiteFeedback\MapFeedbackLink;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Tests\Support\MaddraxiversumPlacesCache;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    MaddraxiversumPlacesCache::reuse();
    Config::set('app.testing_minimal_layout', true);
});

test('places match the access of the member', function (): void {
    $url = '/maddraxiversum/orte';
    $this->get($url)->assertRedirect(route('login'));
    $this->actingAs($this->actingMember());
    $this->getJson($url)->assertForbidden();

    $member = $this->unlockedMapMember(['arizona']);
    $this->actingAs($member);
    $page = $this->get('/maddraxiversum')->assertOk()->assertSee('data-places-url="'.url($url).'"', false)
        ->assertDontSee('data-places="', false)->assertDontSee('Jourlain');
    $places = $this->getJson($url)->assertOk()->json();
    expect($places)->toEqual(json_decode(json_encode($page->viewData('places')), true))
        ->and(array_column($places, 'name'))->toContain('Jourlain')->not->toContain('Sjettle')
        ->and(array_filter($places, static fn (array $place): bool => isset($place['searchNames'])))->toBe([]);

    $this->grantMapSearch($member);
    expect(array_filter($this->getJson($url)->assertOk()->json(), static fn (array $place): bool => isset($place['searchNames'])))
        ->not->toBeEmpty();
});

test('unchanged places answer with 304', function (): void {
    $member = $this->unlockedMapMember(['arizona']);
    $this->actingAs($member);
    $first = $this->get('/maddraxiversum/orte')->assertOk();
    $etag = $first->headers->get('ETag');
    expect($etag)->not->toBeEmpty()
        ->and($first->headers->get('Cache-Control'))->toContain('private')->toContain('no-cache')->not->toContain('no-store');

    // Nginx schwächt den ETag beim Komprimieren ab.
    foreach ([$etag, 'W/'.$etag] as $known) {
        $second = $this->get('/maddraxiversum/orte', ['If-None-Match' => $known])->assertStatus(304);
        expect($second->getContent())->toBe('')
            ->and($second->headers->get('Cache-Control'))->toContain('private')->toContain('no-cache');
    }

    // 20 Baxx für Arizona, 20 für Nevada.
    $member->incrementTeamPoints(40);
    $this->postJson(route('maddraxiversum.purchase', 'nevada'), ['cost' => 20])->assertCreated();
    $third = $this->get('/maddraxiversum/orte', ['If-None-Match' => $etag])->assertOk();
    expect($third->headers->get('ETag'))->not->toBe($etag)
        ->and(array_column($third->json(), 'name'))->toContain('Las Vegas');
});

test('review links show the places of the reviewed regions', function (): void {
    $this->actingAs($this->actingMember('Vorstand'));
    $review = app(MapFeedbackLink::class)->url(['lat' => 36.1, 'lng' => -112.1, 'zoom' => 9, 'fog' => true], ['arizona']);
    $query = '?'.parse_url($review, PHP_URL_QUERY);
    $this->get($review)->assertOk()->assertSee('data-places-url="'.url('/maddraxiversum/orte').e($query).'"', false);
    expect(array_column($this->getJson('/maddraxiversum/orte'.$query)->assertOk()->json(), 'name'))
        ->toContain('Jourlain')->not->toContain('Las Vegas');
    $this->getJson('/maddraxiversum/orte?review=ungueltig')->assertForbidden();
});

test('the map page stays below 1 MB with every region', function (): void {
    Config::set('app.testing_minimal_layout', false);
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin);
    $page = $this->get('/maddraxiversum')->assertOk();
    expect($page->viewData('regionPlans'))->toHaveCount(22)
        ->and(strlen($page->getContent()))->toBeLessThan(1_048_576);
});

test('place requests are not counted as page visits', function (): void {
    $this->actingAs($this->unlockedMapMember([]));
    $this->get('/maddraxiversum/orte')->assertOk();
    expect(DB::table('visit_counters')->count())->toBe(0);
});
