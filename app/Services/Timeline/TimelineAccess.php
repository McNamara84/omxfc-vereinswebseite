<?php

namespace App\Services\Timeline;

use App\Enums\Role;
use App\Models\Reward;
use App\Models\User;
use App\Services\BildersucheAccessService;
use App\Services\RewardService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class TimelineAccess
{
    public function __construct(private BildersucheAccessService $membership) {}

    public function eligible(?User $user): bool
    {
        return $this->membership->isEligible($user);
    }

    public function editor(User $user): bool
    {
        return $this->eligible($user) && $this->membership->isAgMember($user);
    }

    public function free(User $user): bool
    {
        return $user->mitgliederTeamRole() === Role::Ehrenmitglied || $this->editor($user);
    }

    public function unlocked(User $user): bool
    {
        return $this->eligible($user) && ($this->free($user) || app(RewardService::class)->hasUnlockedReward($user, 'zeitleiste'));
    }

    public function available(): bool
    {
        return DB::table('timeline_editions')->where('status', 'published')->exists();
    }

    public function assertPurchasable(User $user, Reward $reward, ?int $price): void
    {
        if (! $this->eligible($user) || ! $this->available() || $this->free($user)) {
            throw ValidationException::withMessages(['reward' => 'Für dein Konto ist derzeit kein Kauf der Zeitleiste möglich.']);
        }
        if ($price !== $reward->cost_baxx) {
            throw ValidationException::withMessages(['reward' => "Bitte bestätige den aktuellen Preis von {$reward->cost_baxx} Baxx."]);
        }
    }
}
