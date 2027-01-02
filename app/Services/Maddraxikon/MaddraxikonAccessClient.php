<?php

declare(strict_types=1);

namespace App\Services\Maddraxikon;

use App\Exceptions\MaddraxikonApiException;
use App\Models\MaddraxikonAccessGrant;
use Carbon\CarbonImmutable;
use GuzzleHttp\Cookie\CookieJar;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use SensitiveParameter;
use Throwable;

/**
 * Setzt und entfernt die befristeten Lesegruppen im Maddraxikon.
 *
 * MediaWiki erlaubt Gruppenänderungen nicht mit Bot-Passwörtern oder OAuth. Das
 * Dienstkonto meldet sich deshalb normal an. Die Sitzung lebt nur in diesem Objekt.
 * Fehlertexte des Wikis werden nie weitergereicht, weil sie Eingaben enthalten können.
 */
class MaddraxikonAccessClient
{
    /** Ohne Anmeldung scheitert jedes weitere Konto ebenso, der Lauf kann enden. */
    public const string LOGIN_FAILED = 'login-failed';

    /** Ohne Verbindung würde jedes weitere Konto nur das Zeitlimit abwarten. */
    public const string UNREACHABLE = 'unreachable';

    private const string UNKNOWN_USER = 'nosuchuser';

    private const array GROUPS = [
        MaddraxikonAccessGrant::GROUP_MEMBER,
        MaddraxikonAccessGrant::GROUP_AUTHOR,
    ];

    private const string REASON = 'Automatischer Abgleich mit der OMXFC-Vereinswebsite';

    private ?CookieJar $session = null;

    private ?string $rightsToken = null;

    public function __construct(
        private readonly MaddraxikonApiRequestGuard $requestGuard,
    ) {}

    /** Gibt dem Konto die Gruppe bis zum angegebenen Zeitpunkt. */
    public function setGroup(int $wikiUserId, string $group, CarbonImmutable $until): void
    {
        $this->assertAllowed($wikiUserId, $group);
        $expiry = $until->utc()->format('Y-m-d\TH:i:s\Z');
        $this->changeRights($wikiUserId, ['add' => $group, 'expiry' => $expiry]);

        $actual = $this->expiryOf($wikiUserId, $group);
        if ($actual !== $expiry) {
            throw new MaddraxikonApiException('Das Maddraxikon hat die Gruppe oder ihr Ablaufdatum nicht übernommen.');
        }
    }

    public function removeGroup(int $wikiUserId, string $group): void
    {
        $this->assertAllowed($wikiUserId, $group);

        try {
            $this->changeRights($wikiUserId, ['remove' => $group]);
        } catch (MaddraxikonApiException $exception) {
            // Ein gelöschtes oder umbenanntes Wiki-Konto hat keine Gruppe mehr. Das prüft der Abruf unten.
            if ($exception->apiCode !== self::UNKNOWN_USER) {
                throw $exception;
            }
        }

        if ($this->expiryOf($wikiUserId, $group) !== null) {
            throw new MaddraxikonApiException('Das Maddraxikon hat das Entfernen der Gruppe nicht übernommen.');
        }
    }

    private function assertAllowed(int $wikiUserId, string $group): void
    {
        if ($wikiUserId < 1 || ! in_array($group, self::GROUPS, true)) {
            throw new InvalidArgumentException('Diese Gruppe darf die Vereinswebsite im Maddraxikon nicht ändern.');
        }
    }

    /** @param array<string, string> $change */
    private function changeRights(int $wikiUserId, array $change): void
    {
        $this->login();

        try {
            $result = $this->send('POST', [
                'action' => 'userrights',
                'assert' => 'user',
                'user' => '#'.$wikiUserId,
                'reason' => self::REASON,
                'token' => (string) $this->rightsToken,
                ...$change,
            ]);
        } catch (MaddraxikonApiException $exception) {
            // Eine abgelaufene Sitzung darf das nächste Konto nicht ebenfalls treffen.
            if ($exception->apiCode !== self::UNKNOWN_USER) {
                $this->forgetSession();
            }

            throw $exception;
        }

        if (! is_array($result['userrights'] ?? null)) {
            throw new MaddraxikonApiException('Das Maddraxikon bestätigte die Gruppenänderung nicht.');
        }
    }

