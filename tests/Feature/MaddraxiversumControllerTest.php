<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\WebsiteFeedbackReceived;
use App\Models\BaxxEarningRule;
use App\Models\MaddraxiversumBaxxSpecialOffer;
use App\Models\Reward;
use App\Models\RewardPurchase;
use App\Models\Team;
use App\Models\UserPoint;
use App\Services\Maddraxikon\MaddraxikonApiClient;
use App\Services\MaddraxiversumAccess;
use App\Services\RewardService;
use App\Services\WebsiteFeedback\FeedbackDeliveryService;
use App\Services\WebsiteFeedback\FeedbackRecipientResolver;
use App\Services\WebsiteFeedback\FeedbackSubmissionThrottle;
use App\Services\WebsiteFeedback\MapFeedbackLink;
use App\Support\MaddraxiversumAtlas;
use App\Support\MaddraxiversumFog;
use App\Support\MaddraxiversumPlaces;
use Carbon\Carbon;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Cache\Events\KeyWritten;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    Config::set('app.testing_minimal_layout', true);
});

test('Dreizehn Inseln share Sveedi access and filter the Kalter Sund chart with its coordinates', function (): void {
    $base = '/maddraxiversum/karte/ittalya/inseln/';
    $world = '/maddraxiversum/karte/welt/inseln/';
    $assets = ['katalog', 'uebersicht', 'panorama', 'inselgruppe', 'festungsschnitt', 'kalter-sund', 'maennerinsel',
        '13/4449/2555', '16/35597/20447', '18/142389/81790', '18/142342/81834', '18/142289/81665',
        '18/142692/81836', '18/142422/81419', '18/142095/81953'];
    $this->actingAs($this->unlockedMapMember(['doyzland']));
    $this->get('/maddraxiversum')->assertDontSee('data-inseln-url');
    foreach ($assets as $asset) {
        $this->get($base.$asset)->assertForbidden();
    }

    $this->actingAs($this->unlockedMapMember(['sveedi']));
    $this->get('/maddraxiversum')->assertSee('data-inseln-url')->assertDontSee('data-world-inseln-url');
    $this->get($world.'kalter-sund')->assertForbidden();
    $this->getJson($base.'katalog')->assertOk()->assertJsonCount(74, 'places')
        ->assertJsonPath('places.0.points.0', [15.5415399, 55.8764031])
        ->assertJsonPath('places.1.aliases.0', 'Dorf am Palast')
        ->assertJsonCount(6, 'plates.festungsschnitt')->assertJsonCount(3, 'plates.maennerinsel')
        ->assertJsonMissingPath('plates.kalter-sund.54')->assertJsonMissingPath('plates.kalter-sund.56')
        ->assertDontSee('Kobenhachen')->assertDontSee('Doyze Küste');
    foreach (array_slice($assets, 1) as $asset) {
        $this->get($base.$asset)->assertOk()->assertHeader('Content-Type', 'image/webp');
    }
    $this->get($base.'turmschnitt')->assertNotFound();
    $this->get($base.'18/142207/81644')->assertNotFound();
    $this->get('/maddraxiversum/karte/ittalya/millan/inselgruppe')->assertNotFound();
    $this->actingAs($this->unlockedMapMember(['sveedi', 'doyzland']));
    $this->getJson($base.'katalog')->assertOk()->assertJsonCount(75, 'places')
        ->assertJsonMissingPath('plates.kalter-sund.54')->assertJsonPath('plates.kalter-sund.56', [35.31, 85.41]);
    $this->get($base.'kalter-sund')->assertOk()->assertHeader('Content-Type', 'image/webp');

    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin);
    $this->get($base.'kalter-sund')->assertForbidden();
    $this->getJson($world.'katalog')->assertOk()->assertJsonCount(76, 'places')->assertJsonCount(7, 'plates.kalter-sund');
    $this->get($world.'kalter-sund')->assertOk()->assertHeader('Content-Type', 'image/webp');
});

test('Dreizehn Inseln allow feedback in six close-ups and cap open water at Z15', function (): void {
    $fog = new MaddraxiversumFog(['sveedi']);
    expect(MaddraxiversumAtlas::Inseln->available())->toBeTrue()
        ->and(MaddraxiversumAtlas::validPosition(55.9214966, 15.4662165, 15, $fog))->toBeTrue()
        ->and(MaddraxiversumAtlas::validPosition(55.9214966, 15.4662165, 16, $fog))->toBeFalse()
        ->and(MaddraxiversumAtlas::validPosition(55.8764031, 15.5415399, 16, new MaddraxiversumFog))->toBeFalse()
        ->and(MaddraxiversumAtlas::validPosition(55.12, 14.78, 13, $fog))->toBeFalse();
    foreach ([[55.8764031, 15.5415399], [55.8427278, 15.4777065], [55.9729678, 15.4049364],
        [55.8412941, 15.957734], [56.161111, 15.5875], [55.7508682, 15.1381126]] as [$lat, $lng]) {
        expect(MaddraxiversumAtlas::validPosition($lat, $lng, 18, $fog))->toBeTrue()
            ->and(MaddraxiversumAtlas::validPosition($lat, $lng, 19, $fog))->toBeFalse();
    }
});

test('Parii shares Fraace access and only admits positions inside the transferred area', function (): void {
    $base = '/maddraxiversum/karte/ittalya/parii/';
    $world = '/maddraxiversum/karte/welt/parii/';
    $assets = ['katalog', 'uebersicht', 'panorama', 'dornenwall', 'turmschnitt', 'palastschnitt',
        '13/4148/2818', '14/8296/5636', '15/16589/11244', '16/33185/22545',
        '17/66387/45090', '18/132742/90183', '18/132782/90188', '18/132777/90210', '18/132758/90197'];
    $this->actingAs($this->unlockedMapMember(['beljeq']));
    $this->get('/maddraxiversum')->assertDontSee('data-parii-url');
    foreach ($assets as $asset) {
        $this->get($base.$asset)->assertForbidden();
    }

    $this->actingAs($this->unlockedMapMember(['fraace']));
    $this->get('/maddraxiversum')->assertSee('data-parii-url')->assertDontSee('data-world-parii-url');
    $this->get($world.'turmschnitt')->assertForbidden();
    $this->getJson($base.'katalog')->assertOk()->assertJsonCount(34, 'places')
        ->assertJsonPath('places.0.points.0', [2.29448, 48.85837])
        ->assertJsonPath('places.14.section', 'palastschnitt')
        ->assertJsonPath('places.22.section', 'turmschnitt')
        ->assertJsonCount(4, 'places.33.alternatives')->assertJsonMissingPath('places.33.points');
    foreach (array_slice($assets, 1) as $asset) {
        $this->get($base.$asset)->assertOk()->assertHeader('Content-Type', 'image/webp');
    }
    $this->get($base.'ring')->assertNotFound();
    $this->get('/maddraxiversum/karte/ittalya/millan/dornenwall')->assertNotFound();
    $this->get($base.'18/131072/90183')->assertNotFound();
    $fog = new MaddraxiversumFog(['fraace']);
    expect(MaddraxiversumAtlas::Parii->available())->toBeTrue()
        ->and(MaddraxiversumAtlas::Parii->nativeZoom(18, 132742, 90183))->toBe(18)
        ->and(MaddraxiversumAtlas::validPosition(48.85837, 2.29448, 18, $fog))->toBeTrue()
        ->and(MaddraxiversumAtlas::validPosition(49.08, 2.29448, 15, $fog))->toBeTrue()
        ->and(MaddraxiversumAtlas::validPosition(49.08, 2.29448, 16, $fog))->toBeFalse()
        ->and(MaddraxiversumAtlas::validPosition(49.08, 2.48, 13, $fog))->toBeFalse()
        ->and(MaddraxiversumAtlas::validPosition(48.85837, 2.65, 13, $fog))->toBeFalse();
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin);
    $this->get($base.'dornenwall')->assertForbidden();
    $this->get($world.'dornenwall')->assertOk();
});

test('Parii feedback respects the original layer and the circular limit', function (): void {
    $position = ['lat' => 48.85837, 'lng' => 2.29448, 'zoom' => 17, 'fog' => true];
    $this->actingAs($this->unlockedMapMember(['fraace']));
    $this->postJson('/maddraxiversum/feedback', ['lat' => 49.08, 'lng' => 2.48, 'zoom' => 13,
        'fog' => true, 'message' => 'Bitte den Wall prüfen.'])->assertJsonValidationErrors('zoom');
    $this->actingAs($this->actingMember('Vorstand'));
    $link = app(MapFeedbackLink::class);
    $this->get($link->url($position))->assertOk()->assertDontSee('data-parii-url');
    $url = $link->url($position, ['fraace']);
    $query = '?'.parse_url($url, PHP_URL_QUERY);
    $this->get($url)->assertOk()->assertSee('data-parii-url')->assertDontSee('data-world-parii-url');
    $this->get('/maddraxiversum/karte/ittalya/parii/turmschnitt'.$query)->assertOk();
    $this->get('/maddraxiversum/karte/welt/parii/palastschnitt'.$query)->assertForbidden();
});

test('Landán is unlocked with Britana including both plates and the three detail sheets', function (): void {
    $base = '/maddraxiversum/karte/ittalya/landan/';
    $world = '/maddraxiversum/karte/welt/landan/';
    $assets = ['katalog', 'uebersicht', 'panorama', 'umland', 'bunker', '13/4093/2723',
        '18/131007/87161', '18/131017/87171', '18/130980/87178', '18/130979/87155'];
    $this->actingAs($this->unlockedMapMember(['beljeq']));
    $this->get('/maddraxiversum')->assertDontSee('data-landan-url');
    foreach ($assets as $asset) {
        $this->get($base.$asset)->assertForbidden();
    }

    $this->actingAs($this->unlockedMapMember(['britana']));
    $this->get('/maddraxiversum')->assertSee('data-landan-url')->assertDontSee('data-world-landan-url');
    $this->get($world.'bunker')->assertForbidden();
    $this->getJson($base.'katalog')->assertOk()->assertJsonCount(45, 'places')
        ->assertJsonCount(4, 'stations')->assertJsonCount(4, 'places.2.alternatives')
        ->assertJsonPath('places.4.points.0', [-0.08843, 51.5142])
        ->assertJsonPath('places.28.id', '29')->assertJsonPath('stations.3.id', 'D')
        ->assertJsonMissingPath('places.37.points')->assertJsonMissingPath('places.44.alternatives.0.points');
    foreach (array_slice($assets, 1) as $asset) {
        $this->get($base.$asset)->assertOk()->assertHeader('Content-Type', 'image/webp');
    }
    $this->get($base.'kugeln')->assertNotFound();
    $this->get('/maddraxiversum/karte/ittalya/millan/bunker')->assertNotFound();
    $this->get($base.'18/131072/87161')->assertNotFound();
    $fog = new MaddraxiversumFog(['britana']);
    expect(MaddraxiversumAtlas::Landan->available())->toBeTrue()
        ->and(MaddraxiversumAtlas::Landan->nativeZoom(18, 131007, 87161))->toBe(18)
        ->and(MaddraxiversumAtlas::Landan->nativeZoom(18, 130979, 87155))->toBe(16)
        ->and(MaddraxiversumAtlas::validPosition(51.5142, -0.08843, 18, $fog))->toBeTrue()
        ->and(MaddraxiversumAtlas::validPosition(51.55, -0.15, 15, $fog))->toBeTrue()
        ->and(MaddraxiversumAtlas::validPosition(51.55, -0.15, 16, $fog))->toBeFalse();
});

test('Landán feedback keeps the original Britana permission and layer', function (): void {
    $position = ['lat' => 51.499749, 'lng' => -0.12538, 'zoom' => 17, 'fog' => true];
    $this->actingAs($this->unlockedMapMember([]));
    $this->postJson('/maddraxiversum/feedback', $position + ['message' => 'Bitte das Tor 29 prüfen.'])
        ->assertJsonValidationErrors('zoom');
    $this->actingAs($this->actingMember('Vorstand'));
    $link = app(MapFeedbackLink::class);
    $this->get($link->url($position))->assertOk()->assertDontSee('data-landan-url');
    $url = $link->url($position, ['britana']);
    $query = '?'.parse_url($url, PHP_URL_QUERY);
    $this->get($url)->assertOk()->assertSee('data-landan-url')->assertDontSee('data-world-landan-url');
    $this->get('/maddraxiversum/karte/ittalya/landan/bunker'.$query)->assertOk();
    $this->get('/maddraxiversum/karte/welt/landan/umland'.$query)->assertForbidden();
});

test('Bryssels is part of Beljeq and keeps its six distant destinations off the geographic grid', function (): void {
    $base = '/maddraxiversum/karte/ittalya/bryssels/';
    $world = '/maddraxiversum/karte/welt/bryssels/';
    $assets = ['katalog', 'uebersicht', 'panorama', 'kugeln', 'kugeln-2516', 'beljeq', '13/4194/2746', '18/134233/87881'];
    $this->actingAs($this->unlockedMapMember(['doyzland']));
    $this->get('/maddraxiversum')->assertDontSee('data-bryssels-url');
    foreach ($assets as $asset) {
        $this->get($base.$asset)->assertForbidden();
    }

    $this->actingAs($this->unlockedMapMember(['beljeq']));
    $this->get('/maddraxiversum')->assertSee('data-bryssels-url')->assertDontSee('data-world-bryssels-url');
    $this->get($world.'kugeln')->assertForbidden();
    $catalog = $this->getJson($base.'katalog')->assertOk()->assertJsonCount(37, 'places')
        ->assertJsonCount(4, 'stations')->assertJsonPath('stations.2.before.title', 'Der Korbaufzug')
        ->assertJsonPath('places.0.points.0', [4.341, 50.895]);
    $fog = new MaddraxiversumFog(['beljeq']);
    /** @var list<array{title: string, zoom?: int, points?: list<array{float, float}>, position?: list<int>}> $places */
    $places = $catalog->json('places');
    foreach ($places as $i => $place) {
        if ($i >= 31) {
            expect($place)->not->toHaveKey('points')->and($place['position'] ?? [])->toHaveCount(2);

            continue;
        }
        expect($place)->toHaveKeys(['points', 'zoom']);
        foreach ($place['points'] ?? [] as [$lng, $lat]) {
            expect(MaddraxiversumAtlas::validPosition($lat, $lng, $place['zoom'] ?? 19, $fog))->toBeTrue($place['title']);
        }
    }
    foreach (array_slice($assets, 1) as $asset) {
        $this->get($base.$asset)->assertOk()->assertHeader('Content-Type', 'image/webp');
    }
    $this->get($base.'ring')->assertNotFound();
    $this->get('/maddraxiversum/karte/ittalya/millan/kugeln')->assertNotFound();
    $this->get($base.'18/134337/87875')->assertNotFound();
    expect(MaddraxiversumAtlas::Bryssels->nativeZoom(18, 134233, 87881))->toBe(18)
        ->and(MaddraxiversumAtlas::validPosition(50.9, 4.485, 15, $fog))->toBeTrue()
        ->and(MaddraxiversumAtlas::validPosition(50.9, 4.485, 16, $fog))->toBeFalse();
});

test('Bryssels feedback preserves the original permission and layer for the Atomium', function (): void {
    $position = ['lat' => 50.895, 'lng' => 4.341, 'zoom' => 18, 'fog' => true];
    $this->actingAs($this->unlockedMapMember([]));
    $this->postJson('/maddraxiversum/feedback', $position + ['message' => 'Bitte das Atomium prüfen.'])
        ->assertJsonValidationErrors('zoom');
    $this->actingAs($this->actingMember('Vorstand'));
    $link = app(MapFeedbackLink::class);
    $this->get($link->url($position))->assertOk()->assertDontSee('data-bryssels-url');
    $url = $link->url($position, ['beljeq']);
    $query = '?'.parse_url($url, PHP_URL_QUERY);
    $this->get($url)->assertOk()->assertSee('data-bryssels-url');
    $this->get('/maddraxiversum/karte/ittalya/bryssels/kugeln-2516'.$query)->assertOk();
    $this->get('/maddraxiversum/karte/welt/bryssels/beljeq'.$query)->assertForbidden();
});

