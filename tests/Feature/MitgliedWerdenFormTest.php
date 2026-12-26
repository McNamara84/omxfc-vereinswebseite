<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\MitgliedWerdenForm;
use App\Mail\MitgliedAntragEingereicht;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use RuntimeException;
use Symfony\Component\DomCrawler\Crawler;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

test('form renders on page', function (): void {
    $response = $this->get('/mitglied-werden');
    $response->assertOk();
    $response->assertSeeLivewire(MitgliedWerdenForm::class);
    $form = (new Crawler($response->getContent()))->filter('form[data-testid="mitglied-werden-form"]');
    expect($form->filter('a[href$="#mitgliedsantrag"]')->attr('href'))->toBe(route('datenschutz').'#mitgliedsantrag');
});

function membershipApplicationData(): array
{
    return [
        'vorname' => 'Max',
        'nachname' => 'Mustermann',
        'strasse' => 'Teststraße',
        'hausnummer' => '42',
        'plz' => '12345',
        'stadt' => 'Berlin',
        'land' => 'Deutschland',
        'mail' => 'antrag@example.com',
        'passwort' => 'geheim123',
        'passwort_confirmation' => 'geheim123',
        'mitgliedsbeitrag' => 24,
        'satzung_check' => true,
    ];
}

test('only final submission creates an applicant and queues one confirmation', function (): void {
    Mail::fake();
    $form = Livewire::test(MitgliedWerdenForm::class)
        ->set(membershipApplicationData())
        ->call('review')
        ->assertSet('reviewing', true)
        ->assertSet('passwort', '')
        ->assertSet('passwort_confirmation', '')
        ->assertSee(route('datenschutz').'#mitgliedsantrag')
        ->assertDontSee('geheim123')
        ->assertSee('Max Mustermann');

    $this->assertDatabaseMissing('users', ['email' => 'antrag@example.com']);
    Mail::assertNothingQueued();

    $form->call('submit')->assertRedirect(route('mitglied.werden.erfolgreich'));
    $user = User::where('email', 'antrag@example.com')->sole();
    $team = Team::membersTeam();
    expect($user->current_team_id)->toEqual($team->id)
        ->and($user->vorname)->toBe('Max')
        ->and($user->nachname)->toBe('Mustermann')
        ->and((int) $user->mitgliedsbeitrag)->toBe(24)
        ->and(Hash::check('geheim123', $user->password))->toBeTrue()
        ->and($team->users()->where('user_id', $user->id)->wherePivot('role', Role::Anwaerter->value)->exists())->toBeTrue();

    Mail::assertQueued(MitgliedAntragEingereicht::class, fn ($mail) => $mail->hasTo($user->email));
    Mail::assertQueuedCount(1);
});

test('direct submission without review cannot create an account', function (): void {
    Mail::fake();
    Livewire::test(MitgliedWerdenForm::class)
        ->set(membershipApplicationData())
        ->call('submit')
        ->assertHasErrors(['submit']);
    $this->assertDatabaseMissing('users', ['email' => 'antrag@example.com']);
    Mail::assertNothingQueued();
});

test('corrections keep contact details and require a new review', function (): void {
    Mail::fake();
    Livewire::test(MitgliedWerdenForm::class)
        ->set(membershipApplicationData())
        ->call('review')
        ->call('edit')
        ->assertSet('reviewing', false)
        ->assertSet('mail', 'antrag@example.com')
        ->assertSet('passwort', '')
        ->set('stadt', 'Köln')
        ->call('review')
        ->assertOnlyHasErrors(['passwort']);
    Mail::assertNothingQueued();
});

test('changing the annual fee during review invalidates the reviewed application', function (): void {
    Mail::fake();
    Livewire::test(MitgliedWerdenForm::class)
        ->set(membershipApplicationData())
        ->call('review')
        ->assertSet('reviewing', true)
        ->set('mitgliedsbeitrag', 36)
        ->assertSet('reviewing', false)
        ->assertSet('mitgliedsbeitrag', 36)
        ->call('submit')
        ->assertOnlyHasErrors(['submit']);

    $this->assertDatabaseMissing('users', ['email' => 'antrag@example.com']);
    Mail::assertNothingQueued();
});

test('submission reports a missing members team without creating an applicant', function (): void {
    Mail::fake();
    $form = Livewire::test(MitgliedWerdenForm::class)
        ->set(membershipApplicationData())
        ->call('review')
        ->assertSet('reviewing', true);

    Team::membersTeam()?->delete();
    Exceptions::fake();
    $form->call('submit')
        ->assertSee('Bei der Anmeldung ist ein Fehler aufgetreten.')
        ->assertOnlyHasErrors(['submit']);

    Exceptions::assertReported(RuntimeException::class);
    $this->assertDatabaseMissing('users', ['email' => 'antrag@example.com']);
    Mail::assertNothingQueued();
});

test('review cannot be submitted after its session expires', function (): void {
    Mail::fake();
    $form = Livewire::test(MitgliedWerdenForm::class)
        ->set(membershipApplicationData())
        ->call('review')
        ->assertSet('reviewing', true);

    session()->forget('mitgliedsantrag');

    $form->call('submit')->assertSet('reviewing', false)->assertHasErrors(['submit']);
    $this->assertDatabaseMissing('users', ['email' => 'antrag@example.com']);
    Mail::assertNothingQueued();
});

test('email is checked again after review and can be corrected', function (): void {
    Mail::fake();
    $form = Livewire::test(MitgliedWerdenForm::class)->set(membershipApplicationData())->call('review');
    User::factory()->create(['email' => 'antrag@example.com']);
    $form->call('submit')->assertOnlyHasErrors(['mail'])->assertSet('reviewing', false);
    Mail::assertNothingQueued();
});

test('review rejects invalid input', function (string $field, mixed $value, string $error): void {
    Livewire::test(MitgliedWerdenForm::class)
        ->set(array_replace(membershipApplicationData(), [$field => $value]))
        ->call('review')
        ->assertOnlyHasErrors([$error])
        ->assertSet('reviewing', false);
})->with([
    'consent' => ['satzung_check', false, 'satzung_check'],
    'password confirmation' => ['passwort_confirmation', 'falsch456', 'passwort'],
    'below minimum' => ['mitgliedsbeitrag', 11, 'mitgliedsbeitrag'],
    'above maximum' => ['mitgliedsbeitrag', 121, 'mitgliedsbeitrag'],
]);

test('email must be unique', function (): void {
    User::factory()->create(['email' => 'antrag@example.com']);
    Livewire::test(MitgliedWerdenForm::class)->set(membershipApplicationData())->call('review')->assertHasErrors(['mail']);
});

test('realtime validation on blur', function (): void {
    Livewire::test(MitgliedWerdenForm::class)->set('mail', 'keine-email')->assertHasErrors(['mail']);
});

test('required fields validated', function (): void {
    Livewire::test(MitgliedWerdenForm::class)->set('satzung_check', true)->call('review')
        ->assertOnlyHasErrors(['vorname', 'nachname', 'strasse', 'hausnummer', 'plz', 'stadt', 'land', 'mail', 'passwort']);
});