    /** Ablaufdatum der Gruppe, `infinity` bei unbefristeter und `null` bei fehlender Mitgliedschaft. */
    private function expiryOf(int $wikiUserId, string $group): ?string
    {
        $result = $this->send('GET', [
            'action' => 'query',
            'list' => 'users',
            'ususerids' => (string) $wikiUserId,
            'usprop' => 'groupmemberships',
        ]);
        $user = $result['query']['users'][0] ?? null;
        if (! is_array($user) || ($user['userid'] ?? null) !== $wikiUserId) {
            throw new MaddraxikonApiException('Das Maddraxikon lieferte keine gültigen Gruppen für dieses Konto.');
        }
        if (($user['missing'] ?? false) !== false) {
            return null;
        }
        if (! is_array($user['groupmemberships'] ?? null)) {
            throw new MaddraxikonApiException('Das Maddraxikon lieferte keine gültigen Gruppen für dieses Konto.');
        }

        foreach ($user['groupmemberships'] as $membership) {
            if (($membership['group'] ?? null) === $group) {
                return (string) ($membership['expiry'] ?? 'infinity');
            }
        }

        return null;
    }

    private function login(): void
    {
        if ($this->session instanceof CookieJar && $this->rightsToken !== null) {
            return;
        }

        $username = (string) config('services.maddraxikon.access_user');
        $password = (string) config('services.maddraxikon.access_password');
        if ($username === '' || $password === '') {
            throw new MaddraxikonApiException('Die Zugangsdaten des Maddraxikon-Dienstkontos fehlen.', self::LOGIN_FAILED);
        }

        $this->session = new CookieJar;

        try {
            $result = $this->send('POST', [
                'action' => 'clientlogin',
                'username' => $username,
                'password' => $password,
                'logintoken' => $this->token('login'),
                'loginreturnurl' => (string) config('maddraxikon.base_url'),
            ]);
            if (($result['clientlogin']['status'] ?? null) !== 'PASS') {
                throw new MaddraxikonApiException('Die Anmeldung des Maddraxikon-Dienstkontos wurde abgelehnt.', self::LOGIN_FAILED);
            }
            $this->rightsToken = $this->token('userrights');
        } catch (MaddraxikonApiException $exception) {
            $this->forgetSession();

            throw $exception;
        }
    }

    private function forgetSession(): void
    {
        $this->session = null;
        $this->rightsToken = null;
    }

    private function token(string $type): string
    {
        $result = $this->send('GET', ['action' => 'query', 'meta' => 'tokens', 'type' => $type]);
        $token = $result['query']['tokens'][$type.'token'] ?? null;
        // "+\" ist das Token einer nicht angemeldeten Sitzung.
        if (! is_string($token) || $token === '' || $token === '+\\') {
            throw new MaddraxikonApiException('Das Maddraxikon lieferte kein gültiges Token.');
        }

        return $token;
    }

    /**
     * @param  array<string, string>  $parameters
     * @return array<string, mixed>
     */
    private function send(string $method, #[SensitiveParameter] array $parameters): array
    {
        $url = $this->requestGuard->trustedApiUrl();
        $parameters += ['format' => 'json', 'formatversion' => '2'];

        try {
            $request = Http::acceptJson()
                ->withUserAgent((string) config('maddraxikon.http.user_agent'))
                ->connectTimeout((int) config('maddraxikon.http.connect_timeout', 5))
                ->timeout((int) config('maddraxikon.http.timeout', 15))
                ->withOptions(['allow_redirects' => false, 'cookies' => $this->session ?? new CookieJar]);
            /** @var Response $response */
            $response = $method === 'POST' ? $request->asForm()->post($url, $parameters) : $request->get($url, $parameters);
        } catch (Throwable) {
            $response = null;
        }

        if (! $response instanceof Response) {
            throw new MaddraxikonApiException('Das Maddraxikon ist nicht erreichbar.', self::UNREACHABLE);
        }
        if (! $response->successful()) {
            throw new MaddraxikonApiException('Das Maddraxikon antwortete mit HTTP '.$response->status().'.', null, $response->status());
        }

        $payload = $response->json();
        if (! is_array($payload)) {
            throw new MaddraxikonApiException('Die Antwort des Maddraxikons war kein gültiges JSON.');
        }
        if (isset($payload['error'])) {
            $code = (string) preg_replace('/[^a-z0-9_-]/i', '', (string) ($payload['error']['code'] ?? 'unbekannt'));

            throw new MaddraxikonApiException("Das Maddraxikon meldete den Fehler „{$code}“.", $code);
        }

        return $payload;
    }
}