test('Coellen uses Doyzland permissions for its catalog, section, historical ring and native tiles', function (): void {
    $base = '/maddraxiversum/karte/ittalya/coellen/';
    $world = '/maddraxiversum/karte/welt/coellen/';
    $assets = ['katalog', 'uebersicht', 'panorama', 'ring', 'saal', '13/4254/2744', '18/136138/87831'];
    $this->actingAs($this->unlockedMapMember(['suizza']));
    $this->get('/maddraxiversum')->assertDontSee('data-coellen-url');
    foreach ($assets as $asset) {
        $this->get($base.$asset)->assertForbidden();
    }

    $this->actingAs($this->unlockedMapMember(['doyzland']));
    $this->get('/maddraxiversum')->assertSee('data-coellen-url')->assertDontSee('data-world-coellen-url');
    $this->get($world.'saal')->assertForbidden();
    $catalog = $this->getJson($base.'katalog')->assertOk()->assertJsonCount(30, 'places')
        ->assertJsonCount(4, 'events')->assertJsonCount(3, 'stations')->assertJsonPath('wall.id', '35');
    $fog = new MaddraxiversumFog(['doyzland']);
    $catalog->assertJsonStructure(['places' => ['*' => ['title', 'zoom', 'points']]]);
    /** @var list<array{title: string, zoom: int, points: list<array{float, float}>}> $places */
    $places = $catalog->json('places');
    foreach ($places as $place) {
        foreach ($place['points'] as [$lng, $lat]) {
            expect(MaddraxiversumAtlas::validPosition($lat, $lng, $place['zoom'], $fog))->toBeTrue($place['title']);
        }
    }
    foreach (array_slice($assets, 1) as $asset) {
        $this->get($base.$asset)->assertOk()->assertHeader('Content-Type', 'image/webp');
    }
    $this->get($base.'gruft')->assertNotFound();
    $this->get('/maddraxiversum/karte/ittalya/millan/saal')->assertNotFound();
    $this->get($base.'18/136500/87831')->assertNotFound();
    expect(MaddraxiversumAtlas::Coellen->nativeZoom(18, 136138, 87831))->toBe(18)
        ->and(MaddraxiversumAtlas::Coellen->nativeZoom(18, 136086, 87831))->toBe(13)
        ->and(MaddraxiversumAtlas::validPosition(50.801389, 7.204444, 16, $fog))->toBeFalse();
});

test('Coellen feedback cannot unlock the atlas or cross layers', function (): void {
    $position = ['lat' => 50.938056, 'lng' => 6.956944, 'zoom' => 18, 'fog' => true];
    $this->actingAs($this->unlockedMapMember([]));
    $this->postJson('/maddraxiversum/feedback', $position + ['message' => 'Bitte den Dom prüfen.'])
        ->assertJsonValidationErrors('zoom');
    $this->actingAs($this->actingMember('Vorstand'));
    $link = app(MapFeedbackLink::class);
    $this->get($link->url($position))->assertOk()->assertDontSee('data-coellen-url');
    $url = $link->url($position, ['doyzland']);
    $query = '?'.parse_url($url, PHP_URL_QUERY);
    $this->get($url)->assertOk()->assertSee('data-coellen-url');
    $this->get('/maddraxiversum/karte/ittalya/coellen/ring'.$query)->assertOk();
    $this->get('/maddraxiversum/karte/welt/coellen/katalog'.$query)->assertForbidden();
});

test('Züri protects every plate and detail tile with the existing Suizza purchase', function (): void {
    $base = '/maddraxiversum/karte/ittalya/zueri/';
    $world = '/maddraxiversum/karte/welt/zueri/';
    $assets = ['katalog', 'uebersicht', 'panorama', 'vorschau', 'gruft', 'see', '18/137290/91808'];
    $this->actingAs($this->actingMember());
    $this->get($base.'katalog')->assertForbidden();
    $this->actingAs($this->unlockedMapMember([]));
    $this->get('/maddraxiversum')->assertDontSee('data-zueri-url')->assertSee('data-millan-url');
    foreach ($assets as $asset) {
        $this->get($base.$asset)->assertForbidden();
    }
    $this->actingAs($this->actingMember('Ehrenmitglied'));
    $this->get($base.'gruft')->assertForbidden();

    $this->actingAs($this->unlockedMapMember(['suizza']));
    $this->get('/maddraxiversum')->assertSee('data-zueri-url')->assertDontSee('data-world-zueri-url');
    $this->get($world.'katalog')->assertForbidden();
    $catalog = $this->getJson($base.'katalog')->assertOk()->assertJsonCount(26, 'places')
        ->assertJsonCount(3, 'routes')->assertJsonCount(4, 'stations')->assertJsonCount(2, 'coverage.15');
    foreach ($catalog->json('places') as $place) {
        foreach ($place['points'] as [$lng, $lat]) {
            expect(MaddraxiversumAtlas::validPosition($lat, $lng, $place['zoom']))->toBeTrue($place['title']);
        }
    }
    expect(MaddraxiversumAtlas::validPosition(47.17, 9.003, 16))->toBeFalse()
        ->and(MaddraxiversumAtlas::validPosition(47.3677, 8.5397, 18))->toBeTrue();
    $atlas = MaddraxiversumAtlas::Zueri;
    expect($atlas->nativeZoom(18, 137290, 91808))->toBe(17)
        ->and($atlas->nativeZoom(18, 137282, 91840))->toBe(16)
        ->and($atlas->nativeZoom(16, 34316, 22949))->toBe(15)
        ->and($atlas->nativeZoom(18, 137336, 91880))->toBe(13);
    foreach (['uebersicht', 'panorama', 'gruft', 'vorschau', 'see', '13/4289/2868', '15/17203/11502', '18/137290/91808', '18/137336/91880'] as $asset) {
        $response = $this->get($base.$asset)->assertOk()->assertHeader('Content-Type', 'image/webp');
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
    }
    foreach (['art', '12/2145/1435', '16/34406/23004', '19/274580/183616', '18/999999/999999'] as $asset) {
        $this->get($base.$asset)->assertNotFound();
    }
    $this->get('/maddraxiversum/karte/ittalya/millan/gruft')->assertNotFound();
});

test('Züri rechecks the approved countries and layer of each map feedback link', function (): void {
    $position = ['lat' => 47.3677, 'lng' => 8.5397, 'zoom' => 18, 'fog' => true];
    $this->actingAs($this->unlockedMapMember([]));
    $this->postJson('/maddraxiversum/feedback', $position + ['message' => 'Bitte den Zugang zur Gruft prüfen.'])
        ->assertJsonValidationErrors('zoom');
    $this->actingAs($this->actingMember('Vorstand'));
    $link = app(MapFeedbackLink::class);
    $this->get($link->url($position))->assertOk()->assertDontSee('data-zueri-url');
    $url = $link->url($position, ['suizza']);
    $query = '?'.parse_url($url, PHP_URL_QUERY);
    $this->get($url)->assertOk()->assertSee('data-zueri-url');
    $this->get('/maddraxiversum/karte/ittalya/zueri/gruft'.$query)->assertOk();
    $this->get('/maddraxiversum/karte/welt/zueri/katalog'.$query)->assertForbidden();
    $this->actingAs($this->actingMember('Admin'));
    $world = '?'.parse_url($link->url(['fog' => false] + $position), PHP_URL_QUERY);
    $this->get('/maddraxiversum/karte/welt/zueri/katalog'.$world)->assertOk();
    $this->get('/maddraxiversum/karte/ittalya/zueri/katalog'.$world)->assertForbidden();
});

