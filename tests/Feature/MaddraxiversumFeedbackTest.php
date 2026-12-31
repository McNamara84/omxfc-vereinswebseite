<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Mail\WebsiteFeedbackReceived;
use App\Models\Reward;
use App\Models\RewardPurchase;
use App\Services\Maddraxikon\MaddraxikonApiClient;
use App\Services\MaddraxiversumAccess;
use App\Services\RewardService;
use App\Services\WebsiteFeedback\FeedbackDeliveryService;
use App\Services\WebsiteFeedback\FeedbackRecipientResolver;
use App\Services\WebsiteFeedback\FeedbackSubmissionThrottle;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Tests\Support\MaddraxiversumPlacesCache;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(MaddraxiversumControllerTestFixtures::class);

beforeEach(function (): void {
    MaddraxiversumPlacesCache::reuse();
    Config::set('app.testing_minimal_layout', true);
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
    $this->assertDatabaseCount('visit_counters', 0);
    $this->get(route('maddraxiversum.index'))->assertOk();
    $this->assertDatabaseHas('visit_counters', ['metric' => 'section', 'bucket' => '/maddraxiversum', 'total' => 1]);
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
        ->assertViewHas('kratersee', fn (array $regions) => array_keys($regions) === ['sea'])
        ->assertSee('data-feedback-position')->assertDontSee('data-map-feedback')->assertDontSee('data-world-tile-url')
        ->assertDontSee('data-country-offers')->assertDontSee('data-country-dialog')->assertDontSee('Züri')
        ->assertSee(route('maddraxiversum.labels', 'ittalya').$query, false);
    $this->get('/maddraxiversum/orte'.$query)->assertOk()->assertDontSee('Züri');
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
    $this->get('/maddraxiversum/orte')->assertOk()->assertDontSee('Upsalaa');
    $this->mock(MaddraxikonApiClient::class)->shouldReceive('mapCities')->once()->andReturn([
        'Dreizehn Inseln' => ['printouts' => ['Koordinaten' => [['lat' => 56.05513, 'lon' => 15.58062]]]],
        'Züri' => ['printouts' => ['Koordinaten' => [['lat' => 47.37174, 'lon' => 8.54226]]]],
    ]);

    foreach ([$board, $admin] as $recipient) {
        $page = $this->actingAs($recipient)->get('/maddraxiversum'.$query)->assertOk()
            ->assertViewHas('review', $position)->assertDontSee('Züri')->assertDontSee('Beelinn')
            ->assertDontSee('data-country-offers')->assertDontSee('data-world-tile-url')->assertDontSee('data-map-feedback');
        $this->get('/maddraxiversum/orte'.$query)->assertOk()->assertSee('Upsalaa')->assertDontSee(['Züri', 'Beelinn']);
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
    $this->get($url([]))->assertOk()->assertDontSee('Züri');
    $this->get('/maddraxiversum/orte?'.parse_url($url([]), PHP_URL_QUERY))->assertOk()->assertSee('Rooma')->assertDontSee('Züri');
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
