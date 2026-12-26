<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\WebsiteFeedback\MapFeedbackLink;
use App\Support\MaddraxiversumAtlas;
use App\Support\MaddraxiversumFog;
use Illuminate\Support\Facades\Config;
use Tests\Support\MaddraxiversumPlacesCache;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    MaddraxiversumPlacesCache::reuse();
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