test('Millan uses the base reward, private layers and a separate, bounded XYZ pyramid', function (): void {
    $base = '/maddraxiversum/karte/ittalya/millan';
    $world = '/maddraxiversum/karte/welt/millan';
    $this->actingAs($this->actingMember());
    foreach (['katalog', 'uebersicht', 'panorama', '18/137764/93820'] as $asset) {
        $this->get($base.'/'.$asset)->assertForbidden();
    }

    $this->actingAs($this->unlockedMapMember([]));
    $this->get('/maddraxiversum')->assertSee('data-millan-url')->assertDontSee('data-world-millan-url');
    $catalog = $this->getJson($base.'/katalog')->assertOk()->assertJsonCount(36, 'places');
    expect($catalog->headers->get('Cache-Control'))->toContain('private', 'no-store');
    foreach ($catalog->json('places') as $place) {
        foreach ($place['points'] as [$lng, $lat]) {
            expect(MaddraxiversumAtlas::validPosition($lat, $lng, $place['zoom']))->toBeTrue($place['title']);
        }
    }
    $this->get($world.'/katalog')->assertForbidden();
    $this->get($base.'/panorama')->assertOk()->assertHeader('Content-Type', 'image/webp');
    $this->get('/maddraxiversum/karte/ittalya/13/4305/2931')->assertNotFound();
    foreach (['12/2152/1465', '19/0/0', '13/4299/2931', '16/34444/23451', '18/137764/999999', 'art'] as $asset) {
        $this->get($base.'/'.$asset)->assertNotFound();
    }
    foreach (['13/4300/2926', '13/4309/2935', '13/4300/2935', '13/4309/2926', '18/137764/93820'] as $asset) {
        $response = $this->get($base.'/'.$asset)->assertOk()->assertHeader('Content-Type', 'image/webp');
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
        $tile = imagecreatefromstring($response->streamedContent());
        expect(imagesx($tile))->toBe(256)->and(imagesy($tile))->toBe(256);
        foreach ([[0, 0], [255, 0], [0, 255], [255, 255], [128, 128]] as [$x, $y]) {
            expect(imagecolorat($tile, $x, $y))->toBeGreaterThan(0);
        }
    }
    $this->actingAs($this->actingMember('Ehrenmitglied'));
    $image = $this->get($base.'/uebersicht')->assertOk()->assertHeader('Content-Type', 'image/webp');
    expect($image->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $dimensions = getimagesize($image->baseResponse->getFile()->getPathname());
    expect(array_slice($dimensions, 0, 2))->toBe([2304, 1792]);
});

test('Millan feedback sticks to its verified location, reviewer and permitted map layer', function (): void {
    $this->actingAs($this->unlockedMapMember([]));
    $position = ['lat' => 45.4625, 'lng' => 9.186389, 'zoom' => 18, 'fog' => true];
    foreach ([['lat' => 55], ['zoom' => 19], ['lat' => 45.583333, 'lng' => 9.266667]] as $invalid) {
        $this->postJson('/maddraxiversum/feedback', $invalid + $position + ['message' => 'Bitte den Weg zum Domo prüfen.'])
            ->assertJsonValidationErrors('zoom');
    }
    $url = app(MapFeedbackLink::class)->url(['fog' => false] + $position);
    $query = '?'.parse_url($url, PHP_URL_QUERY);
    $base = '/maddraxiversum/karte/ittalya/millan';
    $world = '/maddraxiversum/karte/welt/millan';
    $this->get($base.'/katalog'.$query)->assertForbidden();
    $this->actingAs($this->actingMember('Vorstand'));
    $this->get($url)->assertOk()->assertSee('data-millan-url')->assertDontSee('data-world-millan-url');
    $this->get($base.'/katalog'.$query)->assertOk();
    $this->get($world.'/uebersicht'.$query)->assertForbidden();
    $this->actingAs($this->actingMember('Admin'));
    $this->get($world.'/katalog'.$query)->assertOk();
    $this->get($base.'/13/4300/2926'.$query)->assertForbidden();
    $this->get(app(MapFeedbackLink::class)->url(['lat' => 0] + $position))->assertForbidden();
});

test('maddraxikon redirects to the existing member map', function (): void {
    $this->actingAs($this->actingMember('Ehrenmitglied'))
        ->get('/maddraxikon')->assertRedirectToRoute('maddraxiversum.index');
});

test('MAPDRAX omits the member breadcrumbs and keeps its page title while the member map retains breadcrumbs', function (): void {
    Config::set('app.testing_minimal_layout', false);
    $this->actingAs($this->actingMember('Ehrenmitglied'));
    $this->get(route('maddraxiversum.index'))->assertOk()
        ->assertSee('<title>MAPDRAX – Offizieller MADDRAX Fanclub e. V.</title>', false)
        ->assertDontSee('website-feedback-root')
        ->assertSee('data-map-feedback')
        ->assertSee('href="https://de.maddraxikon.com/">Maddraxikon</a>', false)
        ->assertSee('Contains OS data')
        ->assertSee('produced using Copernicus WorldDEM-30')
        ->assertSee('OpenStreetMap-Mitwirkende')
        ->assertDontSee('aria-label="Brotkrumen"', false);
    $this->get(route('mitglieder.karte'))->assertOk()
        ->assertSee('website-feedback-root')
        ->assertSee('aria-label="Brotkrumen"', false);
});

test('only members with map access can submit a valid location and suggestion', function (): void {
    Mail::fake();
    $this->postJson(route('maddraxiversum.feedback'))->assertUnauthorized();
    $this->actingAs($this->actingMember());
    $this->get('/maddraxiversum')->assertDontSee('data-map-feedback')->assertDontSee('website-feedback-root');
    $this->postJson(route('maddraxiversum.feedback'))->assertForbidden();

    $this->actingAs($this->actingMember('Ehrenmitglied'));
    $this->postJson(route('maddraxiversum.feedback'), [
        'lat' => 45, 'lng' => 10, 'zoom' => 8, 'fog' => false, 'message' => 'Bitte prüfen.',
    ])->assertForbidden();
    $this->postJson(route('maddraxiversum.feedback'), [
        'lat' => -91, 'lng' => 181, 'zoom' => 13, 'message' => 'zu kurz',
    ])->assertUnprocessable()->assertJsonValidationErrors(['lat', 'lng', 'zoom', 'message']);
    Mail::assertNothingQueued();
});

test('map feedback queues the anonymous suggestion with the precise map link and limits repeated submissions', function (): void {
    Mail::fake();
    Config::set('feedback.rate_limit_per_hour', 1);
    $sender = $this->actingMember('Ehrenmitglied');
    $this->actingAs($sender);
    $this->mock(FeedbackRecipientResolver::class)->shouldReceive('resolve')->once()->andReturn(['admin@example.org']);
    $data = ['lat' => 45.515, 'lng' => 10.61, 'zoom' => 8, 'message' => 'Bitte den Gaadasee beschriften.'];
    $this->postJson(route('maddraxiversum.feedback'), $data)->assertOk()->assertJson(['sent' => true]);
    $this->postJson(route('maddraxiversum.feedback'), $data)->assertTooManyRequests();
    Mail::assertQueued(WebsiteFeedbackReceived::class, 1);
    $this->assertDatabaseMissing('page_visits', ['user_id' => $sender->id, 'path' => '/maddraxiversum/feedback']);
    $this->assertDatabaseMissing('member_client_snapshots', ['user_id' => $sender->id]);
    $this->get(route('maddraxiversum.index'))->assertOk();
    $this->assertDatabaseHas('page_visits', ['user_id' => $sender->id, 'path' => '/maddraxiversum']);
    Mail::assertQueued(WebsiteFeedbackReceived::class, function (WebsiteFeedbackReceived $mail) use ($data): bool {
        return $mail->hasTo('admin@example.org')
            && $mail->feedback->isAnonymous()
            && str_contains($mail->feedback->message, $data['message'])
            && str_contains($mail->feedback->message, '45.515000, 10.610000 · Zoomstufe 8')
            && str_starts_with($mail->feedback->pageUrl, route('maddraxiversum.index').'?review=');
    });
});

test('map feedback reserves the last attempt before delivery and restores it on failure', function (): void {
    Config::set('feedback.rate_limit_per_hour', 1);
    $sender = $this->actingMember('Ehrenmitglied');
    $this->actingAs($sender);
    $data = ['lat' => 45, 'lng' => 10, 'zoom' => 8, 'message' => 'Bitte prüfen.'];
    $this->mock(FeedbackRecipientResolver::class)->shouldReceive('resolve')->andReturn([], ['admin@example.org']);
    $this->mock(FeedbackDeliveryService::class)->shouldReceive('queue')->twice()
        ->andReturnUsing(function () use ($sender): bool {
            expect(app(FeedbackSubmissionThrottle::class)->reserve($sender))->toBeNull();

            return false;
        }, static fn (): bool => true);
    $this->postJson(route('maddraxiversum.feedback'), $data)->assertServiceUnavailable();
    $this->postJson(route('maddraxiversum.feedback'), $data)->assertServiceUnavailable();
    $this->postJson(route('maddraxiversum.feedback'), $data)->assertOk();
    $this->postJson(route('maddraxiversum.feedback'), $data)->assertTooManyRequests();
});

test('partially queued map feedback succeeds and keeps its hourly slot', function (): void {
    Config::set('feedback.rate_limit_per_hour', 1);
    $this->actingAs($this->actingMember('Ehrenmitglied'));
    $this->mock(FeedbackRecipientResolver::class)->shouldReceive('resolve')->once()
        ->andReturn(['admin@example.org', 'vorstand@example.org']);
    Mail::shouldReceive('to')->twice()->andReturnSelf();
    Mail::shouldReceive('queue')->once()->andReturnNull();
    Mail::shouldReceive('queue')->once()->andThrow(new \RuntimeException('Second mail failed'));

    $data = ['lat' => 45, 'lng' => 10, 'zoom' => 8, 'message' => 'Bitte den Gaadasee beschriften.'];
    $this->postJson(route('maddraxiversum.feedback'), $data)->assertOk()->assertJson(['sent' => true]);
    $this->postJson(route('maddraxiversum.feedback'), $data)->assertTooManyRequests();
});

test('a map feedback link grants its recipients only the reported layer without unlocking the reward', function (string $role): void {
    Mail::fake();
    $recipient = $this->actingMember($role);
    $sender = $this->actingMember('Ehrenmitglied');
    $position = ['lat' => 45.515, 'lng' => 10.61, 'zoom' => 8, 'fog' => true];
    $this->actingAs($sender)->postJson(route('maddraxiversum.feedback'), $position + ['message' => 'Bitte den Gaadasee beschriften.'])->assertOk();
    $mail = Mail::queued(WebsiteFeedbackReceived::class)->first(fn ($mail) => $mail->hasTo($recipient->email));
    $url = $mail->feedback->pageUrl;
    $query = '?'.parse_url($url, PHP_URL_QUERY);
    $this->actingAs($recipient)->get('/maddraxiversum')->assertViewHas('showMap', false);
    $this->get($url)->assertOk()->assertViewHas('review', $position)->assertViewHas('showMap', true)
        ->assertSee('data-feedback-position')->assertDontSee('data-map-feedback')->assertDontSee('data-world-tile-url')
        ->assertDontSee('data-country-offers')->assertDontSee('data-country-dialog')->assertDontSee('Züri')
        ->assertSee(route('maddraxiversum.labels', 'ittalya').$query, false);
    $this->get('/maddraxiversum/karte/ittalya/0/0/0'.$query)->assertOk();
    $this->getJson(route('maddraxiversum.labels', 'ittalya').$query)->assertOk();
    $this->getJson(route('maddraxiversum.journeys', 'ittalya').$query)->assertOk();
    $this->get('/maddraxiversum/karte/welt/0/0/0'.$query)->assertForbidden();
    $this->get('/maddraxiversum/karte/ittalya/0/0/0')->assertForbidden();
    $this->postJson(route('maddraxiversum.feedback').$query, $position)->assertForbidden();
    $this->postJson(route('maddraxiversum.purchase', 'sveedi').$query, ['cost' => 25])->assertForbidden();
    $this->get('/maddraxiversum?review=invalid')->assertForbidden();
    $this->actingAs($this->actingMember('Kassenwart'))->get($url)->assertForbidden();
    $this->get('/maddraxiversum/karte/ittalya/0/0/0'.$query)->assertForbidden();
})->with(['Admin', 'Vorstand']);

test('a report preserves the countries unlocked by the sender on every layer independently of recipient purchases', function (): void {
    Mail::fake();
    $board = $this->actingMember('Vorstand');
    $admin = $this->actingMember('Admin', 120);
    $sender = $this->unlockedMapMember(['sveedi']);
    $this->purchaseMaddraxiversumReward($admin);
    $service = app(RewardService::class);
    $service->purchaseReward($admin, Reward::where('slug', 'maddraxiversum-suizza')->sole());
    $position = ['lat' => 56.05513, 'lng' => 15.58062, 'zoom' => 12, 'fog' => true];
    $this->actingAs($sender)->postJson(route('maddraxiversum.feedback'), $position + [
        'message' => 'Bitte die Dreizehn Inseln prüfen.', 'countries' => ['doyzland', 'suizza'],
    ])->assertOk();
    $url = Mail::queued(WebsiteFeedbackReceived::class)->first()->feedback->pageUrl;
    $query = '?'.parse_url($url, PHP_URL_QUERY).'&countries[]=suizza';
    $service->refundPurchase(RewardPurchase::where('user_id', $sender->id)->sole(), $admin);
    $this->get('/maddraxiversum')->assertDontSee('Upsalaa');
    $this->mock(MaddraxikonApiClient::class)->shouldReceive('mapCities')->once()->andReturn([
        'Dreizehn Inseln' => ['printouts' => ['Koordinaten' => [['lat' => 56.05513, 'lon' => 15.58062]]]],
        'Züri' => ['printouts' => ['Koordinaten' => [['lat' => 47.37174, 'lon' => 8.54226]]]],
    ]);

    foreach ([$board, $admin] as $recipient) {
        $page = $this->actingAs($recipient)->get('/maddraxiversum'.$query)->assertOk()
            ->assertViewHas('review', $position)->assertSee('Upsalaa')->assertDontSee('Züri')->assertDontSee('Beelinn')
            ->assertDontSee('data-country-offers')->assertDontSee('data-world-tile-url')->assertDontSee('data-map-feedback');
        $tile = $this->get('/maddraxiversum/karte/ittalya/12/2224/1277'.$query)->assertOk();
        $labels = $this->getJson(route('maddraxiversum.labels', 'ittalya').$query)->assertOk();
        $journeys = $this->getJson(route('maddraxiversum.journeys', 'ittalya').$query)->assertOk();
        expect(imagecolorat(imagecreatefromstring($tile->streamedContent()), 212, 250))->not->toBe(0)
            ->and(array_column($labels->json('levels.10'), 'name'))->toContain('Dreizehn Inseln')->not->toContain('Sylt')->not->toContain('Suizza')
            ->and(array_column($journeys->json('books'), 'number'))->toContain(24)->not->toContain(8)->not->toContain(9);
        if ($recipient === $admin) {
            $page->assertSee('Wiki-Städte')->assertSee(url('maddraxikon-staedte').'?'.parse_url($url, PHP_URL_QUERY), false);
            $this->getJson('/maddraxikon-staedte'.$query)->assertOk()->assertJsonCount(1, 'query.results')
                ->assertJsonPath('query.results.Dreizehn Inseln.visibleWithFog', true);
        } else {
            $page->assertDontSee('Wiki-Städte')->assertDontSee('maddraxikon-staedte');
            $this->getJson('/maddraxikon-staedte'.$query)->assertForbidden();
        }
        $this->get('/maddraxiversum/karte/welt/0/0/0'.$query)->assertForbidden();
        $this->postJson(route('maddraxiversum.feedback').$query, $position)->assertForbidden();
    }

    $this->actingAs($board)->get('/maddraxiversum')->assertViewHas('showMap', false);
    $this->assertDatabaseMissing('reward_purchases', ['user_id' => $board->id]);
    expect(MaddraxiversumAccess::forUser($admin)->countries())->toBe(['suizza']);
});

test('legacy feedback links show the starter map and invalid country lists are refused', function (): void {
    $this->actingAs($this->actingMember('Vorstand'));
    $url = static fn (array $extra) => route('maddraxiversum.index', [
        'review' => Crypt::encryptString(json_encode($extra + [
            'map_feedback' => ['lat' => 45, 'lng' => 10, 'zoom' => 6, 'fog' => true],
        ], JSON_THROW_ON_ERROR)),
    ]);
    $this->get($url([]))->assertOk()->assertSee('Rooma')->assertDontSee('Züri');
    $this->get($url(['map_feedback' => null]))->assertForbidden();
    $this->get($url(['map_feedback' => ['lat' => 45, 'lng' => 10, 'zoom' => 6, 'fog' => 0]]))->assertForbidden();
    foreach ([null, 'suizza', ['world'], [['suizza']], ['suizza' => true]] as $countries) {
        $this->get($url(['countries' => $countries]))->assertForbidden();
    }
});

test('map feedback from an authorized world view retains the layer, position and zoom', function (): void {
    Mail::fake();
    $sender = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($sender);
    $position = ['lat' => -33.87, 'lng' => 151.21, 'zoom' => 6, 'fog' => false];
    $this->actingAs($sender)->postJson(route('maddraxiversum.feedback'), $position + ['message' => 'Bitte diese Insel prüfen.'])->assertOk();
    $url = Mail::queued(WebsiteFeedbackReceived::class)->first()->feedback->pageUrl;
    $this->actingAs($this->actingMember('Admin'))->get($url)
        ->assertViewHas('review', $position)->assertSee('data-world-tile-url')->assertDontSee('data-maddraxiversum-fog');
    $query = '?'.parse_url($url, PHP_URL_QUERY);
    $this->get('/maddraxiversum/karte/welt/0/0/0'.$query)->assertOk();
    $this->get('/maddraxiversum/karte/ittalya/0/0/0'.$query)->assertForbidden();
    $this->get('/maddraxiversum/karte/welt/0/0/0')->assertForbidden();

    $position['fog'] = true;
    $this->actingAs($this->actingMember('Vorstand'))->get($url.'&fog=0')
        ->assertViewHas('review', $position)->assertDontSee('data-world-tile-url')->assertDontSee('data-maddraxiversum-fog');
    $this->get('/maddraxiversum/karte/ittalya/0/0/0'.$query)->assertOk();
    $this->get('/maddraxiversum/karte/welt/0/0/0'.$query)->assertForbidden();
    $this->getJson(route('maddraxiversum.labels', 'welt').$query)->assertForbidden();
    $this->getJson(route('maddraxiversum.journeys', 'welt').$query)->assertForbidden();
});

test('index shows map when user has unlocked reward', function (): void {
    $user = $this->actingMember('Mitglied', 15);
    $this->purchaseMaddraxiversumReward($user);
    $this->actingAs($user);
    $response = $this->get('/maddraxiversum');
    $response->assertOk();
    $response->assertViewIs('maddraxiversum.index');
    $response->assertViewHas('showMap', true);
    $response->assertSee('data-tile-url="'.url('maddraxiversum/karte/ittalya/{z}/{x}/{y}').'"', false)
        ->assertSee('data-max-zoom="12"', false)
        ->assertSee('data-world-zoom="6"', false)
        ->assertSee('data-maddraxiversum-labels checked', false)
        ->assertSee('data-maddraxiversum-cities checked', false)
        ->assertDontSee('data-maddraxiversum-wiki-cities')
        ->assertDontSee('maddraxikon-staedte')
        ->assertSee('aria-controls="map-settings"', false)
        ->assertSee('data-place-filter="tech"', false)
        ->assertSee('data-place-filter="bunker"', false)
        ->assertSee('data-sea-zoom="9"', false)
        ->assertSee('data-place-filter="hydritenorte"', false)
        ->assertSee('data-place-filter="hydrit"', false)
        ->assertSee('data-place-filter="abandoned"', false)
        ->assertSee('data-place-filter="station"', false)
        ->assertSee('Grotta Gigante')
        ->assertDontSee('Ortsregister')
        ->assertDontSee('Relief 2556')
        ->assertSee('data-maddraxiversum-journeys checked', false)
        ->assertDontSee('data-journey-view')
        ->assertDontSee('Atlantikübersicht')
        ->assertSee('data-journeys-url="'.route('maddraxiversum.journeys', 'ittalya').'"', false)
        ->assertDontSee('data-world-journeys-url')
        ->assertSee('data-labels-url="'.route('maddraxiversum.labels', 'ittalya').'"', false)
        ->assertDontSee('data-world-labels-url')
        ->assertDontSee('data-world-tile-url')
        ->assertDontSee('data-maddraxiversum-fog');
});

test('each mapped place has one marker and safe label positions at every detail zoom', function (): void {
    $fog = new MaddraxiversumFog(array_keys(MaddraxiversumAccess::COUNTRIES));
    $service = new MaddraxiversumPlaces($fog);
    $places = collect($service->catalog(true));
    expect($places)->toHaveCount(271)
        ->and($places->where('visibleWithFog', true))->toHaveCount(231)
        ->and($places->unique('name'))->toHaveCount(271)
        ->and($places->countBy('type')->all())->toMatchArray([
            'city' => 121, 'ruin' => 67, 'history' => 15, 'site' => 7, 'water' => 3, 'cave' => 1, 'bunker' => 31, 'tech' => 1,
            'hydrit' => 14, 'abandoned' => 3, 'station' => 8,
        ])
        ->and($places->countBy('minZoom')->all())->toMatchArray([6 => 2, 7 => 50, 8 => 67, 9 => 46, 10 => 50, 11 => 12, 12 => 44])
        ->and($places->firstWhere('name', 'Neu-Drytor'))->toMatchArray(['type' => 'hydrit', 'lat' => 25.04375, 'lon' => -45.71458])
        ->and($places->firstWhere('name', 'En’jak'))->toMatchArray(['type' => 'station', 'minZoom' => 9])
        ->and($places->firstWhere('name', 'Amerdaam'))->toMatchArray(['type' => 'water'])
        ->and($places->where('type', 'abandoned')->pluck('name')->all())->toEqualCanonicalizing(['Drytor', 'Dykan', 'Gilam’esh’gad'])
        ->and($places->firstWhere('name', 'Bunker Kalskroona'))->toBeNull()
        ->and($places->firstWhere('name', 'Göteborg'))->toMatchArray(['type' => 'ruin', 'minZoom' => 8])
        ->and($places->firstWhere('name', 'Upsalaa'))->toMatchArray(['minZoom' => 9, 'nearby' => ['Gustaavs-Bunker']])
        ->and($places->firstWhere('name', 'Kalskroona')['nearby'])->toBe(['Erdhütte des Feuerrohrpriesters'])
        ->and($places->firstWhere('name', 'Erdhütte des Feuerrohrpriesters')['layouts'][12])
        ->toMatchArray(['height' => 63, 'wrapAfter' => 2])->not->toHaveKey('offset')
        ->and($places->firstWhere('name', 'Königsfestung'))->toMatchArray(['minZoom' => 10, 'detailTarget' => 'inselnBurg'])
        ->and($places->firstWhere('name', 'Hauptsiedlung'))->toMatchArray(['aliases' => ['Dorf am Palast'], 'detailTarget' => 'inselnDorf'])
        ->and($places->firstWhere('name', 'Dorf an der Landzunge'))->toMatchArray(['lat' => 55.7659538, 'lon' => 15.9602873, 'minZoom' => 11])
        ->and($places->firstWhere('name', 'Befestigte Hauptsiedlung'))->toMatchArray(['category' => 'Siedlung', 'minZoom' => 12])
        ->and(data_get($places->firstWhere('name', 'Bunker Kopenhagen'), 'layouts.12.offset'))->toBe([68, 60])
        ->and($places->firstWhere('name', 'Züri')['minZoom'])->toBe(7)
        ->and($places->firstWhere('name', 'Züri')['type'])->toBe('ruin')
        ->and($places->firstWhere('name', 'Geneeva')['type'])->toBe('city')
        ->and($places->firstWhere('name', 'Baasel')['type'])->toBe('ruin')
        ->and($places->firstWhere('name', 'Berlin')['aliases'])->toContain('Beelinn')
        ->and($places->firstWhere('name', 'Coellen')['type'])->toBe('city')
        ->and($places->firstWhere('name', 'Lybekk')['type'])->toBe('water')
        ->and($places->firstWhere('name', 'Bunker Tysburk')['layouts'][12]['offset'])->toBe([72, 35])
        ->and($places->where('name', 'Bryssels'))->toHaveCount(1)
        ->and($places->firstWhere('name', 'Bryssels'))->toMatchArray([
            'type' => 'city', 'category' => 'Dorf', 'minZoom' => 7,
            'lat' => 50.895, 'lon' => 4.341, 'detailTarget' => 'bryssels',
        ])
        ->and($places->firstWhere('name', 'Antwerpen'))->toMatchArray(['type' => 'ruin', 'minZoom' => 8])
        ->and($places->firstWhere('name', 'Moong'))->toMatchArray(['category' => 'Dorf', 'minZoom' => 10, 'nearby' => ['Milans Bunker']])
        ->and($places->firstWhere('name', 'Milans Bunker'))->toMatchArray(['type' => 'bunker', 'minZoom' => 12])
        ->and($places->firstWhere('name', 'Ostende'))->toBeNull()
        ->and($places->firstWhere('name', 'Parii'))->toMatchArray(['type' => 'ruin', 'minZoom' => 7])
        ->and($places->firstWhere('name', 'Niec'))->toMatchArray(['type' => 'history', 'minZoom' => 10])
        ->and($places->firstWhere('name', 'Le Havre'))->toMatchArray(['type' => 'ruin', 'nearby' => ['Bunker Le Havre']])
        ->and($places->firstWhere('name', 'Bunker Le Havre'))->toMatchArray(['type' => 'bunker', 'minZoom' => 12])
        ->and($places->firstWhere('name', 'Liion')['nearby'])->toBe(['St. Genis Laval'])
        ->and($places->firstWhere('name', 'St. Genis Laval'))->toMatchArray(['type' => 'tech', 'minZoom' => 12])
        ->and($places->firstWhere('name', 'Landán'))->toMatchArray(['type' => 'ruin', 'minZoom' => 7, 'nearby' => ['Bunker London']])
        ->and($places->firstWhere('name', 'Plymeth')['nearby'])->toBe(['Subplymouth I', 'Subplymouth II'])
        ->and($places->firstWhere('name', 'Bedford')['type'])->toBe('history')
        ->and($places->firstWhere('name', 'Dorf der Technos'))->toMatchArray(['category' => 'Dorf', 'minZoom' => 10, 'type' => 'city'])
        ->and($places->firstWhere('name', 'Bunker Salisbury'))->toMatchArray(['lat' => 51.17889, 'lon' => -1.82611, 'minZoom' => 12])
        ->and($places->where('type', 'bunker')->pluck('name')->all())->toEqualCanonicalizing([
            'Bunker de Broglies', 'Schutzraum Russin', 'Marienthal', 'Hardt-Bunker', 'Neue Speicherstadt',
            'Bunker Lybekk', 'Orguudoos Höllentor', 'Bunker Tysburk', 'Bunker bei Laabsisch', 'Milans Bunker', 'Bunker Le Havre',
            'Bunker London', 'Bunker Salisbury', 'Bunker Leeds', 'Bunker Birmingham', 'Bunker Sureei', 'Subplymouth I', 'Subplymouth II',
            'Bunker der Keloids', 'Bunker Kopenhagen', 'Erdhütte des Feuerrohrpriesters', 'Gustaavs-Bunker',
            'Bunker Marsh Island', 'Bunker Canaral', 'New City Hall', 'Calypso', 'Grancentation',
            'Bunker von Singapur', 'Bunker der Alten', 'Schutzraum', 'Pentagon-Bunker',
        ])
        ->and($places->firstWhere('name', 'Rooma')['history'][2549]['name'])->toBe('Rom');

    $port = $places->firstWhere('name', 'Sainpeert')['layouts'];
    expect($port[8])->not->toHaveKey('offset')
        ->and($port[11]['offset'])->toBe([-43, -15])
        ->and($port[12])->not->toHaveKey('offset');

    foreach ($places as $place) {
        expect($place['url'])->toStartWith('https://de.maddraxikon.com/index.php?title=')->toContain('&oldid=')
            ->and($place['source'])->not->toBeEmpty()
            ->and(array_keys($place['layouts']))->toBe(range($place['minZoom'], 12));
        foreach ($place['layouts'] as $zoom => $layout) {
            if (! $place['visibleWithFog']) {
                expect($layout['fogAnchors'])->toBe([]);
            } elseif (($place['name'] === 'Neu-Martok’shimre' && $zoom === 8) || $place['name'] === 'Sisco South'
                || ($place['name'] === 'Waashton' && $zoom < 10)) {
                // In diesen schmalen Ausschnitten passt nur das Zeichen in die Freigabe.
                expect($layout)->toHaveKey('fogAnchors', [])
                    ->and($place['visibleWithFog'])->toBeTrue();
            } else {
                expect($layout['fogAnchors'])->not->toBeEmpty();
            }
            [$dx, $dy] = $layout['offset'] ?? [0, 0];
            foreach ($layout['fogAnchors'] as [$x, $y]) {
                expect($fog->revealsLabel($place['lat'], $place['lon'], $zoom, $layout['width'], $layout['height'], $x - $dx, $y - $dy))->toBeTrue();
            }
        }
    }

    Event::fake([CacheHit::class]);
    expect($service->catalog(true))->toBe($places->all());
    Event::assertDispatched(CacheHit::class, fn ($event) => str_starts_with($event->key, 'maddraxiversum.places.'));
});

test('the Maddraxiversum base map has a complete set of 256 pixel PNG tiles', function (): void {
    foreach (range(0, 6) as $zoom) {
        $side = 2 ** $zoom;
        for ($x = 0; $x < $side; $x++) {
            for ($y = 0; $y < $side; $y++) {
                $this->assertFileDoesNotExist(public_path("tiles/maddraxiversum/{$zoom}/{$x}/{$y}.png"));
                $path = resource_path("maps/maddraxiversum/{$zoom}/{$x}/{$y}.png");
                $this->assertFileExists($path);
                $image = getimagesize($path);
                $this->assertNotFalse($image, $path);
                $this->assertSame([256, 256, IMAGETYPE_PNG], array_slice($image, 0, 3), $path);
            }
        }
    }
});

test('each detail catalogue covers every zoom through 12 and references private map blocks', function (string $region): void {
    $directory = resource_path("maps/maddraxiversum/{$region}");
    $coverage = json_decode(file_get_contents($directory.'/coverage.json'), true, flags: JSON_THROW_ON_ERROR);
    expect(array_keys($coverage))->toBe(range(7, 12));
    foreach ($coverage as $z => $rows) {
        $blocks = [];
        foreach ($rows as $y => $ranges) {
            foreach (array_chunk($ranges, 2) as [$start, $end]) {
                expect($start)->toBeLessThanOrEqual($end);
                for ($x = $start; $x <= $end; $x++) {
                    $blocks[intdiv($x, 4).'/'.intdiv($y, 4)] = true;
                }
            }
        }
        foreach (array_keys($blocks) as $block) {
            $path = "{$directory}/{$z}/{$block}.webp";
            $this->assertSame([1024, 1024, IMAGETYPE_WEBP], array_slice(getimagesize($path), 0, 3), $path);
        }
    }
})->with(['ittalya', 'suizza', 'doyzland', 'beljeq', 'fraace', 'britana', 'alanta', 'sveedi', 'thul-izela', 'new-york', 'new-jersey', 'sylvaania', 'district-of-columbia', 'nordmeer', 'pazifa', 'midaa', 'randmeere']);

test('low zoom tiles reuse the rendered PNG only after authorization and for matching source, coordinates and fog', function (): void {
    $owner = $this->unlockedMapMember(['doyzland']);
    $other = $this->unlockedMapMember(['doyzland']);
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $url = '/maddraxiversum/karte/ittalya/6/33/21';
    $writes = $hits = [];
    Event::listen(KeyWritten::class, static function (KeyWritten $event) use (&$writes): void {
        if (str_starts_with($event->key, 'maddraxiversum.tiles.fog.')) {
            $writes[] = $event->key;
        }
    });
    Event::listen(CacheHit::class, static function (CacheHit $event) use (&$hits): void {
        if (str_starts_with($event->key, 'maddraxiversum.tiles.fog.')) {
            $hits[] = $event->key;
        }
    });

    $cold = $this->actingAs($owner)->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
    $warm = $this->actingAs($other)->get($url)->assertOk()->assertHeader('Content-Type', 'image/png');
    $this->actingAs($this->actingMember())->get($url)->assertForbidden();
    $this->actingAs($admin)->get('/maddraxiversum/karte/welt/6/33/21')->assertOk();
    $base = $this->get($url)->assertOk();
    $png = $cold->streamedContent();
    expect($warm->streamedContent())->toBe($png)
        ->and($base->streamedContent())->not->toBe($png)
        ->and($cold->headers->get('Cache-Control'))->toContain('private', 'no-store')
        ->and($warm->headers->get('Cache-Control'))->toContain('private', 'no-store')
        ->and($writes)->toHaveCount(2)->and($hits)->toBe([$writes[0]]);

    // Gleicher Inhalt an zwei Positionen und geänderte Bytes am alten Pfad.
    $source = file_get_contents(resource_path('maps/maddraxiversum/6/33/22.png'));
    $files = File::partialMock();
    $files->shouldReceive('get')->with(resource_path('maps/maddraxiversum/6/33/21.png'))->andReturn($source);
    $changed = $this->actingAs($owner)->get($url)->assertOk()->streamedContent();
    $this->get('/maddraxiversum/karte/ittalya/6/33/22')->assertOk();
    $polygon = resource_path('maps/maddraxiversum/doyzland.json');
    $files->shouldReceive('get')->with($polygon)->andReturn(file_get_contents($polygon)."\n");
    $this->get($url)->assertOk();
    expect($changed)->not->toBe($png)
        ->and(array_unique($writes))->toHaveCount(5)
        ->and($hits)->toHaveCount(1);
});

test('all six detail levels return the right 256 pixel crop under the fog', function (string $region, array $samples): void {
    $this->actingAs($this->unlockedMapMember(isset(MaddraxiversumAccess::COUNTRIES[$region]) ? [$region] : []));
    foreach ($samples as [$z, $x, $y, $u, $v]) {
        $response = $this->get("/maddraxiversum/karte/ittalya/{$z}/{$x}/{$y}")->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
        $tile = imagecreatefromstring($response->streamedContent());
        $block = imagecreatefromwebp(resource_path("maps/maddraxiversum/{$region}/{$z}/".intdiv($x, 4).'/'.intdiv($y, 4).'.webp'));
        $pixel = imagecolorat($tile, $u, $v);
        // Jamaika und die französische Seite des Kleinen Meers.
        if (in_array([$z, $x], [[12, 1174], [12, 2122]], true)) {
            expect($pixel)->toBe(0);

            continue;
        }
        expect([imagesx($tile), imagesy($tile)])->toBe([256, 256])
            ->and($pixel)->toBeGreaterThan(0)->toBeLessThan(1 << 24)
            ->and($pixel)->toBe(imagecolorat($block, ($x % 4) * 256 + $u, ($y % 4) * 256 + $v));
    }
    $this->get("/maddraxiversum/karte/welt/{$z}/{$x}/{$y}")->assertForbidden();
})->with([
    'Aadrya, Man, Kirkall-Kaverne, Majooca, Koos, Männerinsel und Südsumpf' => ['randmeere', [
        [7, 70, 47, 10, 118], [8, 140, 94, 21, 236], [9, 280, 189, 43, 217],
        [10, 560, 379, 87, 179], [11, 1120, 759, 175, 103], [12, 2241, 1518, 95, 206],
        [12, 1993, 1314, 171, 71], [12, 1986, 1281, 230, 150], [12, 2083, 1551, 247, 76],
        [12, 2358, 1595, 180, 254], [12, 2653, 1597, 41, 30], [12, 2426, 1483, 169, 209],
        [12, 2218, 1291, 80, 81], [12, 2185, 1525, 78, 14], [12, 1994, 1368, 198, 20],
    ]],
    'Vesuv, Rooma, Saadina, Zilija und die kleinen Inseln' => ['ittalya', [
        [7, 69, 48, 33, 19], [8, 138, 96, 66, 38], [9, 276, 192, 132, 76],
        [10, 553, 384, 8, 153], [11, 1106, 769, 17, 50], [12, 2212, 1538, 34, 100],
        [12, 2190, 1522, 8, 74], [12, 2153, 1550, 208, 169], [12, 2209, 1585, 144, 253],
        [12, 2184, 1597, 107, 33], [12, 2191, 1615, 92, 79],
    ]],
    'Zürichsee, Kleines Meer, Eisgebirge und Großer Fluss' => ['suizza', [
        [7, 67, 44, 11, 216], [8, 134, 89, 23, 176], [9, 268, 179, 46, 96],
        [10, 536, 358, 92, 193], [11, 1072, 717, 184, 130], [12, 2145, 1435, 112, 5],
        [12, 2122, 1450, 11, 45], [12, 2139, 1448, 136, 223], [12, 2141, 1430, 143, 133],
    ]],
    'Laacher See, Berlin, Ruupod und Ambuur' => ['doyzland', [
        [7, 66, 43, 149, 46], [8, 133, 86, 42, 92], [9, 266, 172, 85, 184],
        [10, 532, 345, 171, 113], [11, 1065, 690, 87, 227], [12, 2130, 1381, 174, 198],
        [12, 2200, 1343, 132, 77], [12, 2124, 1363, 233, 112], [12, 2161, 1323, 169, 208],
    ]],
    'Bryssels, Antwerpen, Moong, Milans Bunker und die Küste bei Ostende' => ['beljeq', [
        [7, 65, 42, 141, 240], [8, 131, 85, 32, 117], [9, 262, 171, 52, 194],
        [10, 523, 345, 59, 68], [11, 1040, 683, 127, 169], [12, 2094, 1380, 33, 224],
        [12, 2080, 1367, 254, 82], [12, 2098, 1367, 15, 82], [12, 2097, 1373, 100, 37],
        [12, 2097, 1374, 164, 19],
    ]],
    'Parii, beide Bunker, die Küsten und Kosikaa' => ['fraace', [
        [7, 64, 44, 214, 9], [8, 129, 88, 172, 18], [9, 259, 176, 88, 36],
        [10, 518, 352, 176, 72], [11, 1037, 704, 96, 145], [12, 2074, 1409, 193, 35],
        [12, 2069, 1372, 28, 50], [12, 2109, 1500, 43, 114], [12, 2041, 1476, 104, 10],
        [12, 2049, 1398, 57, 12], [12, 2049, 1397, 96, 246], [12, 2102, 1462, 139, 41],
        [12, 1996, 1417, 233, 87], [12, 2151, 1518, 137, 52],
    ]],
    'Landán, Waals, die Ostküste, Subplymouth und Guunsay' => ['britana', [
        [7, 63, 42, 244, 143], [8, 127, 85, 233, 31], [9, 255, 170, 211, 62],
        [10, 511, 340, 166, 125], [11, 1023, 680, 77, 251], [12, 2046, 1361, 155, 246],
        [12, 2046, 1361, 254, 230], [12, 1995, 1328, 73, 106], [12, 2049, 1336, 247, 214],
        [12, 2000, 1382, 220, 107], [12, 2001, 1382, 89, 6], [12, 2019, 1398, 64, 195],
    ]],
    'New York, Hochland, Nigaara Falls, Long Island und Nuu’ork' => ['new-york', [
        [7, 37, 47, 39, 18], [8, 72, 94, 158, 40], [9, 150, 186, 182, 49],
        [10, 300, 380, 81, 7], [11, 603, 764, 17, 26], [12, 1206, 1487, 165, 108],
        [12, 1148, 1503, 75, 223], [12, 1211, 1540, 145, 242], [12, 1206, 1539, 77, 106],
        [12, 1205, 1540, 137, 94],
    ]],
    'New Jersey, Atlantic City, Avalon, Perth Amboy, Waldpiste und Hochland' => ['new-jersey', [
        [7, 37, 48, 136, 191], [8, 75, 97, 16, 126], [9, 150, 194, 32, 253],
        [10, 300, 389, 65, 251], [11, 600, 779, 131, 247], [12, 1201, 1559, 6, 239],
        [12, 1198, 1563, 103, 65], [12, 1203, 1543, 5, 27], [12, 1198, 1557, 198, 71],
        [12, 1201, 1534, 9, 9], [12, 1193, 1552, 86, 15],
    ]],
    'Nordmeer, Byorn, Tromsoy, Eilov Duum und Torkur' => ['nordmeer', [
        [7, 1, 35, 156, 193], [8, 141, 46, 131, 187], [9, 283, 93, 6, 118],
        [10, 565, 232, 235, 11], [11, 1195, 261, 138, 77], [12, 51, 1144, 130, 37],
        [12, 2263, 928, 172, 45], [12, 2264, 747, 48, 177], [12, 2391, 522, 20, 155],
    ]],
    'Waashton, die Ufer des Potomac und Mayfair' => ['district-of-columbia', [
        [7, 36, 48, 155, 247], [8, 73, 97, 55, 239], [9, 146, 195, 111, 222],
        [10, 292, 391, 223, 188], [11, 585, 783, 191, 120], [12, 1171, 1566, 126, 241],
        [12, 1171, 1567, 70, 74], [12, 1171, 1566, 66, 222], [12, 1171, 1567, 132, 22],
        [12, 1172, 1566, 127, 213], [12, 1171, 1567, 240, 66], [12, 1171, 1567, 123, 145],
    ]],
    'Sylvaania, Ruinenstädte und Schauplätze in den Alleghenys' => ['sylvaania', [
        [7, 36, 48, 12, 115], [8, 72, 96, 24, 230], [9, 144, 193, 48, 204],
        [10, 288, 387, 96, 152], [11, 576, 775, 192, 49], [12, 1192, 1551, 205, 94],
        [12, 1137, 1544, 211, 24], [12, 1156, 1542, 10, 237], [12, 1153, 1550, 128, 98],
        [12, 1154, 1548, 208, 224], [12, 1148, 1550, 44, 100], [12, 1161, 1553, 26, 129],
        [12, 1157, 1550, 242, 243], [12, 1153, 1550, 63, 31], [12, 1153, 1550, 148, 146],
        [12, 1156, 1549, 22, 193], [12, 1156, 1553, 79, 60],
    ]],
    'Pazifa-See, Marianengraben, Küsten, Inseln und versunkene Schauplätze' => ['pazifa', [
        [7, 114, 59, 179, 238], [8, 229, 119, 103, 221], [9, 458, 239, 206, 186],
        [10, 917, 479, 157, 116], [11, 1835, 958, 59, 232], [12, 655, 1582, 80, 241],
        [12, 655, 1585, 80, 14], [12, 3670, 1917, 119, 209], [12, 3670, 1918, 155, 17],
        [12, 251, 1799, 231, 172], [12, 4017, 2475, 35, 57], [12, 3379, 2112, 255, 254],
        [12, 3994, 1612, 142, 37], [12, 3655, 1972, 179, 148], [12, 358, 2185, 218, 118],
        [12, 3552, 1987, 94, 39], [12, 1012, 2058, 188, 247], [12, 1050, 2050, 104, 227],
        [12, 262, 1801, 95, 195], [12, 4017, 2475, 202, 196],
    ]],
    'Midaa-See, Hydritenorte, Inseln, Schelfland und Arkta' => ['midaa', [
        [7, 107, 69, 86, 50], [8, 214, 138, 172, 100], [9, 429, 276, 88, 201],
        [10, 858, 553, 177, 147], [11, 1717, 1107, 99, 38], [12, 3434, 2214, 199, 76],
        [12, 1044, 3124, 0, 0], [12, 2500, 2094, 33, 82], [12, 2505, 2081, 135, 114],
        [12, 3229, 2032, 91, 190], [12, 3304, 2114, 154, 221], [12, 3447, 2188, 37, 88],
        [12, 3463, 2224, 107, 32], [12, 3465, 2224, 29, 231], [12, 3249, 2167, 225, 218],
        [12, 3431, 2169, 71, 134], [12, 3945, 3519, 149, 16], [12, 3946, 3517, 234, 135],
        [12, 3954, 3524, 1, 205], [12, 3952, 3524, 105, 134], [12, 3948, 3519, 78, 242],
        [12, 3947, 3461, 211, 174], [12, 2843, 2695, 5, 133], [12, 2809, 1757, 248, 108],
        [12, 2872, 2131, 9, 190], [12, 2884, 2000, 114, 131],
    ]],
    'Thul’Izela, Lager, Vulkan, Eisfeld und Eiskuppel' => ['thul-izela', [
        [7, 57, 33, 75, 83], [8, 112, 68, 103, 7], [9, 224, 136, 90, 132],
        [10, 448, 273, 238, 121], [11, 897, 545, 191, 251], [12, 1799, 1089, 214, 18],
        [12, 1798, 1088, 114, 120], [12, 1794, 1092, 213, 39], [12, 1862, 1078, 80, 192],
    ]],
    'Kalskroona, Sveedi und die Dreizehn Inseln' => ['sveedi', [
        [7, 69, 39, 138, 193], [8, 139, 79, 21, 130], [9, 278, 159, 43, 5],
        [10, 556, 318, 86, 11], [11, 1112, 636, 172, 23], [12, 2225, 1272, 89, 46],
        [12, 2258, 983, 218, 97], [12, 2184, 1239, 1, 245], [12, 2248, 1192, 13, 193],
        [12, 2225, 1271, 166, 165], [12, 2224, 1277, 212, 250], [12, 2224, 1278, 26, 169],
        [12, 2229, 1280, 151, 54], [12, 2220, 1280, 60, 133],
    ]],
    'Neu-Drytor, Kolay, Gomex-See und Jamaika' => ['alanta', [
        [7, 47, 54, 190, 204], [8, 95, 109, 125, 152], [9, 190, 219, 251, 48],
        [10, 381, 438, 247, 97], [11, 763, 876, 239, 195], [12, 1527, 1753, 222, 134],
        [12, 2290, 2479, 152, 81], [12, 1032, 1694, 135, 232], [12, 1174, 1840, 68, 22],
    ]],
]);

test('Nordmeer terrain and fog stay aligned across overview zooms', function (float $lat, float $lon, bool $land, bool $visible): void {
    $fog = new MaddraxiversumFog;
    foreach ([2, 3, 4] as $zoom) {
        // Dieselbe geografische Position in jeder XYZ-Stufe prüfen.
        $size = 256 << $zoom;
        $px = (int) (($lon + 180) / 360 * $size);
        $py = (int) ((1 - asinh(tan(deg2rad($lat))) / M_PI) / 2 * $size);
        $x = intdiv($px, 256);
        $y = intdiv($py, 256);
        $path = "maps/maddraxiversum/{$zoom}/{$x}/{$y}.png";
        $tile = imagecreatefrompng(resource_path($path));
        $pixel = imagecolorat($tile, $px % 256, $py % 256);
        $color = imagecolorsforindex($tile, $pixel);
        // An diesen Stellen ist Land grüner als blau, offenes Wasser blauer als grün.
        $this->assertSame($land, $color['green'] > $color['blue'], $path);

        $fog->apply($tile, $zoom, $x, $y);
        $this->assertSame($visible ? $pixel : 0, imagecolorat($tile, $px % 256, $py % 256), $path);
    }
})->with([
    'Spizborgh' => [77, 17, true, true],
    'Nowaja Semlja' => [74, 56, true, false],
    'open water east of Nowaja Semlja' => [74, 62, false, true],
    'open water east of Thul’Izela' => [66, -7, false, true],
]);

test('Doggarland remains above the Nordmeer depth map where the two seas overlap', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin);
    // Inselmitte bei 60,846° N, 2,655° O auf den drei gemeinsamen Übersichtsstufen.
    foreach ([[7, 64, 36, 241, 143], [8, 129, 73, 227, 31], [9, 259, 146, 198, 63]] as [$z, $x, $y, $u, $v]) {
        $response = $this->get("/maddraxiversum/karte/welt/{$z}/{$x}/{$y}")->assertOk();
        $tile = imagecreatefromstring($response->streamedContent());
        $color = imagecolorsforindex($tile, imagecolorat($tile, $u, $v));
        expect($color['green'])->toBeGreaterThan($color['blue'])->and($color['alpha'])->toBe(0);
    }
});

