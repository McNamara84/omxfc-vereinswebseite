<?php

declare(strict_types=1);

namespace App\Services\WebsiteFeedback;

use App\Enums\Role;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

final readonly class MapFeedbackLink
{
    public function __construct(private FeedbackRecipientResolver $recipients) {}

    /** @param  array{lat: float, lng: float, zoom: int, fog: bool}  $position */
    public function url(array $position): string
    {
        return route('maddraxiversum.index', [
            'review' => Crypt::encryptString(json_encode(['map_feedback' => $position], JSON_THROW_ON_ERROR)),
        ]);
    }

    /**
     * Auch Kacheln und Kataloge prüfen den Link und die aktuelle Rolle.
     * Der Aufruf schaltet weder die Belohnung noch andere Tabs frei.
     *
     * @return array{lat: float, lng: float, zoom: int, fog: bool}|null
     */
    public function position(Request $request): ?array
    {
        $token = $request->query('review');
        if ($token === null) {
            return null;
        }

        $user = $request->user();
        abort_unless(is_string($token) && $this->recipients->canReview($user), 403);
        try {
            $position = json_decode(Crypt::decryptString($token), true)['map_feedback'] ?? null;
        } catch (DecryptException) {
            abort(403);
        }

        abort_unless(is_array($position) && isset($position['lat'], $position['lng'], $position['zoom'], $position['fog']), 403);
        // Der Vorstand darf die Position prüfen, aber keine Weltkartendaten abrufen.
        if ($user->mitgliederTeamRole() !== Role::Admin) {
            $position['fog'] = true;
        }

        return $position;
    }
}
