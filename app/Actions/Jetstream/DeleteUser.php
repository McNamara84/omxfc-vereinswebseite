<?php

namespace App\Actions\Jetstream;

use App\Models\Team;
use App\Models\User;
use App\Services\RpgAccess;
use App\Services\RpgCheckLifecycle;
use App\Services\TeamSuccession;
use Illuminate\Support\Facades\DB;
use Laravel\Jetstream\Contracts\DeletesTeams;
use Laravel\Jetstream\Contracts\DeletesUsers;

class DeleteUser implements DeletesUsers
{
    /**
     * Create a new action instance.
     */
    public function __construct(
        protected DeletesTeams $deletesTeams,
        protected TeamSuccession $succession,
    ) {}

    /**
     * Delete the given user.
     */
    public function delete(User $user): void
    {
        DB::transaction(function () use ($user) {
            // Reihenfolge wie bei MembersTeamMembershipLock: erst "Mitglieder", dann die AG.
            Team::query()->where('name', 'Mitglieder')->orderBy('id')->lockForUpdate()->get();
            app(RpgAccess::class)->team(lock: true);
            app(RpgCheckLifecycle::class)->user($user->id);
            $this->deleteTeams($user);
            $user->deleteProfilePhoto();
            $user->tokens->each->delete();
            $user->delete();
        });
    }

    /**
     * Detach the user from all teams, hand over the club's teams and delete
     * personal ones.
     */
    protected function deleteTeams(User $user): void
    {
        $user->teams()->detach();

        $user->ownedTeams()->get()->each(function (Team $team) use ($user): void {
            if ($team->personal_team && ! $team->isMembersTeam()) {
                $this->deletesTeams->delete($team);

                return;
            }

            $this->succession->handOver($team, $user);
        });
    }
}