test('the inlet on the west coast of Sveedi stays open across the detail block boundary', function (): void {
    // Bei 58,725° N und 11,25° O erreicht das Wasser den östlichen Block nur über den westlichen.
    foreach ([543 => 1023, 544 => 0] as $column => $x) {
        $block = imagecreatefromwebp(resource_path("maps/maddraxiversum/sveedi/12/{$column}/304.webp"));
        $color = imagecolorsforindex($block, imagecolorat($block, $x, 500));
        expect($color['alpha'])->toBe(0)
            ->and($color['blue'])->toBeGreaterThan($color['green'])
            ->and($color['green'])->toBeGreaterThan($color['red']);
    }
});

test('open water uses the appropriate depth tile crop and the Kolay extension stays at sea', function (): void {
    $this->actingAs($this->actingMember('Ehrenmitglied'));
    $response = $this->get('/maddraxiversum/karte/ittalya/12/1763/2048')->assertOk();
    $tile = imagecreatefromstring($response->streamedContent()) ?: $this->fail('Ungültige PNG-Kachel');
    $source = imagecreatefromwebp(resource_path('maps/maddraxiversum/alanta/9/55/64.webp')) ?: $this->fail('Ungültiger WebP-Block');
    expect([imagesx($tile), imagesy($tile)])->toBe([256, 256])
        ->and(imagecolorat($tile, 128, 128))->toBe(imagecolorat($source, 112, 16))->toBeBetween(1, 0xFFFFFF);

    $fog = new MaddraxiversumFog;
    expect($fog->contains(-35.4117361, 21.3218501))->toBeTrue()
        ->and($fog->contains(-34.2, 21.32))->toBeFalse()
        ->and($fog->regionAt(-35.41, 22.1))->toBe('sea'); // Östlich von Kolay schließt die Midaa-See an.
});

