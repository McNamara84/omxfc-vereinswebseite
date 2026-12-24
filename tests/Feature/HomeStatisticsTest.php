<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BookType;
use App\Enums\Role;
use App\Models\Book;
use App\Models\BookOffer;
use App\Models\BookRequest;
use App\Models\BookSwap;
use App\Models\CoverRating;
use App\Models\Fanfiction;
use App\Models\FanfictionComment;
use App\Models\Review;
use App\Models\ReviewComment;
use App\Models\RpgCharacter;
use App\Models\Team;
use App\Models\ThreeDModel;
use App\Models\User;
use App\Services\HomeStatisticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\DomCrawler\Crawler;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

function homeStatisticsMembersTeam(): Team
{
    $team = Team::factory()->create(['name' => 'Mitglieder']);
    Team::clearMembersTeamCache();
    Cache::forever(Team::MEMBERS_TEAM_ID_CACHE_KEY, $team->id);

    return $team;
}

function homeStatisticsMember(Team $team, ?string $plz, string $land, Role $role = Role::Mitglied): User
{
    Bus::fake();
    $user = User::factory()->create(['plz' => $plz, 'land' => $land]);
    $team->users()->attach($user->id, ['role' => $role->value]);

    return $user;
}

test('statistics count distinct german states and swiss members of active members', function (): void {
    $team = homeStatisticsMembersTeam();
    homeStatisticsMember($team, '10115', 'Deutschland');
    homeStatisticsMember($team, '12043', 'Deutschland');
    homeStatisticsMember($team, '80331', 'Deutschland');
    homeStatisticsMember($team, '14467', 'Deutschland');
    homeStatisticsMember($team, '8001', 'Schweiz');
    homeStatisticsMember($team, '3011', 'Schweiz');
    homeStatisticsMember($team, '1010', 'Österreich');
    homeStatisticsMember($team, '50667', 'Deutschland', Role::Anwaerter);
    homeStatisticsMember($team, '9000', 'Schweiz', Role::Anwaerter);

    $statistics = app(HomeStatisticsService::class)->statistics();

    expect($statistics['memberCount'])->toBe(7)
        ->and($statistics['germanStateCount'])->toBe(3)
        ->and($statistics['swissMemberCount'])->toBe(2);
});

test('statistics count community content and exclude completed or deleted entries', function (): void {
    $team = homeStatisticsMembersTeam();
    $user = homeStatisticsMember($team, '10115', 'Deutschland');
    $review = Review::factory()->create(['team_id' => $team->id, 'user_id' => $user->id, 'book_id' => Book::factory()->create()->id]);

    ReviewComment::create(['review_id' => $review->id, 'user_id' => $user->id, 'content' => 'Toll']);
    ReviewComment::create(['review_id' => $review->id, 'user_id' => $user->id, 'content' => 'Gelöscht'])->delete();
    FanfictionComment::factory()->for(Fanfiction::factory()->published())->create();
    FanfictionComment::factory()->for(Fanfiction::factory())->create();
    $deletedFanfiction = Fanfiction::factory()->published()->create();
    FanfictionComment::factory()->for($deletedFanfiction)->create();
    $deletedFanfiction->delete();
    $deletedReview = Review::factory()->create(['team_id' => $team->id, 'user_id' => $user->id, 'book_id' => Book::factory()->create()->id]);
    ReviewComment::create(['review_id' => $deletedReview->id, 'user_id' => $user->id, 'content' => 'Elternrezension gelöscht']);
    $deletedReview->delete();
    CoverRating::factory()->count(3)->create();
    CoverRating::factory()->create()->delete();

    $offer = ['user_id' => $user->id, 'series' => BookType::MaddraxDieDunkleZukunftDerErde->value, 'book_number' => 1, 'book_title' => 'Roman 1', 'condition' => 'Z1'];
    BookOffer::create([...$offer, 'completed' => false]);
    BookOffer::create([...$offer, 'book_number' => 2, 'completed' => false]);
    BookOffer::create([...$offer, 'book_number' => 3, 'completed' => true]);
    BookRequest::factory()->create(['completed' => false]);
    BookRequest::factory()->create(['completed' => true]);
    $reservedOffer = BookOffer::create([...$offer, 'book_number' => 4, 'completed' => false]);
    $reservedRequest = BookRequest::factory()->create(['completed' => false]);
    BookSwap::create(['offer_id' => $reservedOffer->id, 'request_id' => $reservedRequest->id]);
    ThreeDModel::factory()->count(2)->create();
    RpgCharacter::factory()->count(4)->create();

    $statistics = app(HomeStatisticsService::class)->statistics();

    expect($statistics['commentCount'])->toBe(2)
        ->and($statistics['coverRatingCount'])->toBe(3)
        ->and($statistics['bookOfferCount'])->toBe(2)
        ->and($statistics['bookRequestCount'])->toBe(1)
        ->and($statistics['threeDModelCount'])->toBe(2)
        ->and($statistics['rpgCharacterCount'])->toBe(4)
        ->and($statistics['regionalStammtischCount'])->toBe(count(config('regionalstammtische.stammtische')));
});

test('home and club show the same twelve current figures including zeroes', function (): void {
    $response = $this->withoutVite()->get('/');
    $response->assertOk();

    $crawler = new Crawler($response->getContent());
    $tiles = $crawler->filter('[data-testid="home-stats"] [role="group"]');

    expect($tiles)->toHaveSameSize(config('content.home.stats'));

    $titles = $tiles->each(fn (Crawler $tile): string => trim($tile->filter('h3')->text()));

    expect($titles)->toBe([
        'Aktive Mitglieder',
        'Rezensionen',
        'Kommentare',
        'Cover-Bewertungen',
        'Bundesländer mit Mitgliedern',
        'Mitglieder in der Schweiz',
        'Regelmäßige Regionalstammtische',
        'Organisierte überregionale Fantreffen',
        'Romanangebote in der Romantauschbörse',
        'Tauschgesuche in der Romantauschbörse',
        '3D-Modelle',
        'Rollenspiel-Charaktere',
    ]);

    $club = $this->get(route('verein'))->assertOk()
        ->assertSeeText('Lucy Guth und Michael Edelbrock');
    $clubStats = (new Crawler($club->getContent()))->filter('[data-testid="home-stats"]');
    expect($clubStats->text())->toBe($crawler->filter('[data-testid="home-stats"]')->text());
    $response->assertSeeTextInOrder(['Die Fans hinter den Romanen', 'Unser Verein in Zahlen'])
        ->assertSeeText('5 organisierte überregionale Fantreffen')
        ->assertSeeText('3 regelmäßige Regionalstammtische');
});
