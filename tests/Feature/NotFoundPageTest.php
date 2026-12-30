<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(CreatesUserWithRole::class, RefreshDatabase::class);

test('an unknown address shows members their own navigation without counting as a visit', function (): void {
    // actingAs() would also apply without a session, so sign in like a browser does.
    $user = $this->createUserWithRole(Role::Mitglied);
    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasNoErrors();
    $sessionId = session()->getId();
    // Only the stored session may remain, not the state kept in this test process.
    session()->flush();
    Auth::forgetGuards();

    $this->withCookie(config('session.cookie'), $sessionId)->get('/gibt-es-nicht/unterseite')->assertNotFound()
        ->assertSeeText('404 · Seite verschollen')
        ->assertSeeText('Zur Kommandozentrale')
        ->assertSee('href="'.route('profile.show').'"', false)
        ->assertDontSeeText('Zum Login');
    $this->assertDatabaseCount('visit_counters', 0);
});

test('an unknown address offers guests the login', function (): void {
    $this->get('/gibt-es-nicht/unterseite')->assertNotFound()
        ->assertSeeText('Zum Login')->assertDontSeeText('Zur Kommandozentrale');
    $this->getJson('/gibt-es-nicht/unterseite')->assertNotFound()->assertJsonStructure(['message']);
});

test('unknown addresses answer every request method as not found', function (): void {
    foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
        $this->call($method, '/gibt-es-nicht/unterseite')->assertNotFound();
    }
});

test('an unknown address does not bypass the required two factor setup', function (): void {
    $this->actingAdmin()->forceFill(['two_factor_confirmed_at' => null])->save();
    $this->get('/gibt-es-nicht/unterseite')->assertRedirect(route('admin.two-factor.setup'));
});