test('a shared Alpine tile preserves both regions and blends the transparent border', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $response = $this->actingAs($admin)->get('/maddraxiversum/karte/welt/12/2138/1455')->assertOk();
    $tile = imagecreatefromstring($response->streamedContent());
    $suizza = imagecreatefromwebp(resource_path('maps/maddraxiversum/suizza/12/534/363.webp'));
    $ittalya = imagecreatefromwebp(resource_path('maps/maddraxiversum/ittalya/12/534/363.webp'));
    $edge = imagecolorat($tile, 244, 128);

    expect(imagecolorat($tile, 128, 128))->toBe(imagecolorat($suizza, 512 + 128, 768 + 128))
        ->and(imagecolorat($tile, 245, 150))->toBe(imagecolorat($ittalya, 512 + 245, 768 + 150))
        ->and($edge >> 24)->toBe(0)
        ->and($edge)->not->toBe(imagecolorat($suizza, 512 + 244, 768 + 128))
        ->and($edge)->not->toBe(imagecolorat($ittalya, 512 + 244, 768 + 128) & 0xFFFFFF);
});

test('the Midmeer fills the transition from the Ittalya detail layer to open water', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin);
    $fog = $this->get('/maddraxiversum/karte/ittalya/12/2197/1537?layer=welt')->assertOk();
    $world = $this->get('/maddraxiversum/karte/welt/12/2197/1537')->assertOk();
    expect($world->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $masked = imagecreatefromstring($fog->streamedContent());
    $original = imagecreatefromstring($world->streamedContent());
    // Auch jenseits des früheren Übergangs zum Z6-Untergrund ist jetzt die Tiefenkarte sichtbar.
    foreach ([78, 104, 230] as $y) {
        expect(imagecolorat($masked, 41, $y))->toBe(imagecolorat($original, 41, $y))
            ->toBeGreaterThan(0)->toBeLessThan(1 << 24);
    }
});

test('only admins with map access can switch off the fog and load original tiles', function (): void {
    $admin = $this->actingMember('Admin');
    $this->actingAs($admin);
    $this->get('/maddraxiversum/karte/welt/0/0/0')->assertForbidden();
    $this->get('/maddraxiversum/karte/ittalya/0/0/0')->assertForbidden();
    $this->get('/maddraxiversum/karte/ittalya/12/2212/1538')->assertForbidden();
    $this->getJson('/maddraxiversum/karte/ittalya/beschriftungen')->assertForbidden();
    $this->getJson('/maddraxiversum/karte/welt/beschriftungen')->assertForbidden();
    $this->getJson('/maddraxiversum/karte/ittalya/reiserouten')->assertForbidden();
    $this->getJson('/maddraxiversum/karte/welt/reiserouten')->assertForbidden();
    $this->purchaseMaddraxiversumReward($admin);

    $this->get('/maddraxiversum')->assertOk()
        ->assertSee('data-maddraxiversum-fog checked', false)
        ->assertSee('data-world-journeys-url="'.route('maddraxiversum.journeys', 'welt').'"', false)
        ->assertSee('data-world-labels-url="'.route('maddraxiversum.labels', 'welt').'"', false)
        ->assertSee('data-world-tile-url="'.url('maddraxiversum/karte/welt/{z}/{x}/{y}').'"', false);
    foreach (['0/0/0', '4/8/5', '5/16/10', '5/17/11', '6/33/21', '6/34/23', '6/63/63'] as $path) {
        $world = $this->get("/maddraxiversum/karte/welt/{$path}")->assertOk()->assertHeader('Content-Type', 'image/png');
        expect($world->headers->get('Cache-Control'))->toContain('private', 'no-store');
        $this->assertFileEquals(resource_path("maps/maddraxiversum/{$path}.png"), $world->baseResponse->getFile()->getPathname());
    }
    $this->get('/maddraxiversum/karte/welt/7/0/0')->assertOk()->assertHeader('Content-Type', 'image/png');
    foreach (['0/1/0', '4/16/0', '5/0/32', '6/64/0', '6/0/64', '7/0/128', '12/4096/1538', '12/2212/4096', '13/4424/3076'] as $path) {
        $this->get("/maddraxiversum/karte/welt/{$path}")->assertNotFound();
    }
});

test('other roles cannot bypass the fog', function (string $role): void {
    $user = $this->actingMember($role);
    if ($role !== 'Ehrenmitglied') {
        $this->purchaseMaddraxiversumReward($user);
    }
    $this->actingAs($user);
    $this->get('/maddraxiversum?nebel=aus')->assertViewHas('showMap', true)
        ->assertDontSee('data-maddraxiversum-fog')->assertDontSee('data-world-tile-url');
    $this->get('/maddraxiversum/karte/welt/3/4/2')->assertForbidden();
    $this->get('/maddraxiversum/karte/welt/6/34/23')->assertForbidden();
    $this->getJson('/maddraxiversum/karte/welt/beschriftungen')->assertForbidden();
    $this->getJson('/maddraxiversum/karte/welt/reiserouten')->assertForbidden();
})->with(['Mitglied', 'Ehrenmitglied', 'Vorstand', 'Kassenwart', 'Mitwirkender']);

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

