<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\KassenbuchIndex;
use App\Models\KassenbuchEditRequest;
use App\Models\KassenbuchEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

beforeEach(function (): void {
    $this->kassenwart = $this->actingKassenwart();
    // Kassenwart und Vereinskonto stehen damit in jeder Liste ganz hinten.
    User::query()->update(['bezahlt_bis' => '2040-01-01']);
    $this->staff = $this->kassenwart->currentTeam->activeUsers()->orderBy('users.id')->pluck('users.id')->all();
    expect($this->staff)->toHaveCount(2);
    $this->members = fn (int $count, array $attributes = []) => User::factory()->count($count)
        ->hasAttached($this->kassenwart->currentTeam, ['role' => Role::Mitglied->value])
        ->create(['current_team_id' => $this->kassenwart->current_team_id, 'bezahlt_bis' => '2030-01-01', ...$attributes]);
    $this->entries = fn (int $count, array $attributes = []) => KassenbuchEntry::factory()->count($count)
        ->create(['team_id' => $this->kassenwart->current_team_id, 'created_by' => $this->kassenwart->id, 'buchungsdatum' => '2026-05-01', ...$attributes]);
});

test('lists show 25 rows per page', function (): void {
    ($this->members)(28);
    ($this->entries)(30);
    $page = Livewire::test(KassenbuchIndex::class);
    expect($page->get('members'))->toHaveCount(25)->and($page->get('members')->total())->toBe(30)
        ->and($page->get('kassenbuchEntries'))->toHaveCount(25)->and($page->get('kassenbuchEntries')->total())->toBe(30);
    $first = $page->get('members')->pluck('id');

    $page->call('nextPage', 'mitglieder');
    expect($page->get('members'))->toHaveCount(5)
        ->and($page->get('members')->pluck('id')->intersect($first))->toBeEmpty()
        ->and($page->get('kassenbuchEntries'))->toHaveCount(25);

    $page->call('nextPage', 'buchungen');
    expect($page->get('kassenbuchEntries'))->toHaveCount(5)->and($page->get('members'))->toHaveCount(5);
});

test('page links are written in german', function (): void {
    ($this->entries)(30);
    $html = Livewire::test(KassenbuchIndex::class)->html();
    expect(Str::squish(strip_tags($html)))->toContain('Zeige 1 bis 25 von 30 Ergebnissen')
        ->and($html)->toContain('aria-label="Gehe zu Seite 2"')->toContain('aria-label="Weiter »"');
});

test('overdue members come first', function (): void {
    $later = ($this->members)(26);
    [$oldest] = ($this->members)(1, ['bezahlt_bis' => '2020-01-01']);
    [$missing] = ($this->members)(1, ['bezahlt_bis' => null]);
    $page = Livewire::test(KassenbuchIndex::class);
    $ids = $page->get('members')->pluck('id')->concat($page->call('nextPage', 'mitglieder')->get('members')->pluck('id'));
    expect($ids->all())->toBe([$missing->id, $oldest->id, ...$later->pluck('id'), ...$this->staff]);
});

test('newest entries come first', function (): void {
    [$old] = ($this->entries)(1, ['buchungsdatum' => '2026-01-01']);
    $sameDay = ($this->entries)(26);
    $page = Livewire::test(KassenbuchIndex::class);
    $ids = $page->get('kassenbuchEntries')->pluck('id')->concat($page->call('nextPage', 'buchungen')->get('kassenbuchEntries')->pluck('id'));
    expect($ids->all())->toBe([...$sameDay->pluck('id')->reverse(), $old->id]);
});

test('member search covers name, first name, last name and email', function (string $term): void {
    ($this->members)(30);
    [$wanted] = ($this->members)(1, ['name' => 'Commander Drax', 'vorname' => 'Matthew', 'nachname' => 'Lunau', 'email' => 'mx@example.test']);
    ($this->entries)(30);
    $page = Livewire::test(KassenbuchIndex::class)->call('nextPage', 'mitglieder')->call('nextPage', 'buchungen')->set('memberSearch', $term);
    expect($page->get('members')->pluck('id')->all())->toBe([$wanted->id])
        ->and($page->get('kassenbuchEntries')->currentPage())->toBe(2);
})->with(['commander', 'matthew', 'Lunau', 'mx@example', ' matthew  lunau ']);

test('entry search covers the description', function (): void {
    ($this->members)(30);
    ($this->entries)(30, ['beschreibung' => 'Beitrag']);
    [$wanted] = ($this->entries)(1, ['beschreibung' => 'Miete für 100% Saal_A', 'buchungsdatum' => '2020-01-01']);
    $page = Livewire::test(KassenbuchIndex::class)->call('nextPage', 'mitglieder')->call('nextPage', 'buchungen')->set('entrySearch', 'saal miete');
    expect($page->get('kassenbuchEntries')->pluck('id')->all())->toBe([$wanted->id])
        ->and($page->get('members')->currentPage())->toBe(2);
    // Platzhalter der Datenbank sind gewöhnliche Zeichen.
    foreach (['100%' => 1, 'saal_a' => 1, '%' => 1, 'b_itrag' => 0] as $term => $hits) {
        expect($page->set('entrySearch', (string) $term)->get('kassenbuchEntries')->total())->toBe($hits);
    }
});

