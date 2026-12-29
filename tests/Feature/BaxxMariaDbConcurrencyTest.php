<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BaxxPurchaseStatus;
use App\Enums\FanfictionStatus;
use App\Enums\Role;
use App\Enums\TodoStatus;
use App\Models\Activity;
use App\Models\BaxxPackage;
use App\Models\BaxxPurchase;
use App\Models\Book;
use App\Models\Fanfiction;
use App\Models\KassenbuchEntry;
use App\Models\Kassenstand;
use App\Models\Mission;
use App\Models\Review;
use App\Models\ReviewBaxxSpecialOffer;
use App\Models\Reward;
use App\Models\RewardPurchase;
use App\Models\Todo;
use App\Models\UserPoint;
use App\Services\RewardService;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(BaxxMariaDbConcurrencyTestFixtures::class);

beforeEach(function (): void {
    if (DB::connection()->getDriverName() !== 'mysql') {
        $this->markTestSkipped('Benötigt echte MariaDB-Verbindungen.');
    }
    if (DB::connection()->getDatabaseName() !== 'omxfc_maddraxikon_test') {
        throw new RuntimeException('Unsichere Testdatenbank verweigert.');
    }
});

afterEach(function (): void {
    try {
        if ($this->committed) {
            $this->artisan('migrate:fresh')->assertExitCode(0);
        }
    } finally {
    }
});

test('parallel acceptance has one owner and one activity', function (): void {
    $first = $this->createUserWithRole(Role::Mitglied);
    $second = $this->createUserWithRole(Role::Mitglied);
    $todo = $this->todo($first->id, TodoStatus::Open);
    $result = $this->race([['assign', $first->id, $todo->id], ['assign', $second->id, $todo->id]]);
    sort($result);
    expect($result)->toBe(['ok', 'rejected'])
        ->and([$first->id, $second->id])->toContain($todo->fresh()->assigned_to)
        ->and(Activity::where('subject_type', Todo::class)->where('action', 'accepted')->count())->toBe(1);
});

test('parallel verification books once', function (): void {
    $admin = $this->createUserWithRole(Role::Admin);
    $todo = $this->todo($admin->id, TodoStatus::Completed);
    $this->race([['verify', $admin->id, $todo->id], ['verify', $admin->id, $todo->id]]);
    expect((int) UserPoint::sum('points'))->toBe(7)
        ->and(UserPoint::where('todo_id', $todo->id)->count())->toBe(1);
});

test('verification racing deletion leaves no orphan booking', function (): void {
    $admin = $this->createUserWithRole(Role::Admin);
    $todo = $this->todo($admin->id, TodoStatus::Completed);
    $this->race([['verify', $admin->id, $todo->id], ['delete', $admin->id, $todo->id]]);
    $this->assertDatabaseCount('user_points', 0);
    $this->assertModelMissing($todo);
});

test('parallel reviews cross the tenth review only once', function (): void {
    $member = $this->createUserWithRole(Role::Mitglied);
    $books = Book::factory()->count(11)->create();
    foreach ($books->take(9) as $book) {
        Review::create(['user_id' => $member->id, 'team_id' => $member->current_team_id, 'book_id' => $book->id, 'title' => 'Alt', 'content' => 'Inhalt']);
    }
    expect($this->race([['review', $member->id, $books[9]->id], ['review', $member->id, $books[10]->id]]))->toBe(['ok', 'ok']);
    $this->assertDatabaseCount('reviews', 11);
    expect((int) UserPoint::sum('points'))->toBe(1);
});