test('the Kratersee route follows the two coastal estimates and links the caves to the railway', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->grantJourneyCycles($admin);
    $world = $this->actingAs($admin)->getJson(route('maddraxiversum.journeys', 'welt'))->assertOk();
    $books = array_column($world->json('books'), null, 'number');
    $legs = collect($world->json('legs'))->whereIn('cycle', [3, 4]);
    $taiga = $legs->sole('book', 84);
    expect($legs)->toHaveCount(41)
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
    expect($books->pluck('number')->all())->toBe([58, 59, 63, 98]);
    $response->assertDontSee('Leeds')->assertDontSee('Amerdaam');
    $more = $this->actingAs($this->unlockedMapMember(null, [2, 3, 4]))->getJson(route('maddraxiversum.journeys', 'ittalya'))->assertOk();
    expect(collect($more->json('books'))->where('cycle', 1)->pluck('number')->all())->toBe(range(1, 24))
        ->and(collect($more->json('books'))->whereIn('cycle', [3, 4])->pluck('number')->all())
        ->toBe([58, 59, 63, 74, 93, 95, 97, 98, 99]);
    $map = $this->get('/maddraxiversum')->assertOk()->assertDontSee('data-country-offers')->assertDontSee('data-country-dialog');
    expect($map->viewData('places'))->toHaveCount(231)->and($map->viewData('offers'))->toBe([]);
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
    expect(array_keys($books))->toBe([1, 2, 3, 4, 5, 16, 23, 32, 33, 58, 59, 63, 98])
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

test('fog keeps concave coasts intact across southern latitude bands', function (): void {
    File::partialMock()->shouldReceive('get')->with(resource_path('maps/maddraxiversum/pazifa.json'))
        ->andReturn('{"bay":[[-155,-8],[-145,-8],[-145,3],[-149,3],[-149,-5],[-151,-5],[-151,3],[-155,3]]}');
    $fog = new MaddraxiversumFog;
    expect($fog->contains(-4, -152))->toBeTrue()
        ->and($fog->contains(-4, -150))->toBeFalse()
        ->and($fog->contains(-5.001, -150))->toBeTrue()
        ->and($fog->revealsLabel(-4.5, -151.1, 8, 24, 16))->toBeTrue()
        ->and($fog->revealsLabel(-4.5, -151.1, 8, 80, 16))->toBeFalse()
        ->and($fog->revealsLabel(-5, -151.1, 8, 80, 16))->toBeFalse();

    $parts = $fog->visiblePaths([[-6, -150], [1, -150]]);
    expect($parts)->toHaveCount(1)
        ->and($parts[0])->toHaveCount(2)
        ->and($parts[0][1][0])->toEqualWithDelta(-5, 1e-10);
});

test('the world label catalogue follows the approved zoom ranges and Meeraka selection', function (): void {
    $user = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($user);
    $this->actingAs($user);
    $this->getJson('/maddraxiversum/karte/unknown/beschriftungen')->assertNotFound();
    $response = $this->getJson('/maddraxiversum/karte/welt/beschriftungen')->assertOk();
    expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $levels = $response->json('levels');
    expect(array_keys($levels))->toBe(range(1, 12));
    foreach ($levels as $zoom => $labels) {
        $names = array_column($labels, 'name');
        expect(array_unique($names))->toBe($names);
        if ($zoom > 6) {
            expect($names)->toContain('Vesuv', 'Gaadasee', 'Großer Strom', 'Bodensee', 'Kleines Meer')
                ->and(in_array('Suizza', $names, true))->toBe($zoom <= 10)
                ->and(in_array('Beljeq', $names, true))->toBe($zoom <= 8)
                ->and(in_array('Zürichsee', $names, true))->toBe($zoom >= 8)
                ->and(in_array('Großer Fluss', $names, true))->toBe($zoom >= 8)
                ->and(in_array('Britana', $names, true))->toBe($zoom === 7)
                ->and(in_array('Dreizehn Inseln', $names, true))->toBe($zoom <= 10)
                ->and(in_array('Königinneninsel', $names, true))->toBe($zoom >= 11)
                ->and(in_array('Eisiger Sund', $names, true))->toBe($zoom >= 10)
                ->and(in_array('Waals', $names, true))->toBe($zoom <= 8)
                ->and(in_array('Tamms', $names, true))->toBe($zoom >= 9)
                ->and(in_array('Guunsay', $names, true))->toBe($zoom >= 10)
                ->and(in_array('Cornock', $names, true))->toBe($zoom >= 11)
                ->and(in_array('Fraace', $names, true))->toBe($zoom <= 10)
                ->and(in_array('Kosikaa', $names, true))->toBe(in_array($zoom, [7, 9], true))
                ->and(in_array('Eisgebirge', $names, true))->toBe($zoom <= 11)
                ->and(in_array('Saadina', $names, true))->toBe($zoom <= 9);

            continue;
        }
        expect($names)->toContain('Alanta-See')
            ->and(in_array('Meeraka', $names, true))->toBe($zoom <= 3)
            ->and(in_array('Nordsee', $names, true))->toBe($zoom >= 4)
            ->and(in_array('Doyzland', $names, true))->toBe($zoom >= 4)
            ->and(in_array('Britana', $names, true))->toBe($zoom >= 5);
        $regions = array_column(array_filter($labels, static fn (array $label) => $label['kind'] === 'region'), 'name');
        expect($regions)->toHaveCount($zoom === 6 ? 38 : 0);
        if ($zoom === 6) {
            expect($regions)->toContain('Calfoonien', 'Floydaa', 'Kentky', 'Looisa', 'Maiin', 'Sylvaania', 'Texx', 'Utaa', 'Wooming', 'Alaska')
                ->not->toContain('Missouri', 'Michigan', 'New York');
        }
    }
});

test('the Midaa-See label keeps a local zoom target at each Z8 position with and without fog', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin);

    foreach (['ittalya', 'welt'] as $layer) {
        $levels = $this->getJson(route('maddraxiversum.labels', $layer))->assertOk()->json('levels');
        $sea = collect($levels[8])->firstWhere('name', 'Midaa-See');
        $alternatives = collect($sea['alternatives']);

        expect($sea['focus'])->toBe(['lat' => -4.068, 'lon' => 39.754, 'zoom' => 12])
            ->and($alternatives->firstWhere('lon', 120.215149)['focus'])->toBe(['lat' => -14.46, 'lon' => 121.885, 'zoom' => 12])
            ->and($alternatives->firstWhere('lon', 124.370728)['focus'])->toBe(['lat' => -12.232, 'lon' => 123.03, 'zoom' => 12]);
    }
});

test('labels with fog must fit completely including their margins', function (): void {
    $this->actingAs($this->unlockedMapMember());
    $response = $this->getJson('/maddraxiversum/karte/ittalya/beschriftungen?nebel=aus')->assertOk();
    expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
    $levels = $response->json('levels');
    expect($response->json('margin'))->toBe(5)
        ->and(array_column($levels[1], 'name'))->toBe(['Pazifa-See'])
        ->and(array_column($levels[2], 'name'))->toBe(['Pazifa-See', 'Alanta-See'])
        ->and(array_column($levels[5], 'name'))->toContain('Nordsee', 'Doyzland', 'Ittalya')
        ->and(array_column($levels[6], 'name'))->toContain('Beljeq', 'Suizza', 'Ärmelkanal', 'Apenninen', 'Vesuv', 'Lorly')
        ->and(array_column($levels[7], 'name'))->toContain('Saadina', 'Zilija', 'Vesuv', 'Doyzland', 'Beljeq', 'Nordsee', 'Kalter Sund', 'Ruupod', 'Midmeer', 'Aadrya')->not->toContain('Ostsee')
        ->and(array_column($levels[7], 'name'))->toContain('Gomex-See', 'Karibik')->not->toContain('Jamaika')
        ->and(array_column($levels[12], 'name'))->toContain('Kalter Sund', 'Königinneninsel', 'Lou’fer-Rin’go', 'Keloid Island')
        ->not->toContain('Eluu-Insel', 'Doggarland')
        ->and(array_column($levels[7], 'name'))->toContain('Fraace', 'Ärmelkanal', 'Alanta-See', 'Zentralmassiv', 'Vogesen')
        ->and($response->json('levels.8.*.name'))->toContain('Beljeq', 'Fraace')
        ->and(array_column($levels[9], 'name'))->toContain('Suizza', 'Eisgebirge', 'Zürichsee', 'Kleines Meer', 'Rhone', 'Kosikaa')
        ->and(array_column($levels[10], 'name'))->toContain('Pyrenäen')
        ->and(array_column($levels[7], 'name'))->toContain('Britana')
        ->and(array_column($levels[8], 'name'))->toContain('Waals', 'Snoodonja')
        ->and(array_column($levels[12], 'name'))->toContain('Île d’If', 'Tamms', 'Aaire', 'Guunsay', 'Cornock')
        ->and(array_column($levels[11], 'name'))->toContain('Nordsee', 'Vulkaneifel', 'Laacher See', 'Elb', 'Weesa')
        ->and(array_column($levels[12], 'name'))->toContain('Vesuv', 'Großer Strom', 'Gaadasee', 'Zürichsee', 'Großer Fluss', 'Bodensee', 'Wuppoh', 'Wakenitz', 'Siek');
    $mountains = array_column($levels[6], null, 'name');
    expect($mountains['Eisgebirge'])->toMatchArray(['size' => 15, 'angle' => -20])
        ->not->toHaveKey('compact')
        ->and($mountains)->not->toHaveKey('Blue Mountain Peak');
    $regionalNames = [7 => ['Sylvaania', 'New Jersey'], 8 => ['Sylvaania', 'New Jersey'], 9 => ['New Jersey']];
    foreach ($levels as $zoom => $labels) {
        $regions = array_column(array_filter($labels, static fn (array $label) => $label['kind'] === 'region'), 'name');
        expect($regions)->toEqualCanonicalizing($regionalNames[$zoom] ?? [])
            ->and(array_column($labels, 'kind'))->not->toContain('continent')
            ->and(array_column($labels, 'name'))->not->toContain('Calfoonien', 'Poolen', 'Skoothenland', 'Himalaya', 'Kilmaaro', 'Mount Everest');
    }

    $fog = new MaddraxiversumFog;
    $atlantic = $levels[2][0];
    expect($fog->contains($atlantic['lat'], $atlantic['lon']))->toBeTrue()
        ->and($fog->revealsLabel($atlantic['lat'], $atlantic['lon'], 1, 160, 15))->toBeFalse();
});

test('mountain labels use the approved scales, slope and independent summit positions', function (): void {
    $user = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($user);
    $levels = $this->actingAs($user)->getJson(route('maddraxiversum.labels', 'welt'))->assertOk()->json('levels');
    foreach ([1 => 0, 2 => 0, 3 => 6, 4 => 14, 5 => 26, 6 => 45] as $zoom => $count) {
        $mountains = array_filter($levels[$zoom], static fn (array $label) => in_array($label['kind'], ['range', 'peak'], true));
        expect($mountains)->toHaveCount($count);
        $names = array_column($mountains, 'name');
        expect($names)->not->toContain('Uluru', 'Chomolungma', 'Sierra Madre', 'Prinzesalis')
            ->and(in_array('Anden', $names, true))->toBe($zoom >= 3)
            ->and(in_array('Eisgebirge', $names, true))->toBe($zoom >= 4)
            ->and(in_array('Mount Everest', $names, true))->toBe($zoom >= 5)
            ->and(in_array('K2', $names, true))->toBe($zoom === 6);
    }

    $byName = array_column($levels[6], null, 'name');
    $range = $byName['Eisgebirge'];
    expect($range['kind'])->toBe('range')
        ->and($range['angle'])->toBe(-16)
        ->and($range['height'])->toBeGreaterThan(60)
        ->and($range['compact']['width'])->toBeLessThan($range['width'])
        ->and($byName['Kilmaaro'])->toMatchArray(['volcano' => true, 'elevation' => '5.895 m', 'height' => 36])
        ->and($byName['Mauna Kea'])->not->toHaveKey('volcano')
        ->and($byName['Mount Wilson']['anchorY'])->toBeLessThan(0)
        ->and($byName['Nanga Parbat']['anchorX'])->toBeGreaterThan($byName['Nanga Parbat']['width'])
        ->and($byName['K2']['anchorX'])->toBeLessThan(0);
});

test('fog checks the summit dot, its offset caption and the rotated range independently', function (): void {
    $this->actingAs($this->actingMember('Ehrenmitglied'));
    $url = route('maddraxiversum.labels', 'ittalya');
    $files = File::partialMock();
    $files->shouldReceive('get')->with(resource_path('maps/maddraxiversum/labels.json'))
        ->andReturn('{"6":[
            {"name":"Gipfel","kind":"peak","lat":0,"lon":-150,"size":16,"width":72},
            {"name":"Kamm","kind":"range","lat":0,"lon":-149,"size":16,"width":72,"angle":-90}
        ]}');
    // Bei Z6 entspricht ein Grad am Äquator rund 45 Pixeln.
    $files->shouldReceive('get')->with(resource_path('maps/maddraxiversum/pazifa.json'))->andReturn(
        '{"test":[[-150.1,-0.6],[-146,-0.6],[-146,0.6],[-150.1,0.6]]}',
        '{"test":[[-151,-2],[-148.5,-2],[-148.5,2],[-151,2]]}',
        '{"test":[[-151,-2],[-146,-2],[-146,2],[-151,2]]}',
    );

    $this->getJson($url)->assertOk()->assertJsonPath('levels', []);
    $this->getJson($url)->assertOk()->assertJsonCount(1, 'levels.6')->assertJsonPath('levels.6.0.name', 'Kamm');
    $this->getJson($url)->assertOk()->assertJsonCount(2, 'levels.6')->assertJsonPath('levels.6.0.name', 'Gipfel');
});

test('fog filters individual river anchors before selecting the first visible one', function (): void {
    $this->actingAs($this->actingMember('Ehrenmitglied'));
    $files = File::partialMock();
    $files->shouldReceive('get')->with(resource_path('maps/maddraxiversum/labels.json'))
        ->andReturn('{"6":[{"name":"Fluss","lat":0,"lon":-155,"size":16,"width":72,"focus":{"lat":0,"lon":-145,"zoom":12},
            "alternatives":[{"lon":-151},{"lon":-148.2},{"lon":-149}]}]}');
    $files->shouldReceive('get')->with(resource_path('maps/maddraxiversum/pazifa.json'))
        ->andReturn('{"test":[[-152,-2],[-148,-2],[-148,2],[-152,2]]}');

    $this->getJson(route('maddraxiversum.labels', 'ittalya'))->assertOk()
        ->assertJsonCount(1, 'levels.6')->assertJsonPath('levels.6.0.lon', -151)
        ->assertJsonCount(1, 'levels.6.0.alternatives')->assertJsonPath('levels.6.0.alternatives.0.lon', -149)
        ->assertJsonMissingPath('levels.6.0.focus')->assertJsonMissingPath('levels.6.0.alternatives.0.focus')
        ->assertJsonMissing(['lon' => -155])->assertJsonMissing(['lon' => -148.2]);
});

test('the fog catalogue is shared across authorised users without caching access decisions or world labels', function (): void {
    $fogUrl = route('maddraxiversum.labels', 'ittalya');
    $worldUrl = route('maddraxiversum.labels', 'welt');
    $hits = 0;
    Event::listen(CacheHit::class, static function (CacheHit $event) use (&$hits): void {
        if (str_starts_with($event->key, 'maddraxiversum.labels.fog.')) {
            $hits++;
        }
    });

    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $first = $this->actingAs($admin)->getJson($fogUrl)->assertOk()->json();
    $this->getJson($worldUrl)->assertOk()->assertJsonFragment(['name' => 'Calfoonien']);
    $this->actingAs($this->actingMember())->getJson($fogUrl)->assertForbidden();
    $this->actingAs($this->actingMember('Ehrenmitglied'))->getJson($worldUrl)->assertForbidden();
    expect($hits)->toBe(0);

    $cached = $this->getJson($fogUrl)->assertOk()->assertJsonMissing(['name' => 'Calfoonien']);
    expect($hits)->toBe(1)
        ->and($cached->json())->toBe($first)
        ->and($cached->headers->get('Cache-Control'))->toContain('private', 'no-store');
});

test('changing either the labels or a fog polygon invalidates the catalogue immediately', function (): void {
    $this->actingAs($this->actingMember('Ehrenmitglied'));
    $url = route('maddraxiversum.labels', 'ittalya');
    $labels = '{"6":[{"name":"Alt","lat":0,"lon":-150,"size":16,"width":72}]}';
    $renamed = str_replace('Alt', 'Neu', $labels);
    $polygon = '{"test":[[-152,-2],[-148,-2],[-148,2],[-152,2]]}';
    $moved = str_replace(['-152', '-148'], ['-142', '-138'], $polygon);

    // Gleiche Dateigröße und Zeitstempel, nur der Inhalt wechselt.
    $files = File::partialMock();
    $files->shouldReceive('get')->with(resource_path('maps/maddraxiversum/labels.json'))
        ->andReturn($labels, $renamed, $renamed);
    $files->shouldReceive('get')->with(resource_path('maps/maddraxiversum/pazifa.json'))
        ->andReturn($polygon, $polygon, $moved);

    $this->getJson($url)->assertOk()->assertJsonPath('levels.6.0.name', 'Alt');
    $this->getJson($url)->assertOk()->assertJsonPath('levels.6.0.name', 'Neu');
    $this->getJson($url)->assertOk()->assertJsonPath('levels', []);
});

test('a label may cross two adjacent revealed regions when the first covers only its anchor', function (): void {
    File::partialMock()->shouldReceive('get')->with(resource_path('maps/maddraxiversum/pazifa.json'))
        ->andReturn('{
            "west":[[-152,-2],[-150,-2],[-150,2],[-152,2]],
            "east":[[-150,-2],[-148,-2],[-148,2],[-150,2]]
        }');
    $fog = new MaddraxiversumFog;
    expect($fog->revealsLabel(0, -150.2, 6, 72, 20))->toBeTrue()
        ->and($fog->revealsLabel(0, -150.2, 6, 200, 20))->toBeFalse();
});

test('a displaced place name must stay inside the fog boundary even when its anchor is visible', function (): void {
    File::partialMock()->shouldReceive('get')->with(resource_path('maps/maddraxiversum/pazifa.json'))
        ->andReturn('{"island":[[-152,-2],[-148,-2],[-148,2],[-152,2]]}');
    $fog = new MaddraxiversumFog;

    // Die Insel reicht auf Z6 etwa 91 px nach rechts und unten.
    expect($fog->revealsLabel(0, -150, 6, 48, 20, -20, -10))->toBeTrue()
        ->and($fog->revealsLabel(0, -150, 6, 48, 20, -110, -10))->toBeFalse()
        ->and($fog->revealsLabel(0, -150, 6, 48, 20, -20, -110))->toBeFalse()
        ->and($fog->revealsLabel(0, -150, 7, 48, 20, -110, -110))->toBeTrue();
});

test('a strip of fog inside a label blocks it even if the centre and all four corners are clear', function (): void {
    $fog = new MaddraxiversumFog(array_keys(MaddraxiversumAccess::COUNTRIES));
    // Ein 100 × 36 Pixel großes Feld inklusive Rand über Beljeq und dem Rand von Neland.
    foreach ([51.53609, 50.56928] as $lat) {
        foreach ([1.93359, 6.28418] as $lon) {
            expect($fog->contains($lat, $lon))->toBeTrue();
        }
    }

    expect($fog->contains(51.04139, 4.13086))->toBeTrue()
        ->and($fog->revealsLabel(51.04139, 4.13086, 5, 90, 26))->toBeFalse();
});

