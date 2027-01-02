<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Exceptions\MaddraxikonApiException;
use App\Services\Maddraxikon\MaddraxikonAccessClient;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

pest()->extend(TestCase::class);

/** @param array<string, mixed> $override */
function fakeWiki(array $override = []): void
{
    $answers = [
        'login-token' => ['query' => ['tokens' => ['logintoken' => 'LOGIN-GEHEIM+\\']]],
        'clientlogin' => ['clientlogin' => ['status' => 'PASS', 'username' => 'Dienst']],
        'rights-token' => ['query' => ['tokens' => ['userrightstoken' => 'RECHTE-GEHEIM+\\']]],
        'userrights' => ['userrights' => ['user' => 'Aruula', 'userid' => 42, 'added' => ['monatskarte'], 'removed' => []]],
        'users' => ['query' => ['users' => [['userid' => 42, 'name' => 'Aruula', 'groupmemberships' => [
            ['group' => 'editor', 'expiry' => 'infinity'],
            ['group' => 'monatskarte', 'expiry' => '2027-02-10T11:00:00Z'],
        ]]]]],
        ...$override,
    ];

    Http::preventStrayRequests();
    Http::fake(function (Request $request) use ($answers) {
        $key = match (true) {
            ($request['type'] ?? null) === 'login' => 'login-token',
            ($request['type'] ?? null) === 'userrights' => 'rights-token',
            ($request['list'] ?? null) === 'users' => 'users',
            default => $request['action'],
        };
        $answer = $answers[$key] instanceof Closure ? $answers[$key]() : $answers[$key];

        return is_array($answer)
            ? Http::response($answer, 200, ['Set-Cookie' => 'wiki_session=COOKIE-GEHEIM; path=/; secure'])
            : $answer;
    });
}

beforeEach(function (): void {
    config([
        'services.maddraxikon.access_user' => 'Dienst',
        'services.maddraxikon.access_password' => 'PASSWORT-GEHEIM',
    ]);
    $this->client = app(MaddraxikonAccessClient::class);
    $this->until = CarbonImmutable::parse('2027-02-10 12:00:00', 'Europe/Berlin');
});

test('a group is set with its expiry date and checked afterwards', function (): void {
    fakeWiki();

    $this->client->setGroup(42, 'monatskarte', $this->until);

    $requests = Http::recorded()->map(fn (array $pair): Request => $pair[0])->values();
    expect($requests)->toHaveCount(5);
    [$loginToken, $login, $rightsToken, $rights, $check] = $requests->all();

    expect($loginToken->method())->toBe('GET')
        ->and($login->method())->toBe('POST')
        ->and($login->data())->toMatchArray(['action' => 'clientlogin', 'username' => 'Dienst', 'password' => 'PASSWORT-GEHEIM', 'logintoken' => 'LOGIN-GEHEIM+\\'])
        ->and($login->url())->not->toContain('GEHEIM')
        ->and($login->hasHeader('Cookie', 'wiki_session=COOKIE-GEHEIM'))->toBeTrue()
        ->and($rightsToken->hasHeader('Cookie', 'wiki_session=COOKIE-GEHEIM'))->toBeTrue()
        ->and($rights->method())->toBe('POST')
        ->and($rights->data())->toMatchArray([
            'action' => 'userrights', 'user' => '#42', 'add' => 'monatskarte',
            'expiry' => '2027-02-10T11:00:00Z', 'token' => 'RECHTE-GEHEIM+\\',
        ])
        ->and($rights->data())->not->toHaveKey('remove')
        ->and($rights['reason'])->not->toBeEmpty()
        ->and($check['ususerids'])->toBe('42');
});

test('several changes share one login', function (): void {
    fakeWiki();

    $this->client->setGroup(42, 'monatskarte', $this->until);
    $this->client->setGroup(42, 'monatskarte', $this->until);

    expect(Http::recorded(fn (Request $request): bool => ($request['action'] ?? null) === 'clientlogin'))->toHaveCount(1)
        ->and(Http::recorded(fn (Request $request): bool => ($request['action'] ?? null) === 'userrights'))->toHaveCount(2);
});

