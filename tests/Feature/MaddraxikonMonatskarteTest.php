<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\BaxxPurchaseStatus;
use App\Enums\Role;
use App\Livewire\BelohnungenIndex;
use App\Models\BaxxPurchase;
use App\Models\MaddraxikonAccessGrant;
use App\Models\MaddraxikonAccountLink;
use App\Models\Reward;
use App\Models\RewardPurchase;
use App\Models\Team;
use App\Models\User;
use App\Services\Maddraxikon\MaddraxikonAccess;
use App\Services\RewardService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

function purchaseError(User $user, Reward $reward): ?string
{
    try {
        app(RewardService::class)->purchaseReward($user, $reward, $reward->cost_baxx);
    } catch (ValidationException $exception) {
        return collect($exception->errors())->flatten()->first();
    }

    return null;
}

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2027-01-10 12:00:00'));
    Queue::fake();
    config(['maddraxikon.features.access_enabled' => true]);
    $this->card = Reward::query()->where('slug', MaddraxikonAccess::REWARD_SLUG)->sole();
    $this->card->update(['is_active' => true]);
    $this->user = $this->actingMemberWithPoints(25);
    $this->account = MaddraxikonAccountLink::factory()->for($this->user)->create();
    $this->rewards = app(RewardService::class);
});

test('a card costs ten baxx and can be extended, but not by a double click', function (): void {
    expect(purchaseError($this->user, $this->card))->toBeNull()
        ->and($this->rewards->getAvailableBaxx($this->user))->toBe(15);

    $this->travel(59)->seconds();
    expect(purchaseError($this->user, $this->card))->toBe('Du hast gerade eben eine Monatskarte gekauft.')
        ->and($this->rewards->getAvailableBaxx($this->user))->toBe(15);

    $this->travel(61)->seconds();
    expect(purchaseError($this->user, $this->card))->toBeNull()
        ->and($this->rewards->getAvailableBaxx($this->user))->toBe(5)
        ->and(app(MaddraxikonAccess::class)->paidUntil($this->user)?->format('Y-m-d H:i'))->toBe('2027-03-10 12:00');

    $this->travel(2)->minutes();
    expect(purchaseError($this->user, $this->card))->toContain('Du benötigst 10 Baxx');
});

test('a refunded card can be bought again right away', function (): void {
    $purchase = $this->rewards->purchaseReward($this->user, $this->card);
    $this->rewards->refundPurchase($purchase, $this->createUserWithRole(Role::Admin));

    expect(purchaseError($this->user, $this->card))->toBeNull();
});

test('baxx bought with money are accepted', function (): void {
    $user = $this->createUserWithRole(Role::Mitglied);
    MaddraxikonAccountLink::factory()->for($user)->create();
    BaxxPurchase::factory()->create(['user_id' => $user->id, 'baxx' => 10, 'status' => BaxxPurchaseStatus::Confirmed]);

    expect(purchaseError($user, $this->card))->toBeNull()
        ->and($this->rewards->getAvailableBaxx($user))->toBe(0);
});

test('other rewards are still bought only once', function (): void {
    $reward = Reward::factory()->create(['cost_baxx' => 1]);
    $this->rewards->purchaseReward($this->user, $reward);
    $this->travel(1)->hours();

    expect(purchaseError($this->user, $reward))->toBe('Du hast diese Belohnung bereits freigeschaltet.');
});

test('the card needs a linked account', function (): void {
    $this->account->delete();

    expect(purchaseError($this->user, $this->card))->toBe('Verknüpfe zuerst dein Maddraxikon-Konto in deinem Profil.')
        ->and(RewardPurchase::query()->count())->toBe(0);

    Livewire::test(BelohnungenIndex::class)
        ->assertSee('Konto verknüpfen')
        ->assertSeeHtml(route('profile.show').'#maddraxikon-account')
        ->assertDontSeeHtml("reviewPurchase({$this->card->id},");
});

