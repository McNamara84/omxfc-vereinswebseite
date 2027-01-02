<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\MaddraxiversumAccess;
use App\Support\MaddraxiversumFog;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Cache\Events\KeyWritten;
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
})->with(['swerdlowsk', 'poolen', 'perm', 'komi', 'tjumen', 'magadan', 'kratersee', 'ittalya', 'suizza', 'doyzland', 'beljeq', 'fraace', 'britana', 'alanta', 'sveedi', 'thul-izela', 'new-york', 'new-jersey', 'sylvaania', 'district-of-columbia', 'maryland', 'floydaa', 'virginia', 'tennessee', 'north-carolina', 'south-carolina', 'georgia', 'texx', 'arkansas', 'new-mexico', 'oklahoma', 'arizona', 'nevada', 'calfoonien', 'oregon', 'washington', 'britisch-kolumbien', 'yukon', 'alaska', 'tschukotka', 'nordwest-territorien', 'nordmeer', 'pazifa', 'midaa', 'randmeere']);

test('regional terrain covers every site and masks even the scaled parent blocks', function (string $region, array $samples): void {
    $root = resource_path('maps/maddraxiversum');
    $levels = File::json("{$root}/{$region}/coverage.json");
    foreach (File::json($root.'/places.json') as $place) {
        if ($place['region'] !== $region) {
            continue;
        }
        foreach (range(7, 12) as $z) {
            $x = (int) floor(($place['lon'] + 180) * (1 << $z) / 360);
            $y = (int) floor((1 - asinh(tan(deg2rad($place['lat']))) / M_PI) * (1 << $z) / 2);
            $ranges = array_chunk($levels[$z][$y] ?? [], 2);
            $this->assertTrue(array_any($ranges, fn ($range) => $range[0] <= $x && $x <= $range[1]), "{$place['name']} Z{$z}");
        }
    }
    foreach ([[], [$region]] as $countries) {
        $this->actingAs($this->unlockedMapMember($countries));
        foreach ($samples as [$z, $lat, $lon]) {
            $x = (int) floor(($lon + 180) * (256 << $z) / 360);
            $y = (int) floor((1 - asinh(tan(deg2rad($lat))) / M_PI) * (256 << $z) / 2);
            $tile = $this->get("/karten/erde/karte/ittalya/{$z}/".intdiv($x, 256).'/'.intdiv($y, 256))->assertOk();
            $image = imagecreatefromstring($tile->streamedContent());
            $this->assertNotFalse($image);
            expect(imagecolorat($image, $x % 256, $y % 256) > 0)->toBe($countries !== []);
        }
    }
})->with([
    ['magadan', [[4, 60.18, 150.0], [5, 61.13, 152.0], [6, 62.22, 158.0], [12, 62.55, 154.0],
        [12, 62.52198, 151.9883], [12, 59.566667, 150.8]]],
    ['poolen', [[4, 52.09, 19.32], [5, 52.09, 19.32], [6, 52.216667, 21.033333], [12, 52.09, 19.32],
        [12, 52.24873, 21.0135], [12, 54.350556, 18.652778], [12, 54.733333, 20.483333], [12, 50.793, 15.739722]]],
    ['swerdlowsk', [[4, 59.125, 61.55], [5, 59.05, 62.0], [6, 60.0, 59.5], [12, 59.125, 61.55],
        [12, 60.0, 59.5], [12, 58.8, 59.3], [12, 58.1, 59.65]]],
    ['perm', [[4, 58.8, 56.0], [5, 59.35, 55.9], [6, 58.010455, 56.229443], [12, 58.8, 56.0],
        [12, 58.010455, 56.229443], [12, 58.3, 55.7], [12, 58.1544, 56.34132], [12, 58.665, 58.74]]],
    ['komi', [[4, 64.4, 55.0], [5, 64.4, 54.3], [6, 63.56, 53.7], [12, 64.4, 55.0],
        [12, 61.667, 50.817], [12, 65.04374, 59.75539], [12, 62.25778, 59.29806], [12, 67.5, 64.033]]],
    ['tjumen', [[4, 63.5, 72.0], [5, 64.52, 69.1], [6, 58.55, 68.1], [12, 63.5, 72.0],
        [12, 57.155, 65.54], [12, 61.0, 69.02], [12, 66.383, 72.561], [12, 67.9, 74.9]]],
]);

test('low zoom tiles reuse the rendered PNG only after authorization and for matching source, coordinates and fog', function (): void {
    $owner = $this->unlockedMapMember(['doyzland']);
    $other = $this->unlockedMapMember(['doyzland']);
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $url = '/karten/erde/karte/ittalya/6/33/21';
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
    $this->actingAs($admin)->get('/karten/erde/karte/welt/6/33/21')->assertOk();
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
    $this->get('/karten/erde/karte/ittalya/6/33/22')->assertOk();
    $polygon = resource_path('maps/maddraxiversum/doyzland.json');
    $files->shouldReceive('get')->with($polygon)->andReturn(file_get_contents($polygon)."\n");
    $this->get($url)->assertOk();
    expect($changed)->not->toBe($png)
        ->and(array_unique($writes))->toHaveCount(5)
        ->and($hits)->toHaveCount(1);
});