test('the fog reveals the mapped regions and covers the surrounding map at every native zoom', function (): void {
    $this->actingAs($this->unlockedMapMember());
    // Je Kachel vollständig sichtbare, verdeckte und geglättete Küstenpixel.
    // Die Dreizehn Inseln und Lou’fer-Rin’go liegen auf 6/34/19 und 6/34/20.
    // Die Männerinsel, Shetland und die Meeresengen vor Britana sind offen.
    // An den Küsten des Kalten Sunds zählen anteilig verdeckte Pixel als Übergang.
    foreach ([
        ['0/0/0', [[108, 91], [134, 89], [134, 85], [129, 88], [126, 83], [140, 75], [130, 78], [136, 95]], [[148, 84]], [[131, 85], [125, 86]]],
        ['1/0/0', [[216, 182], [253, 167], [251, 173]], [[244, 165]], []],
        ['1/1/0', [[17, 190], [12, 179], [13, 170], [3, 176], [6, 171], [25, 150], [5, 157]], [[41, 169]], []],
        ['2/1/1', [[176, 108], [250, 79], [247, 91]], [[232, 75]], []],
        ['2/2/1', [[35, 124], [24, 102], [27, 85], [6, 96], [12, 87], [51, 45], [10, 58]], [[82, 82]], []],
        ['3/3/2', [[96, 216], [245, 159], [238, 182]], [[209, 151]], []],
        ['3/4/2', [[70, 249], [48, 205], [54, 170], [13, 192], [24, 175], [102, 90], [20, 116]], [[164, 164]], []],
        ['3/4/3', [[51, 13], [76, 21]], [[58, 31]], []],
        // Vom Norden Sveedis bis zum Finnischen Meerbusen und zu den dänischen Inseln.
        ['4/8/3', [[230, 216], [15, 15]], [], []],
        ['4/9/3', [[13, 230], [15, 15]], [], []],
        ['4/8/4', [[178, 250], [189, 236], [250, 51], [106, 212], [15, 15]], [[30, 146]], [[143, 250], [177, 248]]],
        ['4/9/4', [[54, 168], [11, 216]], [[1, 190], [0, 81]], []],
        // Die Nordspitze Britanas reicht jeweils knapp über den oberen Kachelrand hinaus.
        ['4/7/4', [[233, 255], [241, 159], [222, 187]], [[207, 245]], []],
        ['4/7/5', [[204, 137], [238, 157], [234, 63], [212, 66], [221, 109], [244, 21]], [[176, 16]], [[228, 118], [229, 119]]],
        ['4/8/5', [[142, 242], [97, 154], [108, 85], [113, 43], [80, 88], [148, 62], [76, 102], [30, 130], [102, 234], [49, 94], [14, 57], [17, 90], [169, 12]], [[144, 118]], [[137, 2], [55, 66], [89, 31], [16, 82]]],
        ['4/8/6', [[103, 26], [152, 42], [136, 29]], [], []],
        ['5/17/7', [[204, 177], [15, 15]], [], []],
        ['5/18/7', [[28, 204]], [[15, 15]], []],
        ['5/17/8', [[244, 103], [15, 15]], [], []],
        ['5/18/8', [], [], [[66, 84], [0, 160]]],
        ['5/16/9', [[196, 199], [212, 168], [15, 15]], [[60, 36]], []],
        ['5/17/9', [[98, 240], [145, 81], [100, 244], [6, 168]], [[197, 66], [15, 15]], [[31, 245]]],
        ['5/18/9', [[109, 80], [23, 177]], [[2, 124], [15, 15]], []],
        ['5/15/9', [[210, 255], [188, 118], [227, 63]], [[159, 234]], []],
        ['5/15/10', [[213, 230], [212, 127], [168, 132], [198, 237], [187, 218], [232, 43]], [[48, 80]], [[200, 236], [202, 238]]],
        ['5/15/11', [[139, 16], [220, 58], [242, 136], [213, 3]], [[80, 176]], []],
        ['5/16/10', [[216, 171], [227, 87], [160, 192], [160, 215], [46, 255], [60, 255], [99, 188], [121, 188], [29, 114], [34, 181], [209, 35]], [[179, 63], [144, 134]], [[111, 132], [33, 165]]],
        ['5/16/11', [[184, 128], [194, 52], [208, 43], [204, 212], [46, 0], [60, 0], [240, 240]], [], []],
        ['5/16/12', [[207, 52]], [[112, 144]], []],
        ['5/17/10', [[49, 126], [41, 58], [51, 118], [35, 7], [83, 25]], [[18, 5], [143, 126]], []],
        ['5/17/11', [[28, 228], [7, 26]], [[152, 128]], []],
        ['5/17/12', [[48, 84], [17, 58]], [], []],
        ['6/35/14', [[159, 209], [15, 15]], [], []],
        ['6/34/15', [[216, 217], [15, 15]], [], []],
        ['6/35/15', [[152, 99]], [[15, 15]], []],
        ['6/36/15', [[57, 160]], [[15, 15]], []],
        ['6/34/16', [[143, 142], [15, 15]], [], []],
        ['6/35/16', [[233, 206]], [], []],
        ['6/36/16', [[127, 127]], [[53, 7]], []],
        ['6/34/17', [[128, 128]], [[15, 15]], []],
        ['6/35/17', [[128, 128], [193, 152]], [], []],
        ['6/36/17', [], [], [[29, 29], [0, 63]]],
        // Orkney, Shetland, Fair Isle, Foula, Doggarland und die Inseln vor Noorweje.
        ['6/31/18', [[120, 237], [176, 16], [199, 127], [161, 138], [181, 191]], [], []],
        ['6/32/18', [[128, 56]], [[120, 72]], [[237, 142]]],
        ['6/33/18', [], [[15, 15]], [[247, 236], [24, 140]]],
        ['6/34/18', [[93, 247]], [[15, 15]], []],
        ['6/35/18', [[34, 162], [54, 210]], [[139, 133]], [[204, 55]]],
        ['6/36/18', [[218, 161]], [[5, 249], [15, 15]], []],
        ['6/37/18', [], [[15, 15]], [[96, 152]]],
        ['6/32/19', [[163, 163]], [], [[254, 15]]],
        ['6/33/19', [[136, 142], [169, 80]], [[15, 15]], []],
        ['6/34/19', [[32, 95], [197, 224], [9, 156], [245, 179], [148, 44], [191, 244], [202, 242], [209, 240], [206, 246], [214, 252], [204, 254], [221, 254], [199, 233], [199, 236], [180, 250], [176, 242]], [], [[62, 234], [71, 248], [17, 90]]],
        ['6/35/19', [[68, 169], [71, 113]], [[252, 36]], [[187, 208]]],
        ['6/36/19', [[47, 98]], [[0, 94]], []],
        ['6/35/20', [[111, 111]], [], [[0, 95]]],
        ['6/30/21', [[253, 174]], [[80, 16]], []],
        ['6/31/19', [[164, 254], [183, 184]], [[62, 212]], []],
        ['6/31/20', [[169, 255], [182, 63], [202, 80], [30, 30]], [], []],
        ['6/31/21', [[171, 205], [80, 8], [250, 71], [140, 218], [141, 215], [119, 180], [144, 141], [15, 15]], [[148, 220]], [[144, 217], [159, 237], [156, 201]]],
        ['6/31/22', [[23, 32], [185, 116], [171, 7]], [], []],
        ['6/31/23', [[229, 16]], [[16, 112]], []],
        ['6/32/20', [[59, 228], [7, 227], [217, 213], [243, 187], [91, 46]], [], []],
        ['6/32/21', [[84, 112], [92, 255], [121, 255], [200, 93], [198, 120], [179, 148], [131, 93], [243, 120], [15, 15], [59, 99], [68, 107], [84, 94], [194, 84]], [], [[66, 75], [222, 8]]],
        ['6/32/22', [[92, 0], [121, 0], [107, 4], [220, 212]], [], []],
        ['6/32/23', [[65, 94], [244, 113], [240, 240]], [], []],
        ['6/33/20', [[198, 175], [173, 79], [163, 70], [71, 162], [103, 156], [123, 69]], [[102, 126], [67, 225]], [[126, 31], [132, 51]]],
        ['6/33/21', [[176, 86], [51, 77], [44, 113], [48, 159], [25, 242], [14, 161]], [[39, 39], [2, 119]], []],
        ['6/33/22', [[192, 216], [132, 105], [109, 138], [161, 86], [58, 63], [96, 23]], [[226, 128]], []],
        ['6/33/23', [[208, 48], [153, 169], [13, 124], [128, 128]], [], []],
        ['6/33/24', [[158, 104], [72, 184]], [], []],
        ['6/34/20', [[98, 253], [83, 116], [81, 255], [79, 14], [71, 15], [166, 51], [188, 1], [198, 2], [176, 3]], [[37, 10], [60, 8], [24, 17], [192, 150]], []],
        ['6/34/21', [[113, 105], [51, 84], [81, 0]], [[143, 172]], []],
        ['6/34/22', [[48, 200], [14, 53]], [[160, 88]], []],
        ['6/34/23', [[56, 201], [184, 72]], [], []],
        ['6/34/24', [[96, 169], [34, 117]], [], []],
        ['6/34/25', [[64, 56], [144, 144]], [], []],
        ['6/35/23', [[8, 240]], [[128, 128]], []],
        ['6/35/24', [[48, 40], [152, 152]], [], []],
        // Ehemalige Vulkaninsel bei 46° N, 28° W. Auf Zoom 0 bis 3 jeweils der erste Punkt.
        ['4/6/5', [[193, 177]], [], []],
        ['5/13/11', [[130, 98]], [], []],
        ['6/27/22', [[5, 196]], [], []],
        // Südatlantik, Gomex-See, Keloid Island, Insel der Höllenhunde, Paan’ma, Porterazz und Barbedazz.
        ['4/7/9', [], [], [[116, 199]]],
        ['5/7/13', [[210, 180]], [[16, 16]], []],
        ['6/16/27', [[0, 53]], [], []],
        // Aoona und das Landesinnere Sylvaanias sind freigeschaltet, Maryland bleibt verdeckt.
        ['6/18/24', [[193, 58], [209, 124], [16, 16], [16, 28]], [[111, 102], [16, 110]], []],
        // Beide Ausgänge der Meerenge von Paan’ma sind jetzt frei.
        ['6/17/30', [[194, 118], [16, 144]], [], []],
        ['6/23/32', [], [[16, 112]], [[129, 1]]],
        ['6/21/29', [], [[106, 162]], []],
        ['6/29/39', [], [[209, 29]], []],
        // Atlantikküsten, freigeschaltetes Thul’Izela mit offenem Nordmeer, Südgeorgien und Bouvetinsel.
        ['6/22/22', [[145, 152]], [[16, 16]], []],
        ['6/23/17', [], [[16, 16]], [[43, 218]]],
        ['6/28/16', [[48, 155], [48, 16], [150, 40]], [], []],
        // Freie Gewässer an der Datumsgrenze und im zentralen Nordpolarmeer.
        ['6/63/14', [[233, 82]], [], []],
        ['6/0/14', [[22, 82]], [], []],
        ['6/0/17', [[206, 218]], [], []],
        ['6/35/3', [[69, 137]], [], []],
        ['6/63/21', [[164, 35]], [], []],
        ['6/28/17', [[48, 16], [25, 1]], [], []],
        ['6/30/20', [], [[80, 176]], [[82, 219]]],
        ['6/25/43', [[130, 132]], [], []],
        ['6/32/43', [], [], [[154, 146]]],
    ] as [$path, $visible, $hidden, $coast]) {
        $response = $this->get("/maddraxiversum/karte/ittalya/{$path}?layer=welt")->assertOk()
            ->assertHeader('Content-Type', 'image/png');
        $tile = imagecreatefromstring($response->streamedContent());
        $original = imagecreatefrompng(resource_path("maps/maddraxiversum/{$path}.png"));
        foreach ($visible as $point) {
            expect(imagecolorat($tile, ...$point))->not->toBe(0);
            if ($path[0] >= 4) {
                $this->assertSame(imagecolorat($original, ...$point), imagecolorat($tile, ...$point), $path);
            }
        }
        foreach ($hidden as $point) {
            $this->assertSame(0, imagecolorat($tile, ...$point), $path);
        }
        foreach ($coast as $point) {
            expect(imagecolorat($tile, ...$point))->toBeGreaterThan(0)->toBeLessThan(imagecolorat($original, ...$point));
        }
    }
});

test('index hides map when reward not purchased', function (): void {
    $user = $this->actingMember('Mitglied', 2);
    $this->actingAs($user);
    $response = $this->get('/maddraxiversum');
    $response->assertOk();
    $response->assertViewHas('showMap', false);
    $response->assertDontSee('data-tile-url');
    $response->assertDontSee('data-places')->assertDontSee('Grotta Gigante');
    $response->assertSee('Belohnungen einlösen');
});

test('index shows effective maddraxiversum rule when reward is locked', function (): void {
    $user = $this->actingMember('Mitglied', 2);
    $this->actingAs($user);
    MaddraxiversumBaxxSpecialOffer::create(['points' => 4, 'every_count' => 2, 'ends_at' => now()->addDay(), 'is_active' => true]);
    $response = $this->get('/maddraxiversum');
    $response->assertOk();
    $response->assertSee('Aktuelle Vergaberegel für Missionen');
    $response->assertSee('4 Baxx pro 2 Missionen');
    $response->assertSee('Sonderaktion: Jetzt für einen begrenzten Zeitraum 2 Baxx pro Mission!');
});

test('only club admins with map access can enable or request legacy wiki markers', function (): void {
    $this->mock(MaddraxikonApiClient::class)->shouldReceive('mapCities')->never();
    $this->getJson('/maddraxikon-staedte')->assertUnauthorized();
    $this->actingAs($this->actingMember('Admin'))->getJson('/maddraxikon-staedte')->assertForbidden();
    foreach (['Mitglied', 'Mitwirkender', 'Kassenwart', 'Vorstand'] as $role) {
        $user = $this->actingMember($role);
        $this->purchaseMaddraxiversumReward($user);
        $this->actingAs($user)->get('/maddraxiversum')->assertOk()->assertSee('data-maddraxiversum-cities')
            ->assertDontSee('Wiki-Städte')->assertDontSee('data-maddraxiversum-wiki-cities')->assertDontSee('maddraxikon-staedte');
        $this->getJson('/maddraxikon-staedte?nebel=aus')->assertForbidden();
    }

    $owner = $this->unlockedMapMember();
    $this->actingAs($owner)->get('/maddraxiversum')->assertSee('Züri')->assertDontSee('Wiki-Städte');
    $this->getJson('/maddraxikon-staedte')->assertForbidden();
    $group = Team::factory()->create(['personal_team' => false, 'name' => 'AG Karte']);
    $group->users()->attach($owner, ['role' => 'Admin']);
    $owner->forceFill(['current_team_id' => $group->id])->save();
    $this->actingAs($owner->fresh())->get('/maddraxiversum')->assertOk()->assertDontSee('Wiki-Städte');
    $this->getJson('/maddraxikon-staedte')->assertForbidden();
});

test('wiki access follows the club admin role across a team switch and ends when the role is revoked', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $group = Team::factory()->create(['personal_team' => false, 'name' => 'AG Karte']);
    $group->users()->attach($admin, ['role' => 'Mitglied']);
    $admin->forceFill(['current_team_id' => $group->id])->save();
    $this->mock(MaddraxikonApiClient::class)->shouldReceive('mapCities')->once()->andReturn([]);
    $this->actingAs($admin->fresh())->get('/maddraxiversum')->assertOk()->assertSee('Wiki-Städte');
    $this->getJson('/maddraxikon-staedte')->assertOk();

    Team::membersTeam()->users()->updateExistingPivot($admin->id, ['role' => 'Mitglied']);
    $this->actingAs($admin->fresh())->get('/maddraxiversum')->assertOk()
        ->assertSee('data-maddraxiversum-cities')->assertDontSee('Wiki-Städte');
    $this->getJson('/maddraxikon-staedte')->assertForbidden();
});

