<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\TodoStatus;
use App\Models\Reward;
use App\Models\RewardPurchase;
use App\Models\Team;
use App\Models\Todo;
use App\Support\Navigation\NavigationBuilder;
use App\Support\Navigation\NavigationSearch;
use App\Support\Navigation\PageNavigation;
use Database\Seeders\UxPreviewSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Livewire\Component;
use Symfony\Component\DomCrawler\Crawler;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

test('public single destinations are direct and searchable', function (): void {
    $navigation = app(NavigationBuilder::class)->build(null, [], 'public');
    expect(array_column($navigation['direct'], 'title'))->toBe(['Termine', 'Spenden'])
        ->and(array_column($navigation['sections'], 'title'))->toBe(['Verein']);
    foreach (['Termine', 'Spenden'] as $query) {
        expect(array_column(app(NavigationSearch::class)->search(null, $query), 'name'))->toContain($query);
    }
});

test('members can find all areas and the former menu names', function (Role $role): void {
    $member = $this->createUserWithRole($role);
    $this->actingAs($member)->get(route('bereiche'))->assertOk()
        ->assertSeeText('Kommandozentrale')->assertSeeText('MAPDRAX')
        ->assertSee(route('mitglieder.index'), false);
    $search = app(NavigationSearch::class);
    expect($search->search($member, 'Dashboard', 'member')[0]['name'])->toBe('Kommandozentrale')
        ->and($search->search($member, 'Maddraxiversum', 'member')[0]['name'])->toBe('MAPDRAX')
        ->and($search->search($member, 'Alle Bereiche', 'member')[0]['link'])->toBe(route('bereiche'));
})->with([[Role::Mitglied], [Role::Ehrenmitglied], [Role::Admin], [Role::Vorstand], [Role::Kassenwart]]);

test('unlocked navigation follows active purchases, honorary access and allowed sections', function (): void {
    $member = $this->createUserWithRole(Role::Mitglied);
    $builder = app(NavigationBuilder::class);
    $navigation = $builder->build($member);
    expect($builder->unlocked($member, $navigation))->toBe([]);
    $reward = Reward::where('slug', 'maddraxiversum')->first() ?? Reward::factory()->create(['slug' => 'maddraxiversum']);
    RewardPurchase::factory()->create(['user_id' => $member->id, 'reward_id' => $reward->id, 'wallet_team_id' => Team::membersTeam()->id]);
    $honorary = $this->createUserWithRole(Role::Ehrenmitglied);
    expect(array_column($builder->unlocked($member, $navigation), 'title'))->toBe(['MAPDRAX'])
        ->and($builder->unlocked($member, ['sections' => []]))->toBe([])
        ->and(array_column($builder->unlocked($honorary, $builder->build($honorary)), 'title'))->toContain('MAPDRAX');
    $this->actingAs($member)->get(route('bereiche'))->assertOk()->assertSeeText('Meine Zugänge');
});

test('member map and legacy compendium purchases provide separate shortcuts', function (): void {
    $member = $this->createUserWithRole(Role::Mitglied);
    $builder = app(NavigationBuilder::class);
    foreach (['kompendium-suche', 'mitgliederkarte'] as $slug) {
        $reward = Reward::where('slug', $slug)->first() ?? Reward::factory()->create(['slug' => $slug, 'category' => 'Community']);
        RewardPurchase::factory()->create(['user_id' => $member->id, 'reward_id' => $reward->id, 'wallet_team_id' => Team::membersTeam()->id]);
    }

    $unlocked = $builder->unlocked($member, $builder->build($member));
    expect(array_column($unlocked, 'href'))->toEqualCanonicalizing([route('mitglieder.karte'), route('kompendium.index')]);
});

test('after a team switch the directory and search follow the same permissions as the target routes', function (Role $clubRole, Role $groupRole, bool $canManageEvents, bool $canManagePolls): void {
    $member = $this->createUserWithRole($clubRole, withTwoFactor: $groupRole === Role::Admin);
    $group = Team::factory()->create(['name' => 'AG Maddraxikon', 'personal_team' => false]);
    $group->users()->attach($member, ['role' => $groupRole->value]);
    expect($member->switchTeam($group))->toBeTrue();
    $directory = $this->actingAs($member)->get(route('bereiche'))->assertOk()->assertSeeText('Meine Zugänge');
    $builder = app(NavigationBuilder::class);
    expect(array_column($builder->unlocked($member, $builder->build($member)), 'title'))->toContain('Kompendium');

    $search = app(NavigationSearch::class);
    // Die Veranstaltungsverwaltung nutzt die Vereinsrolle, die PollPolicy das aktive Team.
    foreach ([
        ['admin.veranstaltungen.index', 'Veranstaltungen verwalten', $canManageEvents],
        ['admin.umfragen.index', 'Umfragen verwalten', $canManagePolls],
    ] as [$route, $query, $allowed]) {
        $url = route($route);
        $results = array_column($search->search($member, $query, 'member'), 'link');
        expect(in_array($url, $results, true))->toBe($allowed)
            ->and(str_contains($directory->getContent(), 'href="'.$url.'"'))->toBe($allowed);
        $this->get($url)->assertStatus($allowed ? 200 : 403);
    }
})->with([[Role::Vorstand, Role::Mitglied, true, false], [Role::Mitglied, Role::Admin, false, true]]);