test('the free Pazifa sites use the same Calfoonien coastline before and after purchase', function (): void {
    // Die beiden Länder- und Meereskarten überlappen sich hier. Die neue Küste
    // bestimmt das Gelände, die Freischaltung ausschließlich den Kartennebel.
    foreach ([[], ['calfoonien']] as $countries) {
        $this->actingAs($this->unlockedMapMember($countries));
        foreach ([1582 => [241, 'Sub’Sisco'], 1585 => [14, 'Sisco South']] as $y => [$v, $name]) {
            $response = $this->get("/karten/erde/karte/ittalya/12/655/{$y}")->assertOk()
                ->assertHeader('Content-Type', 'image/png');
            expect($response->headers->get('Cache-Control'))->toContain('private', 'no-store');
            $tile = imagecreatefromstring($response->streamedContent());
            $block = imagecreatefromwebp(resource_path('maps/maddraxiversum/calfoonien/12/163/'.intdiv($y, 4).'.webp'));
            $pixel = imagecolorat($tile, 80, $v);
            $this->assertSame(imagecolorat($block, 3 * 256 + 80, ($y % 4) * 256 + $v), $pixel, $name);
            expect([imagesx($tile), imagesy($tile)])->toBe([256, 256])
                ->and($pixel)->toBeGreaterThan(0)->toBeLessThan(1 << 24);
            if ($y === 1585) {
                // Die Oase der Hundert liegt auf derselben Kachel wie Sisco South.
                $oasis = imagecolorat($tile, 165, 110);
                expect($oasis)->toBe($countries ? imagecolorat($block, 3 * 256 + 165, 256 + 110) : 0);
            }
        }
    }
});