test('people with free access do not pay', function (string $kind, string $label): void {
    if ($kind === 'honorary') {
        Team::membersTeam()->users()->updateExistingPivot($this->user->id, ['role' => Role::Ehrenmitglied->value]);
    } elseif ($kind === 'team') {
        $team = Team::factory()->create(['personal_team' => false]);
        $team->users()->attach($this->user, ['role' => Role::Mitglied->value]);
        config(['bildersuche.ag_team_id' => $team->id]);
    } else {
        MaddraxikonAccessGrant::query()->create([
            'wiki_key' => $this->account->wiki_key, 'wiki_user_id' => $this->account->wiki_user_id,
            'wiki_username' => $this->account->wiki_username, 'group' => MaddraxikonAccessGrant::GROUP_AUTHOR,
            'synced_until' => now()->addDays(20),
        ]);
    }
    $user = User::query()->findOrFail($this->user->id);

    expect(purchaseError($user, $this->card))->toBe('Du hast bereits freien Zugang.');
    Livewire::actingAs($user)->test(BelohnungenIndex::class)
        ->assertSee($label)
        ->assertDontSeeHtml("reviewPurchase({$this->card->id},");
})->with([
    ['honorary', 'Als Ehrenmitglied'],
    ['team', 'Über deine AG'],
    ['author', 'Freier Zugang als aktiver Autor'],
]);

test('former authors pay again', function (): void {
    MaddraxikonAccessGrant::query()->create([
        'wiki_key' => $this->account->wiki_key, 'wiki_user_id' => $this->account->wiki_user_id,
        'wiki_username' => $this->account->wiki_username, 'group' => MaddraxikonAccessGrant::GROUP_AUTHOR,
        'synced_until' => now()->subMinute(),
    ]);

    expect(purchaseError($this->user, $this->card))->toBeNull();
});

test('applicants cannot buy a card', function (): void {
    $applicant = $this->createUserWithRole(Role::Anwaerter);
    MaddraxikonAccountLink::factory()->for($applicant)->create();

    expect(purchaseError($applicant, $this->card))->toBe('Diese Belohnung ist derzeit nicht verfügbar.');
});

test('the page shows the end date, the extension and the offer again after expiry', function (): void {
    Livewire::test(BelohnungenIndex::class)
        ->assertSee('Maddraxikon-Monatskarte')
        ->assertDontSee('Um einen Monat verlängern')
        ->call('reviewPurchase', $this->card->id, 10)
        ->assertSee('Dein Zugang und sein Enddatum werden an das Maddraxikon übertragen.')
        ->call('purchase', $this->card->id, 10)
        ->assertSee('Dein Zugang gilt bis 10.02.2027.')
        ->assertSee('höchstens fünf Minuten')
        ->assertSee('Gültig bis 10.02.2027')
        ->assertSee('Um einen Monat verlängern');

    $this->travel(2)->minutes();
    Livewire::test(BelohnungenIndex::class, ['filter' => 'freigeschaltet'])->assertSee('Gültig bis 10.02.2027');
    Livewire::test(BelohnungenIndex::class)
        ->call('reviewPurchase', $this->card->id, 10)
        ->assertSee('Verlängert deinen Zugang bis 10.03.2027.')
        ->call('purchase', $this->card->id, 10)
        ->assertSee('Dein Zugang gilt bis 10.03.2027.');

    $this->travelTo(CarbonImmutable::parse('2027-03-11 12:00:00'));
    Livewire::test(BelohnungenIndex::class)
        ->assertSee('Maddraxikon-Monatskarte')
        ->assertDontSee('Gültig bis')
        ->assertDontSee('Um einen Monat verlängern');
});

test('a running card is shown even without enough baxx for an extension', function (): void {
    $this->rewards->purchaseReward($this->user, $this->card);
    $this->travel(2)->minutes();
    $this->rewards->purchaseReward($this->user, $this->card);

    Livewire::test(BelohnungenIndex::class)
        ->assertSee('Gültig bis 10.03.2027')
        ->assertSee('5 Baxx fehlen')
        ->assertDontSee('Um einen Monat verlängern');
});

test('the offer is hidden and refused while the feature is off', function (): void {
    config(['maddraxikon.features.access_enabled' => false]);

    Livewire::test(BelohnungenIndex::class)->assertDontSee('Maddraxikon-Monatskarte');
    expect(purchaseError($this->user, $this->card))->toBe('Diese Belohnung ist derzeit nicht verfügbar.');
});