test('admins can inspect legacy wiki markers with their world access or a restricted review link', function (): void {
    $city = fn (float $lat, float $lon) => ['printouts' => ['Koordinaten' => [compact('lat', 'lon')]]];
    Http::fake(['de.maddraxikon.com/*' => Http::response(['query' => ['results' => [
        'Rooma' => $city(41.9, 12.48),
        'Paleemo' => $city(38.12, 13.36),
        'Caglaari' => $city(39.22, 9.12),
        'Züri' => $city(47.37174, 8.54226),
        'Geneeva' => $city(46.204444, 6.143056),
        'Baasel' => $city(47.55814, 7.58769),
        'Constanz' => $city(47.66336, 9.17598),
        'Ambuur' => $city(53.550556, 9.993333),
        'Beelinn' => $city(52.518611, 13.408333),
        'Aarachne' => $city(50.775278, 6.083889),
        'Praaha' => $city(50.088611, 14.421389),
        'Metz' => $city(49.119722, 6.176944),
        'Parii' => $city(48.856667, 2.351667),
        'Noont' => $city(47.217222, -1.553889),
        'Bryssels' => $city(50.843333, 4.363056),
        'Moong' => $city(50.453333, 3.949167),
        'Antwerpen' => $city(51.216667, 4.4),
        'Ostende' => $city(51.216667, 2.9),
        'Landán' => $city(51.50939, -0.11832),
        'Holyhead' => $city(53.309, -4.633),
        'Hivernal City' => $city(52.864387, 0.172972),
        'Sainpeert' => $city(49.455, -2.538611),
        'Cornock' => $city(49.453, -2.526),
        'Portland' => $city(50.55, -2.44),
        'Nordsee' => $city(51.2, 1.86),
        'Amerdaam' => $city(52.370197, 4.890444),
        'Doggarland' => $city(60.84, 2.65),
        'Blutnadel' => $city(54.182, 7.884),
        'Insel bei En’jak' => $city(51.466, 1.47),
        'Orkney' => $city(59.02, -2.98),
        'Shetland' => $city(60.24, -1.24),
        'Skagerrak' => $city(57.88, 9.35),
        'Bergen' => $city(60.38, 5.34),
        'Aalsuund' => $city(62.466667, 6.166667),
        'Eindhoven' => $city(51.44, 5.48),
        'Atlantik' => $city(49.69, -5.8),
        'Paan’ma' => $city(8.61, -80.1),
        'Keloid Island' => $city(38.88, -74.14),
        'Südatlantik' => $city(-37.11, -12.28),
        'Thul’reygavee' => $city(64.15, -21.93),
        'Thul’Izela im Inland' => $city(65, -18),
        'Groland im Inland' => $city(63, -46),
        'Faunland im Inland' => $city(48.5, -56),
        'Eirii im Inland' => $city(53.13, -8.12),
        'Mittelmeer' => $city(40, 3),
        'Nordpolarmeer' => $city(75, -20),
        'Südpolarmeer' => $city(-61, 0),
        'Portpatrick' => $city(54.845, -5.124167),
        'Edinburgh' => $city(55.950278, -3.190556),
        'Dabblin' => $city(53.35, -6.26),
        'Sark' => $city(49.43, -2.36),
        'Herm' => $city(49.47, -2.45),
        'Jethou' => $city(49.46, -2.467),
        'Jersey' => $city(49.19, -2.11),
        'Alderney' => $city(49.71, -2.19),
        'Kobenhachen' => $city(55.675706, 12.578745),
        'Kalskroona' => $city(56.161111, 15.5875),
        'Stockholm' => $city(59.325, 18.070833),
        'Dreizehn Inseln' => $city(56.05, 15.65),
        'Männerinsel' => $city(55.13, 14.915),
        'Åland' => $city(60.18, 19.94),
        'Osloo' => $city(59.91, 10.75),
        'Hellsinki' => $city(60.166667, 24.933333),
        'Gdaans' => $city(54.350556, 18.652778),
        'Sankt Petersburg' => $city(59.933333, 30.266667),
        'Maastricht' => $city(50.85, 5.69),
        'Luxemburg' => $city(49.61, 6.13),
        'Monacco' => $city(43.73, 7.42),
        'Korsika' => $city(42.4, 9),
        'Waashton' => $city(38.9, -77.04),
        'Neu-Drytor' => $city(25.04375, -45.71458),
        'Unbekannt' => ['printouts' => []],
    ]]])]);
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin)->get('/maddraxiversum')->assertOk()
        ->assertSee('Wiki-Städte')->assertSee('data-maddraxiversum-wiki-cities autocomplete="off"', false)
        ->assertSee('data-wiki-cities-url="'.url('maddraxikon-staedte').'"', false);
    $reviewUrl = static function (array $countries): string {
        $url = app(MapFeedbackLink::class)->url(['lat' => 45, 'lng' => 10, 'zoom' => 8, 'fog' => true], $countries);

        return '/maddraxikon-staedte?nebel=aus&'.parse_url($url, PHP_URL_QUERY);
    };
    $this->getJson($reviewUrl([]))
        ->assertOk()->assertJsonCount(4, 'query.results')
        ->assertJsonPath('query.results.Rooma.visibleWithFog', true)
        ->assertJsonPath('query.results.Neu-Drytor.visibleWithFog', true)
        ->assertJsonMissingPath('query.results.Züri')
        ->assertJsonMissingPath('query.results.Amerdaam');
    $this->getJson($reviewUrl(array_keys(MaddraxiversumAccess::COUNTRIES)))
        ->assertOk()->assertJsonCount(31, 'query.results')
        ->assertJsonPath('query.results.Waashton.visibleWithFog', true)
        ->assertJsonPath('query.results.Rooma.visibleWithFog', true)
        ->assertJsonPath('query.results.Paleemo.visibleWithFog', true)
        ->assertJsonPath('query.results.Caglaari.visibleWithFog', true)
        ->assertJsonPath('query.results.Züri.visibleWithFog', true)
        ->assertJsonPath('query.results.Geneeva.visibleWithFog', true)
        ->assertJsonPath('query.results.Baasel.visibleWithFog', true)
        ->assertJsonPath('query.results.Constanz.visibleWithFog', true)
        ->assertJsonPath('query.results.Ambuur.visibleWithFog', true)
        ->assertJsonPath('query.results.Beelinn.visibleWithFog', true)
        ->assertJsonPath('query.results.Aarachne.visibleWithFog', true)
        ->assertJsonPath('query.results.Metz.visibleWithFog', true)
        ->assertJsonPath('query.results.Parii.visibleWithFog', true)
        ->assertJsonPath('query.results.Noont.visibleWithFog', true)
        ->assertJsonPath('query.results.Bryssels.visibleWithFog', true)
        ->assertJsonPath('query.results.Moong.visibleWithFog', true)
        ->assertJsonPath('query.results.Antwerpen.visibleWithFog', true)
        ->assertJsonPath('query.results.Ostende.visibleWithFog', true)
        ->assertJsonPath('query.results.Landán.visibleWithFog', true)
        ->assertJsonPath('query.results.Holyhead.visibleWithFog', true)
        ->assertJsonPath('query.results.Hivernal City.visibleWithFog', true)
        ->assertJsonPath('query.results.Sainpeert.visibleWithFog', true)
        ->assertJsonPath('query.results.Cornock.visibleWithFog', true)
        ->assertJsonPath('query.results.Portland.visibleWithFog', true)
        ->assertJsonMissingPath('query.results.Nordsee')
        ->assertJsonMissingPath('query.results.Amerdaam')
        ->assertJsonMissingPath('query.results.Doggarland')
        ->assertJsonMissingPath('query.results.Blutnadel')
        ->assertJsonMissingPath('query.results.Insel bei En’jak')
        ->assertJsonMissingPath('query.results.Orkney')
        ->assertJsonMissingPath('query.results.Shetland')
        ->assertJsonMissingPath('query.results.Skagerrak')
        ->assertJsonMissingPath('query.results.Bergen')
        ->assertJsonMissingPath('query.results.Aalsuund')
        ->assertJsonMissingPath('query.results.Eindhoven')
        ->assertJsonMissingPath('query.results.Atlantik')
        ->assertJsonMissingPath('query.results.Paan’ma')
        ->assertJsonMissingPath('query.results.Keloid Island')
        ->assertJsonMissingPath('query.results.Südatlantik')
        ->assertJsonPath('query.results.Thul’reygavee.visibleWithFog', true)
        ->assertJsonPath('query.results.Thul’Izela im Inland.visibleWithFog', true)
        ->assertJsonMissingPath('query.results.Groland im Inland')
        ->assertJsonMissingPath('query.results.Faunland im Inland')
        ->assertJsonMissingPath('query.results.Eirii im Inland')
        ->assertJsonMissingPath('query.results.Mittelmeer')
        ->assertJsonMissingPath('query.results.Nordpolarmeer')
        ->assertJsonMissingPath('query.results.Südpolarmeer')
        ->assertJsonMissingPath('query.results.Portpatrick')
        ->assertJsonMissingPath('query.results.Edinburgh')
        ->assertJsonMissingPath('query.results.Dabblin')
        ->assertJsonMissingPath('query.results.Sark')
        ->assertJsonMissingPath('query.results.Herm')
        ->assertJsonMissingPath('query.results.Jethou')
        ->assertJsonMissingPath('query.results.Jersey')
        ->assertJsonMissingPath('query.results.Alderney')
        ->assertJsonMissingPath('query.results.Kobenhachen')
        ->assertJsonPath('query.results.Kalskroona.visibleWithFog', true)
        ->assertJsonPath('query.results.Stockholm.visibleWithFog', true)
        ->assertJsonPath('query.results.Dreizehn Inseln.visibleWithFog', true)
        ->assertJsonMissingPath('query.results.Männerinsel')
        ->assertJsonMissingPath('query.results.Åland')
        ->assertJsonMissingPath('query.results.Osloo')
        ->assertJsonMissingPath('query.results.Hellsinki')
        ->assertJsonMissingPath('query.results.Gdaans')
        ->assertJsonMissingPath('query.results.Sankt Petersburg')
        ->assertJsonMissingPath('query.results.Maastricht')
        ->assertJsonMissingPath('query.results.Luxemburg')
        ->assertJsonPath('query.results.Korsika.visibleWithFog', true)
        ->assertJsonMissingPath('query.results.Monacco');
    $this->getJson('/maddraxikon-staedte')->assertOk()
        ->assertJsonMissingPath('query.results.Unbekannt')
        ->assertJsonPath('query.results.Neu-Drytor.visibleWithFog', true)
        ->assertJsonPath('query.results.Rooma.visibleWithFog', true)
        ->assertJsonPath('query.results.Praaha.visibleWithFog', false)
        ->assertJsonPath('query.results.Amerdaam.visibleWithFog', false)
        ->assertJsonPath('query.results.Bergen.visibleWithFog', false)
        ->assertJsonPath('query.results.Paan’ma.visibleWithFog', false)
        ->assertJsonPath('query.results.Groland im Inland.visibleWithFog', false)
        ->assertJsonPath('query.results.Landán.visibleWithFog', false)
        ->assertJsonPath('query.results.Edinburgh.visibleWithFog', false)
        ->assertJsonPath('query.results.Dabblin.visibleWithFog', false)
        ->assertJsonPath('query.results.Bryssels.visibleWithFog', false)
        ->assertJsonPath('query.results.Maastricht.visibleWithFog', false)
        ->assertJsonPath('query.results.Luxemburg.visibleWithFog', false)
        ->assertJsonPath('query.results.Metz.visibleWithFog', false)
        ->assertJsonPath('query.results.Monacco.visibleWithFog', false)
        ->assertJsonPath('query.results.Waashton.visibleWithFog', false);
});

test('get mission status returns none when no mission exists', function (): void {
    $user = $this->actingMember();
    $this->actingAs($user);
    $this->getJson('/mission/status')->assertOk()->assertJson(['status' => 'none']);
});

test('get mission status reports progression', function (): void {
    Carbon::setTestNow('2025-01-01 12:00:00');
    $user = $this->actingMember();
    $this->actingAs($user);
    $this->startMission($user);
    Carbon::setTestNow('2025-01-01 12:00:05');
    $this->getJson('/mission/status')->assertOk()->assertJson(['status' => 'traveling', 'current_location' => 'A']);
    Carbon::setTestNow('2025-01-01 12:00:15');
    $this->getJson('/mission/status')->assertOk()->assertJson(['status' => 'traveling', 'current_location' => 'A']);
    Carbon::setTestNow('2025-01-01 12:01:00');
    $this->getJson('/mission/status')->assertOk()->assertJson(['status' => 'traveling', 'current_location' => 'A']);
});

test('check mission status marks completed and awards points from effective rule', function (): void {
    Carbon::setTestNow('2025-01-01 12:00:00');
    $user = $this->actingMember();
    $this->actingAs($user);
    BaxxEarningRule::updateOrCreate(['action_key' => 'maddraxiversum_mission'], ['label' => 'Maddraxiversum-Mission', 'description' => 'Testregel', 'points' => 7, 'every_count' => 1, 'is_active' => true]);
    $this->startMission($user);
    Carbon::setTestNow('2025-01-01 12:00:45');
    $this->postJson('/mission/status-pruefen')->assertOk()->assertJson(['status' => 'completed']);
    $this->assertDatabaseHas('missions', ['user_id' => $user->id, 'completed' => true]);
    $this->assertDatabaseHas('user_points', ['user_id' => $user->id, 'team_id' => $user->currentTeam->id, 'points' => 7]);
});

test('check mission status uses active special offer rule', function (): void {
    Carbon::setTestNow('2025-01-01 12:00:00');
    $user = $this->actingMember();
    $this->actingAs($user);
    MaddraxiversumBaxxSpecialOffer::create(['points' => 11, 'every_count' => 1, 'ends_at' => now()->addDay(), 'is_active' => true]);
    $this->startMission($user);
    Carbon::setTestNow('2025-01-01 12:00:45');
    $this->postJson('/mission/status-pruefen')->assertOk()->assertJson(['status' => 'completed']);
    $this->assertDatabaseHas('user_points', ['user_id' => $user->id, 'team_id' => $user->currentTeam->id, 'points' => 11]);
    expect(UserPoint::count())->toBe(1);
});

test('migration provides a purchasable maddraxiversum reward that unlocks the map', function (): void {
    // The test seeder already creates the reward; remove it so only the migration can provide it.
    Reward::where('slug', 'maddraxiversum')->delete();
    (require database_path('migrations/2026_12_11_120000_add_maddraxiversum_reward.php'))->up();

    $reward = Reward::where('slug', 'maddraxiversum')->sole();
    expect($reward->is_active)->toBeTrue()
        ->and($reward->cost_baxx)->toBe(9)
        ->and($reward->category)->toBe('Maddraxiversum');

    $user = $this->actingMember('Mitglied', 9);
    $this->actingAs($user);
    $this->get('/maddraxiversum')->assertViewHas('showMap', false);

    app(RewardService::class)->purchaseReward($user, $reward);

    $this->get('/maddraxiversum')->assertOk()->assertViewHas('showMap', true);
});

test('maddraxiversum reward migration keeps purchases and admin changes across rollbacks', function (): void {
    $reward = Reward::where('slug', 'maddraxiversum')->firstOrFail();
    $user = $this->actingMember('Mitglied', 9);
    $this->purchaseMaddraxiversumReward($user);
    $reward->update(['cost_baxx' => 20]);
    $migration = require database_path('migrations/2026_12_11_120000_add_maddraxiversum_reward.php');

    $migration->down();
    $migration->down();
    expect($reward->fresh()->is_active)->toBeFalse()
        ->and($user->hasUnlockedReward('maddraxiversum'))->toBeTrue();

    $migration->up();
    $migration->up();
    expect($reward->fresh()->is_active)->toBeTrue()
        ->and($reward->fresh()->cost_baxx)->toBe(20)
        ->and(Reward::where('slug', 'maddraxiversum')->count())->toBe(1);

    $reward->update(['is_active' => false]);
    $migration->up();
    expect($reward->fresh()->is_active)->toBeFalse();
});

test('maddraxiversum reward migration adds the rollback column when it is missing', function (): void {
    Reward::where('slug', 'maddraxiversum')->delete();
    Schema::table('rewards', fn (Blueprint $table) => $table->dropColumn('disabled_by_rollback'));

    (require database_path('migrations/2026_12_11_120000_add_maddraxiversum_reward.php'))->up();

    expect(Schema::hasColumn('rewards', 'disabled_by_rollback'))->toBeTrue()
        ->and(Reward::where('slug', 'maddraxiversum')->sole()->is_active)->toBeTrue();
});
