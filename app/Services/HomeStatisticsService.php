<?php

namespace App\Services;

use App\Models\BookOffer;
use App\Models\BookRequest;
use App\Models\CoverRating;
use App\Models\FanfictionComment;
use App\Models\Review;
use App\Models\ReviewComment;
use App\Models\RpgCharacter;
use App\Models\Team;
use App\Models\ThreeDModel;
use App\Support\GermanPostalCodeState;

/**
 * Sammelt die öffentlichen Kennzahlen der Startseite.
 */
class HomeStatisticsService
{
    /**
     * @return array<string, int>
     */
    public function statistics(): array
    {
        $team = Team::membersTeam();

        $members = $team
            ? $team->activeUsers()->select('users.id', 'users.plz', 'users.land')->get()
            : collect();

        return [
            'memberCount' => $members->count(),
            'reviewCount' => $team
                ? Review::withoutTrashed()->where('team_id', $team->id)->count()
                : 0,
            'commentCount' => ReviewComment::whereHas('review')->count()
                + FanfictionComment::whereHas('fanfiction', fn ($query) => $query->published())->count(),
            'coverRatingCount' => CoverRating::count(),
            'germanStateCount' => $members
                ->where('land', 'Deutschland')
                ->map(fn ($member): ?string => GermanPostalCodeState::resolve($member->plz))
                ->filter()
                ->unique()
                ->count(),
            'swissMemberCount' => $members->where('land', 'Schweiz')->count(),
            'regionalStammtischCount' => count(config('regionalstammtische.stammtische', [])),
            'bookOfferCount' => BookOffer::where('completed', false)->doesntHave('swap')->count(),
            'bookRequestCount' => BookRequest::where('completed', false)->doesntHave('swap')->count(),
            'threeDModelCount' => ThreeDModel::count(),
            'rpgCharacterCount' => RpgCharacter::count(),
        ];
    }
}