test('a group is removed and checked afterwards', function (): void {
    fakeWiki(['users' => ['query' => ['users' => [['userid' => 42, 'name' => 'Aruula', 'groupmemberships' => []]]]]]);

    $this->client->removeGroup(42, 'monatskarte');

    $rights = Http::recorded(fn (Request $request): bool => ($request['action'] ?? null) === 'userrights')->first()[0];
    expect($rights->data())->toMatchArray(['user' => '#42', 'remove' => 'monatskarte'])
        ->and($rights->data())->not->toHaveKey('add')
        ->and($rights->data())->not->toHaveKey('expiry');
});

test('a removal for a deleted wiki account counts as done', function (): void {
    fakeWiki([
        'userrights' => ['error' => ['code' => 'nosuchuser', 'info' => 'There is no user']],
        'users' => ['query' => ['users' => [['userid' => 42, 'missing' => true]]]],
    ]);

    $this->client->removeGroup(42, 'monatskarte');
})->throwsNoExceptions();

test('a reported success that did not change the wiki is an error', function (array $memberships): void {
    fakeWiki(['users' => ['query' => ['users' => [['userid' => 42, 'name' => 'Aruula', 'groupmemberships' => $memberships]]]]]);

    $this->client->setGroup(42, 'monatskarte', $this->until);
})->with([
    'group missing' => [[['group' => 'editor', 'expiry' => 'infinity']]],
    'other date' => [[['group' => 'monatskarte', 'expiry' => '2027-02-11T11:00:00Z']]],
    'unlimited' => [[['group' => 'monatskarte', 'expiry' => 'infinity']]],
])->throws(MaddraxikonApiException::class, 'nicht übernommen');

test('a group that is still there after the removal is an error', function (): void {
    fakeWiki();

    $this->client->removeGroup(42, 'monatskarte');
})->throws(MaddraxikonApiException::class, 'nicht übernommen');

test('other groups are refused before any request', function (): void {
    fakeWiki();

    expect(fn () => $this->client->setGroup(42, 'sysop', $this->until))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $this->client->removeGroup(42, 'sysop'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $this->client->setGroup(0, 'monatskarte', $this->until))->toThrow(InvalidArgumentException::class);
    Http::assertNothingSent();
});

test('missing credentials stop before any request', function (): void {
    fakeWiki();
    config(['services.maddraxikon.access_password' => null]);

    try {
        $this->client->setGroup(42, 'monatskarte', $this->until);
        $this->fail('Exception expected');
    } catch (MaddraxikonApiException $exception) {
        expect($exception->apiCode)->toBe(MaddraxikonAccessClient::LOGIN_FAILED);
    }
    Http::assertNothingSent();
});

test('errors never contain the password, tokens or cookies', function (array $override, ?string $code): void {
    fakeWiki($override);

    try {
        $this->client->setGroup(42, 'monatskarte', $this->until);
        $this->fail('Exception expected');
    } catch (MaddraxikonApiException $exception) {
        expect((string) $exception)->not->toContain('GEHEIM')
            ->and($exception->getPrevious())->toBeNull()
            ->and($exception->apiCode)->toBe($code);
    }
})->with([
    'login refused' => [['clientlogin' => ['clientlogin' => ['status' => 'FAIL', 'message' => 'Falsch: PASSWORT-GEHEIM']]], 'login-failed'],
    'further login step' => [['clientlogin' => ['clientlogin' => ['status' => 'UI', 'message' => 'Code']]], 'login-failed'],
    'api error with request data' => [['userrights' => ['error' => ['code' => 'badtoken', 'info' => 'Ungültig: RECHTE-GEHEIM+\\']]], 'badtoken'],
    'server error' => [['userrights' => fn () => Http::response('PASSWORT-GEHEIM', 500)], null],
    'redirect' => [['userrights' => fn () => Http::response('', 302, ['Location' => 'https://example.org'])], null],
    'no json' => [['userrights' => fn () => Http::response('<html>PASSWORT-GEHEIM</html>', 200)], null],
    'connection lost' => [['clientlogin' => fn () => Http::failedConnection('password=PASSWORT-GEHEIM')], 'unreachable'],
]);