test('an empty search result says so', function (): void {
    ($this->entries)(1);
    Livewire::test(KassenbuchIndex::class)
        ->assertDontSee('Kein Mitglied gefunden.')->assertDontSee('Keine Buchung gefunden.')
        ->set('memberSearch', 'gibt es nicht')->assertSee('Kein Mitglied gefunden.')
        ->set('entrySearch', 'gibt es nicht')->assertSee('Keine Buchung gefunden.');
});

test('search terms never reach the url', function (): void {
    ($this->members)(1, ['name' => 'Aruula']);
    Livewire::withQueryParams(['memberSearch' => 'Aruula', 'entrySearch' => 'Miete', 'onlyRequests' => '1'])->test(KassenbuchIndex::class)
        ->assertSet('memberSearch', '')->assertSet('entrySearch', '')->assertSet('onlyRequests', false);
    $page = Livewire::test(KassenbuchIndex::class)->set('memberSearch', 'Aruula')->set('entrySearch', 'Miete');
    expect(array_keys($page->effects['url'] ?? []))->each->toStartWith('paginators.');
});

test('approved corrections are reachable from any page', function (): void {
    $entries = ($this->entries)(30);
    foreach ([[0, 'approved', 'edit'], [1, 'pending', 'edit'], [2, 'pending', 'delete'], [3, 'rejected', 'edit']] as [$index, $status, $type]) {
        KassenbuchEditRequest::factory()->create(['kassenbuch_entry_id' => $entries[$index]->id, 'requested_by' => $this->kassenwart->id, 'status' => $status, 'request_type' => $type]);
    }
    $page = Livewire::test(KassenbuchIndex::class)->assertSee('Nur laufende Anfragen (3)')->call('nextPage', 'buchungen')->set('onlyRequests', true);
    expect($page->get('kassenbuchEntries')->pluck('id')->all())->toBe([$entries[2]->id, $entries[1]->id, $entries[0]->id])
        ->and($page->html())->toContain("\$dispatch('edit-entry-modal', {\n                                                        id: {$entries[0]->id},");
});

test('the summary always shows the latest three entries', function (): void {
    ($this->entries)(30, ['beschreibung' => 'Alt', 'buchungsdatum' => '2026-01-01']);
    $latest = ($this->entries)(3, ['beschreibung' => 'Neu', 'buchungsdatum' => '2026-06-01'])->pluck('id')->reverse()->values()->all();
    $page = Livewire::test(KassenbuchIndex::class);
    expect($page->get('latestEntries')->pluck('id')->all())->toBe($latest)
        ->and($page->call('nextPage', 'buchungen')->get('latestEntries')->pluck('id')->all())->toBe($latest)
        ->and($page->set('entrySearch', 'Alt')->get('latestEntries')->pluck('id')->all())->toBe($latest);
});

test('a page beyond the end shows the last page', function (): void {
    $members = ($this->members)(24);
    $page = Livewire::test(KassenbuchIndex::class)->call('nextPage', 'mitglieder');
    expect($page->get('members'))->toHaveCount(1);
    $this->kassenwart->currentTeam->users()->detach($members[0]);
    $page->call('$refresh');
    expect($page->get('members'))->toHaveCount(25)->and($page->get('members')->currentPage())->toBe(1)
        ->and(Livewire::withQueryParams(['mitglieder' => 99])->test(KassenbuchIndex::class)->get('members'))->toHaveCount(25);
});

test('saving a payment returns to the same page', function (): void {
    $members = ($this->members)(30);
    $this->from('/kassenbuch?mitglieder=2')->put("/kassenbuch/zahlung-aktualisieren/{$members[29]->id}", ['mitgliedsbeitrag' => 42, 'bezahlt_bis' => '2030-01-01'])
        ->assertRedirect('/kassenbuch?mitglieder=2');
    $this->get('/kassenbuch?mitglieder=2')->assertOk()->assertSee($members[29]->email)->assertDontSee($members[0]->email);
});

test('members without access get no lists', function (): void {
    ($this->entries)(1, ['beschreibung' => 'Geheime Buchung']);
    $this->actingMember();
    $page = Livewire::test(KassenbuchIndex::class)->assertDontSee('Geheime Buchung');
    expect($page->get('members'))->toBeNull()->and($page->get('kassenbuchEntries'))->toBeNull()->and($page->get('latestEntries'))->toBeNull();
});