test('applicants and users with revoked dashboard access cannot reach the directory', function (): void {
    $builder = app(NavigationBuilder::class);
    $applicant = $this->createUserWithRole(Role::Anwaerter);
    $this->actingAs($applicant)->get(route('bereiche'))->assertRedirect();
    $member = $this->createUserWithRole(Role::Mitglied);
    $navigation = $builder->build($member);
    Gate::define('access-dashboard', fn () => false);
    expect($builder->unlocked($member, $navigation))->toBe([])
        ->and(app(NavigationSearch::class)->search($member, 'Alle Bereiche'))->toBe([]);
    $this->actingAs($member)->get(route('bereiche'))->assertForbidden();
});

test('public context has fixed return link only for eligible members', function (bool $verified): void {
    $this->get(route('satzung'))->assertOk()->assertDontSee('data-testid="public-context"', false);
    $this->actingMember(attributes: ['email_verified_at' => $verified ? now() : null]);
    $this->get(route('satzung').'?return=https://example.com')->assertOk()->assertSee('data-testid="public-context"', false)->assertSee('Zurück zum Mitgliederbereich');
    $this->actingAs($this->createUserWithRole(Role::Anwaerter))->get(route('satzung'))->assertOk()->assertDontSee('data-testid="public-context"', false);
})->with([[true], [false]]);

test('breadcrumbs use authorized parents and plain group labels', function (bool $verified): void {
    $member = $this->createUserWithRole(Role::Mitglied);
    $member->forceFill(['email_verified_at' => $verified ? now() : null])->save();
    request()->setRouteResolver(fn () => (new Route('GET', '/rezensionen/1/erstellen', fn () => null))->name('reviews.create'));
    $page = app(PageNavigation::class)->resolve($member, 'member');
    expect($page['title'])->toBe('Rezension schreiben')
        ->and(array_column($page['breadcrumbs'], 'label'))->toBe(['Kommandozentrale', 'Lesen & Entdecken', 'Rezensionen', 'Rezension schreiben'])
        ->and($page['breadcrumbs'][1])->not->toHaveKey('link')
        ->and($page['breadcrumbs'][2]['link'])->toBe(route('reviews.index'))
        ->and($page['breadcrumbs'][3])->not->toHaveKey('link');
})->with([[true], [false]]);

test('dashboard breadcrumb is empty and titles do not expose route code', function (): void {
    request()->setRouteResolver(fn () => (new Route('GET', '/dashboard', fn () => null))->name('dashboard'));
    expect(app(PageNavigation::class)->resolve(null, 'public')['breadcrumbs'])->toBe([]);
});

test('preview admin accounts cannot be seeded outside testing', function (): void {
    $this->app['env'] = 'production';
    expect(fn () => (new UxPreviewSeeder)->run())->toThrow(\LogicException::class);
});

test('disabled database maintenance is hidden from admin navigation and search', function (): void {
    $admin = $this->actingMember(Role::Admin);
    config(['database-maintenance.enabled' => false]);
    $this->get(route('dashboard'))->assertOk()->assertDontSee(route('admin.datenbank.index'), false);
    $this->getJson(route('mary.spotlight', ['search' => 'Datenbank']))->assertExactJson([]);
    config(['database-maintenance.enabled' => true]);
    $this->get(route('dashboard'))->assertOk()->assertSee(route('admin.datenbank.index'), false);
    expect(app(NavigationSearch::class)->search($admin, 'Datenbank', 'member'))->not->toBeEmpty();
});

test('pending challenge with missing completion date remains reviewable', function (): void {
    $admin = $this->actingMember(Role::Admin);
    $assignee = $this->createUserWithRole(Role::Mitglied);
    Todo::create(['team_id' => $admin->current_team_id, 'created_by' => $admin->id, 'assigned_to' => $assignee->id, 'title' => 'Challenge ohne Abschlussdatum', 'points' => 5, 'status' => TodoStatus::Completed, 'completed_at' => null]);
    $this->get(route('todos.index', ['filter' => 'pending']))->assertOk()->assertSeeText('Nicht hinterlegt')->assertSeeText('Abschluss bestätigen und Baxx vergeben');
});

test('real mary fields keep explicit ids and announce errors', function (string $component): void {
    $errors = (new ViewErrorBag)->put('default', new MessageBag(['title' => ['Bitte Titel angeben.']]));
    View::share('errors', $errors);
    if ($component === 'file') {
        $livewire = new class extends Component {};
        $livewire->setId('ux-file-field');
        View::share('__livewire', $livewire);
        View::share('_instance', $livewire);
    }
    $html = Blade::render('<x-mary-'.$component.' id="field-title" label="Titel" wire:model="title" />', ['errors' => $errors]);
    $crawler = new Crawler($html);
    $field = $crawler->filter('#field-title');
    expect($field)->toHaveCount(1)
        ->and($field->attr('aria-invalid'))->toBe('true');
    foreach (explode(' ', trim($field->attr('aria-describedby'))) as $id) {
        expect($crawler->filter('#'.$id))->toHaveCount(1);
    }
    expect($crawler->filter('#field-title-error')->text())->toContain('Bitte Titel angeben.');
})->with([['input'], ['password'], ['textarea'], ['select'], ['file']]);