test('all six detail levels return the right 256 pixel crop under the fog', function (string $region, array $samples): void {
    $this->actingAs($this->unlockedMapMember(isset(MaddraxiversumAccess::COUNTRIES[$region]) ? [$region] : []));
    foreach ($samples as [$z, $x, $y, $u, $v]) {
        $response = $this->get("/karten/erde/karte/ittalya/{$z}/{$x}/{$y}")->assertOk()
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
    $this->get("/karten/erde/karte/welt/{$z}/{$x}/{$y}")->assertForbidden();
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
    'Tennessee vom Great Valley zum Miispii' => ['tennessee', [
        [7, 33, 50, 103, 88], [8, 66, 100, 207, 177], [9, 133, 201, 158, 99],
        [10, 267, 402, 60, 199], [11, 534, 805, 120, 142], [12, 1068, 1611, 241, 28],
        [12, 1092, 1608, 236, 210], [12, 1065, 1618, 54, 126], [12, 1023, 1620, 113, 86],
        [12, 1108, 1600, 166, 180], [12, 1111, 1604, 1, 0], [12, 1111, 1604, 183, 6],
        [12, 1098, 1608, 180, 2], [12, 1094, 1609, 109, 26], [12, 1023, 1621, 188, 199],
    ]],
    'North Carolina von Ashville bis Roanoke Island' => ['north-carolina', [
        [7, 35, 50, 142, 123], [8, 71, 100, 28, 247], [9, 142, 201, 56, 238],
        [10, 284, 403, 113, 220], [11, 568, 807, 227, 185], [12, 1137, 1615, 199, 115],
        [12, 1108, 1614, 191, 29], [12, 1153, 1611, 69, 137], [12, 1111, 1613, 242, 192],
        [12, 1150, 1611, 185, 65], [12, 1186, 1609, 151, 78], [12, 1187, 1610, 36, 1],
    ]],
    'South Carolina von Coolamba bis Chaalston' => ['south-carolina', [
        [7, 35, 51, 48, 33], [8, 70, 102, 96, 67], [9, 140, 204, 192, 134],
        [10, 281, 409, 128, 13], [11, 563, 818, 0, 27], [12, 1126, 1636, 0, 54],
        [12, 1138, 1652, 143, 229], [12, 1106, 1621, 200, 249], [12, 1138, 1651, 10, 178],
        [12, 1128, 1638, 104, 163],
    ]],
    'Georgia von den Appalachen bis zur Gezeitenküste' => ['georgia', [
        [7, 33, 51, 254, 60], [8, 67, 102, 253, 120], [9, 135, 204, 250, 241],
        [10, 271, 409, 244, 227], [11, 543, 819, 233, 198], [12, 1087, 1639, 211, 141],
        [12, 1087, 1641, 104, 39], [12, 1090, 1639, 21, 23], [12, 1090, 1638, 9, 250],
        [12, 1094, 1624, 103, 38], [12, 1111, 1679, 199, 19], [12, 1121, 1671, 173, 244],
    ]],
    'Texx von der Prärie bis zur Gomex-See' => ['texx', [
        [7, 27, 50, 201, 157], [8, 55, 101, 147, 58], [9, 111, 202, 39, 116],
        [10, 222, 404, 78, 233], [11, 444, 809, 157, 210], [12, 889, 1619, 58, 165],
        [12, 836, 1666, 129, 81], [12, 946, 1652, 142, 206], [12, 904, 1621, 253, 131],
        [12, 902, 1619, 153, 233], [12, 898, 1618, 224, 12], [12, 891, 1614, 50, 77],
        [12, 927, 1697, 93, 100], [12, 962, 1693, 192, 5], [12, 972, 1689, 104, 163],
        [12, 939, 1719, 200, 61], [12, 889, 1619, 50, 214], [12, 887, 1619, 113, 216],
    ]],
    'Britisch-Kolumbien von Wenkuuwa bis zum Lake Lindeman' => ['britisch-kolumbien', [
        [7, 20, 43, 57, 208], [8, 40, 87, 115, 161], [9, 80, 175, 231, 67],
        [10, 161, 350, 207, 135], [11, 323, 701, 158, 15], [12, 647, 1402, 60, 30],
        [12, 647, 1401, 51, 168], [12, 550, 1338, 242, 209], [12, 510, 1194, 245, 79],
        [12, 617, 1396, 200, 79], [12, 509, 1196, 77, 92], [12, 605, 1214, 242, 110],
    ]],
    'Nordwest-Territorien vom Peel River bis zum Großen Bärensee' => ['nordwest-territorien', [
        [7, 16, 31, 10, 41], [8, 32, 62, 21, 83], [9, 64, 124, 42, 167],
        [10, 128, 249, 84, 78], [11, 256, 498, 169, 157], [12, 513, 997, 83, 59],
        [12, 512, 997, 58, 130], [12, 584, 1031, 120, 71], [12, 499, 999, 167, 135],
        [12, 645, 1061, 154, 168], [12, 655, 1048, 252, 58], [12, 705, 1065, 253, 126],
    ]],
    'Tschukotka von der Beringstraße bis Tscherskij' => ['tschukotka', [
        [7, 2, 32, 37, 109], [8, 4, 64, 75, 219], [9, 8, 129, 151, 183],
        [10, 17, 259, 47, 111], [11, 34, 518, 95, 222], [12, 68, 1037, 190, 189],
        [12, 3883, 957, 145, 18], [12, 68, 1037, 189, 208], [12, 115, 1036, 158, 212],
        [12, 68, 1037, 199, 224], [12, 3993, 1019, 153, 155],
    ]],
    'Alaska von der Missionsstation bis Berbow' => ['alaska', [
        [7, 12, 31, 90, 243], [8, 24, 63, 180, 231], [9, 49, 127, 105, 206],
        [10, 98, 255, 211, 156], [11, 197, 511, 167, 57], [12, 395, 1022, 78, 115],
        [12, 395, 1022, 168, 3], [12, 441, 999, 191, 41], [12, 540, 1265, 145, 56],
        [12, 518, 1227, 154, 42], [12, 508, 1201, 109, 180], [12, 135, 1048, 129, 151],
    ]],
    'Yukon von Whitehorse bis zum Porcupine' => ['yukon', [
        [7, 15, 34, 173, 119], [8, 31, 68, 91, 238], [9, 62, 137, 182, 220],
        [10, 125, 275, 109, 185], [11, 250, 551, 218, 115], [12, 501, 1102, 181, 231],
        [12, 511, 1172, 90, 226], [12, 461, 1090, 147, 209], [12, 537, 1177, 102, 187],
        [12, 485, 1122, 153, 196], [12, 456, 993, 193, 121], [12, 444, 997, 121, 190],
    ]],
    'Washington von Sjettle bis zum Wind River' => ['washington', [
        [7, 20, 44, 129, 180], [8, 41, 89, 2, 104], [9, 82, 178, 4, 208],
        [10, 164, 357, 8, 160], [11, 328, 715, 17, 64], [12, 656, 1430, 34, 128],
        [12, 656, 1429, 90, 157], [12, 655, 1430, 240, 66], [12, 660, 1460, 223, 49],
        [12, 686, 1440, 183, 0], [12, 668, 1417, 26, 57], [12, 641, 1425, 52, 87],
    ]],
    'Oregon von der Küste bis ins Hochland' => ['oregon', [
        [7, 20, 45, 97, 200], [8, 40, 91, 194, 144], [9, 81, 183, 132, 32],
        [10, 163, 366, 9, 65], [11, 326, 732, 19, 131], [12, 652, 1465, 38, 7],
        [12, 652, 1464, 99, 221], [12, 663, 1467, 83, 117], [12, 632, 1500, 212, 20],
        [12, 677, 1489, 52, 58],
    ]],
    'Calfoonien von Heerlon bis Borrego Springs' => ['calfoonien', [
        [7, 21, 51, 245, 28], [8, 43, 102, 234, 56], [9, 87, 204, 212, 112],
        [10, 175, 408, 169, 224], [11, 351, 817, 83, 192], [12, 702, 1635, 166, 129],
        [12, 655, 1585, 165, 110], [12, 661, 1589, 40, 124], [12, 663, 1592, 246, 191],
        [12, 685, 1598, 30, 133], [12, 684, 1611, 48, 139], [12, 680, 1548, 239, 129],
        [12, 665, 1571, 193, 154], [12, 696, 1600, 161, 120], [12, 695, 1584, 92, 7],
        [12, 711, 1636, 188, 226], [12, 703, 1626, 171, 193], [12, 723, 1646, 233, 99],
    ]],
    'Nevada von Las Vegas über die Mojave bis nach Reeno' => ['nevada', [
        [7, 23, 50, 16, 47], [8, 46, 100, 32, 95], [9, 92, 200, 64, 191],
        [10, 184, 401, 128, 126], [11, 369, 802, 0, 253], [12, 738, 1605, 0, 250],
        [12, 684, 1557, 199, 158], [12, 683, 1557, 25, 203], [12, 685, 1557, 178, 165],
        [12, 685, 1563, 167, 14], [12, 737, 1607, 144, 36], [12, 737, 1606, 142, 206],
        [12, 744, 1599, 124, 11], [12, 730, 1590, 83, 238], [12, 716, 1560, 210, 170],
        [12, 742, 1607, 102, 188], [12, 735, 1612, 126, 145], [12, 682, 1557, 237, 90],
    ]],
    'Arizona vom Graancan über Mandaluz bis zum Dam' => ['arizona', [
        [7, 24, 50, 52, 62], [8, 48, 100, 104, 124], [9, 96, 200, 209, 248],
        [10, 193, 401, 163, 240], [11, 387, 803, 71, 225], [12, 774, 1607, 142, 195],
        [12, 742, 1608, 137, 55], [12, 782, 1597, 252, 193], [12, 765, 1636, 48, 190],
        [12, 750, 1643, 43, 20], [12, 760, 1649, 217, 167], [12, 784, 1622, 207, 9],
        [12, 775, 1607, 86, 235], [12, 760, 1637, 90, 195], [12, 760, 1649, 73, 216],
        [12, 775, 1607, 104, 51], [12, 774, 1608, 185, 69], [12, 765, 1636, 112, 215],
    ]],
    'Oklahoma vom Tal der Nebel bis Tinker' => ['oklahoma', [
        [7, 28, 50, 240, 55], [8, 57, 100, 225, 110], [9, 115, 200, 195, 220],
        [10, 231, 401, 134, 184], [11, 463, 803, 13, 113], [12, 926, 1606, 27, 227],
        [12, 938, 1615, 122, 226], [12, 938, 1615, 133, 239], [12, 939, 1616, 244, 164],
        [12, 925, 1606, 177, 109], [12, 926, 1607, 184, 152], [12, 925, 1605, 210, 163],
    ]],
    'New Mexico von Nagii bis zum Iskatán' => ['new-mexico', [
        [7, 25, 50, 176, 38], [8, 51, 100, 97, 77], [9, 102, 200, 195, 154],
        [10, 205, 401, 134, 52], [11, 411, 802, 12, 104], [12, 822, 1604, 25, 208],
        [12, 822, 1656, 101, 42], [12, 835, 1619, 18, 123], [12, 871, 1622, 176, 151],
        [12, 822, 1604, 91, 162], [12, 838, 1610, 86, 64], [12, 858, 1644, 192, 127],
    ]],
    'Arkansas vom Steinviadukt zum Miispii' => ['arkansas', [
        [7, 30, 50, 156, 128], [8, 61, 101, 56, 0], [9, 122, 202, 113, 1],
        [10, 244, 404, 226, 3], [11, 489, 808, 197, 6], [12, 979, 1616, 138, 13],
        [12, 1022, 1620, 194, 106], [12, 985, 1608, 86, 192], [12, 1018, 1620, 183, 143],
    ]],
    'Virginia vom Shenandoah bis zur Chesapeake Bay' => ['virginia', [
        [7, 36, 49, 118, 147], [8, 72, 97, 69, 254], [9, 142, 198, 78, 208],
        [10, 279, 398, 42, 78], [11, 590, 798, 5, 59], [12, 1129, 1599, 114, 135],
        [12, 1147, 1588, 136, 96], [12, 1146, 1587, 165, 224], [12, 1183, 1596, 1, 18],
        [12, 1183, 1595, 51, 88], [12, 1180, 1595, 42, 167], [12, 1179, 1596, 230, 173],
        [12, 1179, 1594, 220, 121], [12, 1181, 1595, 130, 115], [12, 1168, 1572, 146, 96],
        [12, 1170, 1566, 63, 28], [12, 1178, 1598, 171, 134], [12, 1179, 1595, 215, 14],
    ]],
    'Floydaa, die beiden Küsten und der Ok’cho’bee-See' => ['floydaa', [
        [7, 35, 53, 67, 98], [8, 69, 105, 238, 91], [9, 138, 214, 185, 147],
        [10, 282, 432, 51, 89], [11, 565, 854, 48, 47], [12, 1131, 1709, 71, 57],
        [12, 1128, 1729, 205, 102], [12, 1128, 1708, 114, 74], [12, 1118, 1685, 228, 180],
        [12, 1107, 1718, 74, 225], [12, 1106, 1717, 8, 15], [12, 1109, 1716, 205, 155],
    ]],
    'Maryland, Chesapeake Bay und die acht Ortszeichen' => ['maryland', [
        [7, 36, 48, 135, 213], [8, 73, 97, 14, 171], [9, 146, 195, 28, 86],
        [10, 292, 390, 56, 173], [11, 584, 781, 112, 91], [12, 1168, 1562, 224, 183],
        [12, 1176, 1561, 74, 52], [12, 1179, 1561, 224, 151], [12, 1171, 1565, 0, 148],
        [12, 1176, 1572, 137, 201], [12, 1181, 1566, 207, 38], [12, 1183, 1565, 62, 230],
        [12, 1184, 1562, 65, 162],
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
        [10, 917, 479, 157, 116], [11, 1835, 958, 59, 232],
        [12, 3670, 1917, 119, 209], [12, 3670, 1918, 155, 17],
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
    'Thul’Izela, Lager, Vulkan, Delta und Eiskuppel' => ['thul-izela', [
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

test('overview tiles keep the Z7 relief and ice cover at every zoom', function (string $region, array $samples): void {
    $maps = resource_path('maps/maddraxiversum');
    $sample = imagecreatetruecolor(1, 1);

    // Weltpixel auf Z7, deren gesamte Fläche auch auf Z0 innerhalb der Region liegt.
    foreach ($samples as [$px, $py]) {
        $detail = imagecreatefromwebp($maps.'/'.$region.'/7/'.intdiv($px, 1024).'/'.intdiv($py, 1024).'.webp');
        foreach (range(0, 6) as $zoom) {
            $scale = 1 << (7 - $zoom);
            $x = intdiv($px, $scale);
            $y = intdiv($py, $scale);
            $path = $zoom.'/'.intdiv($x, 256).'/'.intdiv($y, 256).'.png';
            $tile = imagecreatefrompng($maps.'/'.$path);
            $actual = imagecolorat($tile, $x % 256, $y % 256);

            // Den entsprechenden Ausschnitt im 1024er-Block auf ein Pixel mitteln.
            imagecopyresampled($sample, $detail, 0, 0, ($x * $scale) % 1024, ($y * $scale) % 1024, 1, 1, $scale, $scale);
            $expected = imagecolorat($sample, 0, 0);
            foreach ([0, 8, 16] as $shift) {
                $this->assertEqualsWithDelta(($expected >> $shift) & 255, ($actual >> $shift) & 255, 2, $path);
            }
        }
    }
})->with([
    'Thul’Izela' => ['thul-izela', [[14763, 8370], [14800, 8484], [14907, 8559], [14622, 8676]]],
    'Tschukotka' => ['tschukotka', [[273, 8102], [32312, 7890], [31584, 8079], [32130, 7841], [32039, 8527]]],
    'Nordwest-Territorien' => ['nordwest-territorien', [[5643, 8739], [5249, 8396], [4678, 8251], [4106, 7978], [5097, 8922]]],
    'Alaska' => ['alaska', [[3162, 8179], [2093, 8739], [2730, 7841], [2275, 7333], [3003, 8943]]],
    'Yukon' => ['yukon', [[4013, 8823], [3884, 8982], [3654, 7947], [4090, 9383]]],
    'Britisch-Kolumbien' => ['britisch-kolumbien', [[5015, 10490], [5382, 10856], [4847, 9715], [5077, 10758]]],
]);

test('Thul’Izela keeps the lowlands open and the glaciers frozen across detail zooms', function (float $lat, float $lon, bool $ice): void {
    foreach (range(7, 12) as $zoom) {
        $size = 256 << $zoom;
        $x = (int) (($lon + 180) / 360 * $size);
        $y = (int) ((1 - asinh(tan(deg2rad($lat))) / M_PI) / 2 * $size);
        $path = "maps/maddraxiversum/thul-izela/{$zoom}/".intdiv($x, 1024).'/'.intdiv($y, 1024).'.webp';
        $block = imagecreatefromwebp(resource_path($path));
        $color = imagecolorsforindex($block, imagecolorat($block, $x % 1024, $y % 1024));

        // Schnee und Eis bleiben deutlich heller als Tundra, Fels und Flusswasser.
        $this->assertSame(0, $color['alpha'], $path);
        $this->assertSame($ice, min($color['green'], $color['blue']) > 170, $path);
    }
})->with([
    'Tal im Norden' => [65.72, -17.8, false],
    'Vatnajökull' => [64.45, -16.8, true],
    'Lager der Izekos' => [64.0085, -22.251, false],
    'Delta' => [64.016, -22.193, false],
    'frühere Gletscherzunge östlich des Deltas' => [63.985, -22.14, false],
    'Eiskuppel neben der Öffnung' => [64.127, -21.806, true],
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
        $response = $this->get("/karten/erde/karte/welt/{$z}/{$x}/{$y}")->assertOk();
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
    $response = $this->get('/karten/erde/karte/ittalya/12/1763/2048')->assertOk();
    $tile = imagecreatefromstring($response->streamedContent()) ?: $this->fail('Ungültige PNG-Kachel');
    $source = imagecreatefromwebp(resource_path('maps/maddraxiversum/alanta/9/55/64.webp')) ?: $this->fail('Ungültiger WebP-Block');
    expect([imagesx($tile), imagesy($tile)])->toBe([256, 256])
        ->and(imagecolorat($tile, 128, 128))->toBe(imagecolorat($source, 112, 16))->toBeBetween(1, 0xFFFFFF);

    $fog = new MaddraxiversumFog;
    expect($fog->contains(-35.4117361, 21.3218501))->toBeTrue()
        ->and($fog->contains(-34.2, 21.32))->toBeFalse()
        ->and($fog->regionAt(-35.41, 22.1))->toBe('sea'); // Östlich von Kolay schließt die Midaa-See an.
});

test('the Ural relief blends into Perm while both sides retain their own purchase boundary', function (): void {
    // Auf Z9 schneidet die Grenze bei 58,6° N die Kachel 340/152 zwischen den beiden Messpunkten.
    $block = imagecreatefromwebp(resource_path('maps/maddraxiversum/swerdlowsk/9/85/38.webp'));
    $this->assertNotFalse($block);
    expect(imagecolorat($block, 70, 149) >> 24)->toBeBetween(1, 126)
        ->and(imagecolorat($block, 140, 149) >> 24)->toBe(0);

    foreach ([['perm'], ['swerdlowsk'], ['perm', 'swerdlowsk']] as $countries) {
        $this->actingAs($this->unlockedMapMember($countries));
        $response = $this->get('/karten/erde/karte/ittalya/9/340/152')->assertOk();
        $tile = imagecreatefromstring($response->streamedContent());
        $this->assertNotFalse($tile);
        expect(imagecolorat($tile, 70, 149) > 0)->toBe(in_array('perm', $countries, true))
            ->and(imagecolorat($tile, 140, 149) > 0)->toBe(in_array('swerdlowsk', $countries, true));
    }
});

test('a shared Alpine tile preserves both regions and blends the transparent border', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $response = $this->actingAs($admin)->get('/karten/erde/karte/welt/12/2138/1455')->assertOk();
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

test('northern ice and tundra stay opaque across regional seams in overview and detail tiles', function (): void {
    $this->actingAs($this->unlockedMapMember(['alaska', 'yukon', 'nordwest-territorien', 'britisch-kolumbien', 'washington']));

    // An der Grenze bei MX 68 schien früher die weiße Eiskarte durch.
    foreach ([[67.56, -141, true], [67, -135.2, false], [60, -130, false], [49, -119, false]] as [$lat, $lon, $vertical]) {
        foreach (range(6, 12) as $z) {
            $size = 256 << $z;
            $x = (int) round(($lon + 180) / 360 * $size);
            $y = (int) round((1 - asinh(tan(deg2rad($lat))) / M_PI) / 2 * $size);
            $path = $z.'/'.intdiv($x, 256).'/'.intdiv($y, 256);
            $tile = imagecreatefromstring($this->get("/karten/erde/karte/ittalya/{$path}")->assertOk()->streamedContent());
            $u = $x % 256;
            $v = $y % 256;
            $delta = 0;
            for ($i = 0; $i < 256; $i++) {
                $a = $vertical ? imagecolorat($tile, $u - 1, $i) : imagecolorat($tile, $i, $v - 1);
                $b = $vertical ? imagecolorat($tile, $u, $i) : imagecolorat($tile, $i, $v);
                $this->assertSame(0, ($a | $b) >> 24, $path);
                $this->assertGreaterThan(0, min($a, $b), $path);
                foreach ([0, 8, 16] as $shift) {
                    $delta += abs((($a >> $shift) & 255) - (($b >> $shift) & 255));
                }
            }
            $this->assertLessThan(20, $delta / (256 * 3), $path);
            if ($vertical) {
                $this->assertLessThan(175, imagecolorat($tile, $u, $v) & 255, $path);
            }
        }
    }
});

test('the terrain correction never reveals the unpaid side of the Porcupine', function (): void {
    $this->actingAs($this->unlockedMapMember(['alaska']));
    $tile = imagecreatefromstring($this->get('/karten/erde/karte/ittalya/8/27/62')->assertOk()->streamedContent());
    expect(imagecolorat($tile, 164, 23))->toBeGreaterThan(0)
        ->and(imagecolorat($tile, 212, 23))->toBe(0);
});

test('the world layer matches the colours of adjacent blocks at both horizontal and vertical seams', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin);
    $get = fn (int $z, int $x, int $y) => imagecreatefromstring(
        $this->get("/karten/erde/karte/welt/{$z}/{$x}/{$y}")->assertOk()->streamedContent()
    );

    foreach ([
        [8, 208, 193, true, 128],   // Südpolarmeer
        [9, 128, 235, true, 128],   // Meerenge von Paan’ma
        [10, 544, 368, false, 0],   // Ittalya
        [11, 560, 844, true, 128],  // Floydaa
        [12, 716, 868, false, 0],   // Arktis
        [12, 0, 965, true, 0],      // Tschukotka über die Datumsgrenze
        [12, 3310, 3104, false, 0], // Südpolarmeer, ausschließlich aus Z9 hochskaliert
    ] as [$z, $x, $y, $vertical, $start]) {
        $west = $x === 0 ? (1 << $z) - 1 : $x - 1;
        $a = $get($z, $vertical ? $west : $x, $vertical ? $y : $y - 1);
        $b = $get($z, $x, $y);
        $delta = 0;
        for ($i = $start; $i < $start + 128; $i++) {
            $left = $vertical ? imagecolorat($a, 255, $i) : imagecolorat($a, $i, 255);
            $right = $vertical ? imagecolorat($b, 0, $i) : imagecolorat($b, $i, 0);
            $this->assertGreaterThan(0, min($left, $right), "{$z}/{$x}/{$y}");
            foreach ([0, 8, 16] as $shift) {
                $delta += abs((($left >> $shift) & 255) - (($right >> $shift) & 255));
            }
        }
        $this->assertLessThan(10, $delta / (128 * 3), "{$z}/{$x}/{$y}");
    }
});

test('the ridges between Sylvaania and Maryland continue across the state line at every detail zoom', function (): void {
    $this->actingAs($this->unlockedMapMember(['sylvaania', 'maryland']));

    // Jeweils ein 100 Pixel breiter Ausschnitt um 39,72° N und 78,18° W.
    // Die Grenze verläuft je nach Rundung über eine oder zwei Pixelzeilen.
    foreach ([
        ['7/36/48', 0, 150],
        ['8/72/97', 52, 44],
        ['9/144/194', 156, 89],
        ['10/289/388', 107, 177],
        ['11/579/777', 10, 99],
        ['12/1158/1554', 72, 198],
    ] as [$path, $left, $row]) {
        $response = $this->get("/karten/erde/karte/ittalya/{$path}")->assertOk();
        $tile = imagecreatefromstring($response->streamedContent());
        foreach ([$row, $row + 1] as $y) {
            $delta = 0;
            for ($x = $left; $x < $left + 100; $x++) {
                $above = imagecolorat($tile, $x, $y - 1);
                $below = imagecolorat($tile, $x, $y);
                $this->assertNotSame(0, $above, $path);
                $this->assertNotSame(0, $below, $path);
                foreach ([0, 8, 16] as $shift) {
                    $delta += abs((($above >> $shift) & 255) - (($below >> $shift) & 255));
                }
            }

            // Natürliche Helligkeitsunterschiede zulassen. Die alte Kante lag bei 41 bis 60 pro Farbkanal.
            $this->assertLessThan(25, $delta / 300, $path);
        }
    }
});

test('the Midmeer fills the transition from the Ittalya detail layer to open water', function (): void {
    $admin = $this->actingMember('Admin');
    $this->purchaseMaddraxiversumReward($admin);
    $this->actingAs($admin);
    $fog = $this->get('/karten/erde/karte/ittalya/12/2197/1537?layer=welt')->assertOk();
    $world = $this->get('/karten/erde/karte/welt/12/2197/1537')->assertOk();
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
    $this->get('/karten/erde/karte/welt/0/0/0')->assertForbidden();
    $this->get('/karten/erde/karte/ittalya/0/0/0')->assertForbidden();
    $this->get('/karten/erde/karte/ittalya/12/2212/1538')->assertForbidden();
    $this->getJson('/karten/erde/karte/ittalya/beschriftungen')->assertForbidden();
    $this->getJson('/karten/erde/karte/welt/beschriftungen')->assertForbidden();
    $this->getJson('/karten/erde/karte/ittalya/reiserouten')->assertForbidden();
    $this->getJson('/karten/erde/karte/welt/reiserouten')->assertForbidden();
    $this->purchaseMaddraxiversumReward($admin);

    $this->get('/karten/erde')->assertOk()
        ->assertSee('data-maddraxiversum-fog checked', false)
        ->assertSee('data-world-journeys-url="'.route('karten.erde.journeys', 'welt').'"', false)
        ->assertSee('data-world-labels-url="'.route('karten.erde.labels', 'welt').'"', false)
        ->assertSee('data-world-tile-url="'.url('karten/erde/karte/welt/{z}/{x}/{y}').'"', false);
    foreach (['0/0/0', '4/8/5', '5/16/10', '5/17/11', '6/33/21', '6/34/23', '6/63/63'] as $path) {
        $world = $this->get("/karten/erde/karte/welt/{$path}")->assertOk()->assertHeader('Content-Type', 'image/png');
        expect($world->headers->get('Cache-Control'))->toContain('private', 'no-store');
        $this->assertFileEquals(resource_path("maps/maddraxiversum/{$path}.png"), $world->baseResponse->getFile()->getPathname());
    }
    $this->get('/karten/erde/karte/welt/7/0/0')->assertOk()->assertHeader('Content-Type', 'image/png');
    foreach (['0/1/0', '4/16/0', '5/0/32', '6/64/0', '6/0/64', '7/0/128', '12/4096/1538', '12/2212/4096', '13/4424/3076'] as $path) {
        $this->get("/karten/erde/karte/welt/{$path}")->assertNotFound();
    }
});

test('other roles cannot bypass the fog', function (string $role): void {
    $user = $this->actingMember($role);
    if ($role !== 'Ehrenmitglied') {
        $this->purchaseMaddraxiversumReward($user);
    }
    $this->actingAs($user);
    $this->get('/karten/erde?nebel=aus')->assertViewHas('showMap', true)
        ->assertDontSee('data-maddraxiversum-fog')->assertDontSee('data-world-tile-url');
    $this->get('/karten/erde/karte/welt/3/4/2')->assertForbidden();
    $this->get('/karten/erde/karte/welt/6/34/23')->assertForbidden();
    $this->getJson('/karten/erde/karte/welt/beschriftungen')->assertForbidden();
    $this->getJson('/karten/erde/karte/welt/reiserouten')->assertForbidden();
})->with(['Mitglied', 'Ehrenmitglied', 'Vorstand', 'Kassenwart', 'Mitwirkender']);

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

test('fog keeps adjacent purchases and subpixel edges when changing the viewport', function (): void {
    // Both rectangles span the view vertically. None of their corners are in it.
    File::partialMock()->shouldReceive('get')->with(MaddraxiversumFog::maskPath('texx'))
        ->andReturn('{"west":[[-101,30],[-100,30],[-100,32],[-101,32]],"empty":[]}');
    File::shouldReceive('get')->with(MaddraxiversumFog::maskPath('georgia'))
        ->andReturn('{"east":[[-100,30],[-99,30],[-99,32],[-100,32]]}');

    $both = new MaddraxiversumFog(['texx', 'georgia']);
    $west = new MaddraxiversumFog(['texx']);
    expect($both->revealsLabel(31.5, -100.001, 12, 72, 18))->toBeTrue()
        ->and($west->revealsLabel(31.5, -100.001, 12, 72, 18))->toBeFalse();

    $world = 256 << 12;
    $left = (int) round($world * 80 / 360);
    $top = (int) round($world * (1 - asinh(tan(deg2rad(31.5))) / M_PI) / 2);
    $sample = static function (MaddraxiversumFog $fog, int $x) use ($top): int {
        $plan = imagecreatetruecolor(8, 8);
        imagefill($plan, 0, 0, 0xFFFFFF);
        $fog->applyCityPlan($plan, 1, $x, $top);

        return imagecolorat($plan, 0, 0);
    };

    // The west polygon ends just before the first pixel but rounds onto it
    // at fourfold resolution. Reusing the mask elsewhere must not lose it.
    expect($sample($west, $left + 1))->toBe(0)
        ->and($sample($west, $left))->toBeBetween(1, 0xFFFFFE)
        ->and($sample($both, $left))->toBe(0xFFFFFF)
        ->and($sample($west, $left - 10))->toBe(0xFFFFFF);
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
        ['5/17/10', [[49, 126], [41, 58], [51, 118], [35, 7], [83, 25], [143, 126]], [[18, 5]], []],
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
        // Mit Poolen sind beide Seiten der Küste am Kalten Sund sichtbar.
        ['6/35/20', [[111, 111], [0, 95]], [], []],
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
        ['6/34/20', [[98, 253], [83, 116], [81, 255], [79, 14], [71, 15], [166, 51], [188, 1], [198, 2], [176, 3], [192, 150]], [[37, 10], [60, 8], [24, 17]], []],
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
        // Mit Texx ist das Landesinnere sichtbar. Südlich des Rio Grande bleibt der Nebel.
        ['5/7/13', [[210, 180], [16, 16]], [[18, 139]], []],
        // Die Pazifa-Grenze darf auch zwischen den Stützpunkten kein Land in Mexiko freilegen.
        ['6/12/26', [], [[197, 45], [197, 46], [244, 82]], []],
        ['6/13/26', [], [[55, 135], [55, 136]], []],
        ['6/16/27', [[0, 53]], [], []],
        // Aoona, Sylvaania, Maryland und Virginia sind freigeschaltet.
        ['6/18/24', [[193, 58], [209, 124], [16, 16], [16, 28], [111, 102], [16, 110]], [], []],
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
        // Hinter der Pazifa-Küste ist Magadan freigeschaltet. Kamtschatka bleibt verdeckt.
        ['4/14/4', [[182, 210], [170, 161], [193, 139]], [], []],
        ['5/29/9', [[108, 165], [85, 66], [130, 22]], [], []],
        ['6/59/18', [[5, 44]], [], []],
        ['6/60/17', [[22, 196]], [[250, 247]], []],
        ['4/15/4', [], [[36, 243], [29, 224]], []],
        ['5/30/9', [], [[72, 230], [59, 193]], []],
        ['6/60/19', [], [[145, 205]], []],
        ['6/35/3', [[69, 137]], [], []],
        ['6/63/21', [[164, 35]], [], []],
        ['6/28/17', [[48, 16], [25, 1]], [], []],
        ['6/30/20', [], [[80, 176]], [[82, 219]]],
        ['6/25/43', [[130, 132]], [], []],
        ['6/32/43', [], [], [[154, 146]]],
    ] as [$path, $visible, $hidden, $coast]) {
        $response = $this->get("/karten/erde/karte/ittalya/{$path}?layer=welt")->assertOk()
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
