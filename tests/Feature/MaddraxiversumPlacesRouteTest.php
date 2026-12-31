<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\WebsiteFeedback\MapFeedbackLink;
use App\Support\MaddraxiversumFog;
use App\Support\MaddraxiversumPlaces;
use App\Support\MaddraxiversumRegionPlan;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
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
    $this->get('/maddraxiversum')->assertOk()->assertSee('data-places-url="'.url($url).'"', false)
        ->assertDontSee('data-places="', false)->assertDontSee('Jourlain');
    $places = $this->getJson($url)->assertOk()->json();
    expect(array_column($places, 'name'))->toContain('Jourlain')->not->toContain('Sjettle')
        ->and(array_filter($places, static fn (array $place): bool => isset($place['searchNames'])))->toBe([]);

    $this->grantMapSearch($member);
    expect(array_filter($this->getJson($url)->assertOk()->json(), static fn (array $place): bool => isset($place['searchNames'])))
        ->not->toBeEmpty();
});

test('opening the map leaves the label positions of all places to the places request', function (): void {
    $asked = [];
    Event::listen([CacheHit::class, CacheMissed::class], static function (CacheHit|CacheMissed $event) use (&$asked): void {
        if (str_starts_with($event->key, 'maddraxiversum.places.')) {
            $asked[] = $event->key;
        }
    });
    $this->actingAs($this->unlockedMapMember(['sylvaania']));
    // Das Vorschauzeichen vor Maryland und der Ortsplan von Oorvisto stehen weiterhin in der Seite.
    $page = $this->get('/maddraxiversum')->assertOk()->assertSee('data-place-plan="Oorvisto"', false);
    expect(array_column($page->viewData('placePreviews'), 'name'))->toBe(['Insel der Höllenhunde'])
        ->and($asked)->toBe([]);
    $this->getJson('/maddraxiversum/orte')->assertOk();
    expect($asked)->not->toBeEmpty();
});

test('a place plan needs its region', function (): void {
    $plan = 'data-place-plan="Oorvisto"';
    $this->actingAs($this->unlockedMapMember(['arizona']));
    $this->get('/maddraxiversum')->assertOk()->assertDontSee($plan, false);
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin)->get('/maddraxiversum')->assertOk()->assertSee($plan, false);
});

test('a preview is computed only once', function (): void {
    $this->actingAs($this->unlockedMapMember([]));
    $preview = $this->get('/maddraxiversum')->assertOk()->viewData('placePreviews');
    $written = [];
    Event::listen(KeyWritten::class, static function (KeyWritten $event) use (&$written): void {
        $written[] = $event->key;
    });
    $hits = [];
    Event::listen(CacheHit::class, static function (CacheHit $event) use (&$hits): void {
        $hits[] = Str::beforeLast($event->key, '.');
    });
    expect($this->get('/maddraxiversum')->assertOk()->viewData('placePreviews'))->toBe($preview)
        ->and($hits)->toContain('maddraxiversum.place-previews.v8')
        ->and(array_filter($written, static fn (string $key): bool => str_starts_with($key, 'maddraxiversum.place')))->toBe([]);
});

test('a preview is placed like the full place', function (): void {
    $places = new MaddraxiversumPlaces(new MaddraxiversumFog);
    $island = collect($places->catalog(true))->sole('name', 'Insel der Höllenhunde');
    expect($places->previews(['maryland'])[0]['layouts'])->toBe($island['layouts'])
        ->and($places->previews(['arizona']))->toBe([]);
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
    expect($page->viewData('regionPlans'))->toEqualCanonicalizing(array_column(MaddraxiversumRegionPlan::cases(), 'value'))
        ->and(strlen($page->getContent()))->toBeLessThan(1_048_576);
});

test('place requests are not counted as page visits', function (): void {
    $this->actingAs($this->unlockedMapMember([]));
    $this->get('/maddraxiversum/orte')->assertOk();
    expect(DB::table('visit_counters')->count())->toBe(0);
});