test('parallel map and table purchases cannot spend the same 20 Baxx twice', function (string $other): void {
    $member = $this->createUserWithRole(Role::Ehrenmitglied);
    $member->incrementTeamPoints(20);
    $suizza = Reward::where('slug', 'maddraxiversum-suizza')->sole();
    $second = Reward::where('slug', 'maddraxiversum-'.$other)->sole();
    // Beide Oberflächen rufen denselben transaktionalen Kaufdienst auf.
    $result = $this->race([
        ['purchase-country', $member->id, $suizza->id],
        ['purchase-country', $member->id, $second->id],
    ]);
    sort($result);
    expect($result)->toBe(['ok', 'rejected'])
        ->and(RewardPurchase::where('user_id', $member->id)->sole()->cost_baxx)->toBe(20)
        ->and(Activity::where('user_id', $member->id)->where('action', 'reward_unlocked')->count())->toBe(1)
        ->and(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
})->with(['suizza', 'fraace']);

test('parallel purchases leave one pending purchase', function (): void {
    $member = $this->createUserWithRole(Role::Mitglied);
    $package = BaxxPackage::where('baxx', 5)->sole();
    $result = $this->race([['baxx-start', $member->id, $package->id], ['baxx-start', $member->id, $package->id]]);
    sort($result);
    expect($result)->toBe(['ok', 'rejected'])
        ->and(BaxxPurchase::pending()->count())->toBe(1);
});

test('parallel confirmation credits and books once', function (): void {
    $member = $this->createUserWithRole(Role::Mitglied);
    $treasurer = $this->createUserWithRole(Role::Kassenwart);
    $purchase = BaxxPurchase::factory()->reported()->for($member)->create();
    $result = $this->race([['baxx-confirm', $treasurer->id, $purchase->id], ['baxx-confirm', $treasurer->id, $purchase->id]]);
    sort($result);
    expect($result)->toBe(['ok', 'rejected'])
        ->and(app(RewardService::class)->getAvailableBaxx($member))->toBe(5)
        ->and(KassenbuchEntry::orderBy('id')->pluck('betrag')->all())->toBe(['20.00', '-0.85'])
        ->and(Kassenstand::sole()->betrag)->toBe('19.15');
});

test('a refund racing a reward purchase never overdraws the wallet', function (): void {
    $member = $this->createUserWithRole(Role::Ehrenmitglied);
    $treasurer = $this->createUserWithRole(Role::Kassenwart);
    $purchase = BaxxPurchase::factory()->confirmed()->for($member)->create(['baxx' => 20]);
    $suizza = Reward::where('slug', 'maddraxiversum-suizza')->sole();
    $result = $this->race([['baxx-refund', $treasurer->id, $purchase->id], ['purchase-country', $member->id, $suizza->id]]);
    $refunded = $purchase->fresh()->status === BaxxPurchaseStatus::Refunded;
    sort($result);
    expect($result)->toBe(['ok', 'rejected'])
        ->and(RewardPurchase::where('user_id', $member->id)->count())->toBe($refunded ? 0 : 1)
        ->and(KassenbuchEntry::count())->toBe($refunded ? 1 : 0)
        ->and(app(RewardService::class)->getAvailableBaxx($member))->toBe(0);
});

test('parallel mission completion books once', function (): void {
    $member = $this->createUserWithRole(Role::Mitglied);
    Mission::create(['user_id' => $member->id, 'name' => 'Parallel', 'origin' => 'Waashton', 'destination' => 'Salem', 'travel_duration' => 1, 'mission_duration' => 1, 'started_at' => now()->subMinute(), 'arrival_at' => now()->subSeconds(59), 'mission_ends_at' => now()->subSeconds(58), 'completed' => false]);
    $this->race([['mission', $member->id, 0], ['mission', $member->id, 0]]);
    expect((int) UserPoint::sum('points'))->toBe(5)
        ->and(UserPoint::count())->toBe(1);
});

test('parallel publication and special offer activation are single use', function (): void {
    $admin = $this->createUserWithRole(Role::Admin);
    $story = Fanfiction::factory()->create(['user_id' => $admin->id, 'created_by' => $admin->id, 'team_id' => $admin->current_team_id, 'status' => FanfictionStatus::Draft, 'published_at' => null]);
    $this->race([['publish', $admin->id, $story->id], ['publish', $admin->id, $story->id], ['offer', $admin->id, 0], ['offer', $admin->id, 0]]);
    expect(UserPoint::count())->toBe(1)
        ->and(Activity::where('subject_type', Fanfiction::class)->where('action', 'published')->count())->toBe(1)
        ->and(ReviewBaxxSpecialOffer::currentlyActive()->count())->toBe(1);
});
