<?php

namespace App\Services\WebsiteFeedback;

use App\Enums\Role;
use App\Models\Team;
use App\Models\User;

class FeedbackRecipientResolver
{
    private const array ROLES = [Role::Admin, Role::Vorstand];

    public function canReview(User $user): bool
    {
        return in_array($user->mitgliederTeamRole(), self::ROLES, true)
            && filter_var(trim((string) $user->email), FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * @return array<int, string>
     */
    public function resolve(): array
    {
        $team = Team::membersTeam();

        if (! $team) {
            return [];
        }

        return $team->activeUsers()
            ->wherePivotIn('role', array_column(self::ROLES, 'value'))
            ->whereNotNull('users.email')
            ->pluck('users.email')
            ->filter(fn (mixed $email): bool => is_string($email)
                && filter_var(trim($email), FILTER_VALIDATE_EMAIL) !== false)
            ->map(fn (string $email): string => trim($email))
            ->unique(fn (string $email): string => mb_strtolower($email))
            ->values()
            ->all();
    }
}
