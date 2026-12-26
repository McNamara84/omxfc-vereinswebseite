<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use PragmaRX\Google2FA\Google2FA;
use Tests\Concerns\CreatesUserWithRole;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class, CreatesUserWithRole::class);

test('admins must finish enrollment even when another team is active', function (): void {
    $members = Team::membersTeam();
    $team = Team::factory()->create();
    $admin = User::factory()->create(['current_team_id' => $team->id]);
    $members->users()->attach($admin, ['role' => Role::Admin->value]);
    $team->users()->attach($admin, ['role' => Role::Mitglied->value]);

    $setup = route('admin.two-factor.setup');
    $this->actingAs($admin)->get(route('dashboard'))->assertRedirect($setup);
    $this->get($setup)->assertRedirect(route('password.confirm'));
    $this->post(route('password.confirm.store'), ['password' => 'password'])->assertRedirect($setup);
    $this->get($setup)->assertOk()->assertSeeText('Authenticator-App einrichten');
    $this->from($setup)->post(route('two-factor.enable'))->assertRedirect($setup);
    $this->get($setup)->assertOk()->assertSeeText('Code bestätigen');
    $this->get(route('dashboard'))->assertRedirect($setup);

    $otp = app(Google2FA::class)->getCurrentOtp(decrypt($admin->refresh()->two_factor_secret));
    $this->from($setup)->post(route('two-factor.confirm'), ['code' => $otp])->assertSessionHasNoErrors();
    $this->get($setup)->assertOk()->assertSeeText('Wiederherstellungscodes sichern');
    $this->delete(route('two-factor.disable'))->assertForbidden();
    $this->post(route('two-factor.enable'), ['force' => true])->assertForbidden();
    expect($admin->refresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
    $this->get(route('dashboard'))->assertOk();
    $this->post(route('logout'));
    $this->post(route('login'), ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
});

test('both bulk exports reject links, missing two factor and stale credentials', function (string $route): void {
    Log::spy();
    $url = route($route);
    $admin = $this->actingAdmin();
    $this->get($url)->assertStatus(405);
    $this->withSession(['auth.password_confirmed_at' => time()])->post($url)->assertSessionHasErrors('password');
    $failure = $this->post($url, ['password' => 'not-the-password'])->assertSessionHasErrors('password');
    if ($route === 'kompendium.admin.romane.download-all') {
        $failure->assertRedirect(route('kompendium.admin', ['export' => 'passwort']));
    }
    Log::shouldHaveReceived('warning')->twice()->withArgs(fn ($message, $context) => $message === 'Admin-Export abgelehnt oder fehlgeschlagen.' && $context['user_id'] === $admin->id
        && $context['route'] === $route && ! array_key_exists('password', $context));

    $admin->forceFill(['two_factor_confirmed_at' => null])->save();
    $this->post($url, ['password' => 'password'])->assertRedirect(route('admin.two-factor.setup'));
    $this->postJson($url, ['password' => 'password'])->assertForbidden();
})->with(['admin.datenbank.dump', 'kompendium.admin.romane.download-all']);

test('exports reject cross-site posts without a CSRF token', function (string $route): void {
    $this->actingAdmin();
    // Laravel überspringt die CSRF-Prüfung bei Konsolenaufrufen im Testmodus.
    $this->app->instance('env', 'local');
    $this->withMiddleware(PreventRequestForgery::class);
    $this->withHeader('Sec-Fetch-Site', 'cross-site')->postJson(route($route))->assertStatus(419);
})->with(['admin.datenbank.dump', 'kompendium.admin.romane.download-all']);

test('both exports share the attempt limit', function (): void {
    $this->actingAdmin();
    for ($i = 0; $i < 3; $i++) {
        $this->post(route('admin.datenbank.dump'))->assertSessionHasErrors('password');
    }
    $this->post(route('kompendium.admin.romane.download-all'))->assertTooManyRequests();
});
