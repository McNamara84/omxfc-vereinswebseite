<?php

declare(strict_types=1);

namespace App\Services\WebsiteFeedback;

use App\Enums\Role;
use App\Models\User;
use App\Services\MaddraxiversumAccess;
use App\Support\MaddraxiversumAtlas;
use App\Support\MaddraxiversumFog;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

final readonly class MapFeedbackLink
{
    public function __construct(private FeedbackRecipientResolver $recipients) {}

    /**
     * @param  array{lat: float, lng: float, zoom: int, fog: bool}  $position
     * @param  list<string>  $countries
     * @param  list<int>  $cycles
     */
    public function url(array $position, array $countries = [], array $cycles = [1]): string
    {
        return route('maddraxiversum.index', [
            'review' => Crypt::encryptString(json_encode(['map_feedback' => $position, 'countries' => $countries, 'cycles' => $cycles], JSON_THROW_ON_ERROR)),
        ]);
    }

    /**
     * Auch Kacheln und Kataloge prüfen den Link und die aktuelle Rolle.
     * Der Aufruf schaltet weder die Belohnung noch andere Tabs frei.
     *
     * @return array{position: array{lat: float, lng: float, zoom: int, fog: bool}, countries: list<string>, cycles: list<int>}|null
     */
    public function review(Request $request): ?array
    {
        $token = $request->query('review');
        if ($token === null) {
            return null;
        }

        $user = $request->user();
        if (! is_string($token) || ! $user instanceof User || ! $this->recipients->canReview($user)) {
            abort(403);
        }
        try {
            $payload = json_decode(Crypt::decryptString($token), true);
        } catch (DecryptException) {
            abort(403);
        }

        if (! is_array($payload) || ! is_array($payload['map_feedback'] ?? null)) {
            abort(403);
        }
        $position = $payload['map_feedback'];
        if (! is_numeric($position['lat'] ?? null) || ! is_numeric($position['lng'] ?? null)
            || ! is_int($position['zoom'] ?? null) || ! is_bool($position['fog'] ?? null)
            || ! MaddraxiversumAtlas::validPosition((float) $position['lat'], (float) $position['lng'], $position['zoom'])) {
            abort(403);
        }

        // Ältere Links enthalten nur die Position und zeigen das Startgebiet.
        $selection = array_key_exists('countries', $payload) ? $payload['countries'] : [];
        if (! is_array($selection) || ! array_is_list($selection)) {
            abort(403);
        }
        $countries = [];
        foreach ($selection as $key) {
            if (! is_string($key) || ! isset(MaddraxiversumAccess::COUNTRIES[$key])) {
                abort(403);
            }
            $countries[] = $key;
        }
        $cycles = $payload['cycles'] ?? [1];
        if (! is_array($cycles) || ! array_is_list($cycles)) {
            abort(403);
        }
        foreach ($cycles as $cycle) {
            if (! is_int($cycle) || ($cycle !== 1 && ! isset(MaddraxiversumAccess::CYCLES[$cycle]))) {
                abort(403);
            }
        }

        // A board reviewer of an admin link may only see the recorded countries.
        $fog = $position['fog'] || $user->mitgliederTeamRole() !== Role::Admin;
        if ($fog && ! MaddraxiversumAtlas::validPosition(
            (float) $position['lat'], (float) $position['lng'], $position['zoom'], new MaddraxiversumFog($countries),
        )) {
            $position['zoom'] = 12;
        }

        return [
            'position' => [
                'lat' => (float) $position['lat'],
                'lng' => (float) $position['lng'],
                'zoom' => $position['zoom'],
                'fog' => $fog,
            ],
            'countries' => $countries,
            'cycles' => $cycles,
        ];
    }
}
