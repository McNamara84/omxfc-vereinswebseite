<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Team;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class TeamPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Team $team): bool
    {
        return $user->belongsToTeam($team);
    }

    /**
     * Determine whether the user can create models.
     *
     * Only admins may create teams. Working groups (AGs) are created
     * exclusively through the admin-protected ArbeitsgruppenController.
     */
    public function create(User $user): bool
    {
        return $user->hasRole(Role::Admin);
    }

    /**
     * Determine whether the user can update the model.
     *
     * The "Mitglieder" team is resolved by its name and must keep it.
     */
    public function update(User $user, Team $team): bool
    {
        return $user->ownsTeam($team) && ! $team->isMembersTeam();
    }

    /**
     * Determine whether the user can add team members.
     */
    public function addTeamMember(User $user, Team $team): bool
    {
        return $user->hasRole(Role::Admin) || $user->ownsTeam($team);
    }

    /**
     * Determine whether the user can update team member permissions.
     */
    public function updateTeamMember(User $user, Team $team): bool
    {
        return $user->ownsTeam($team);
    }

    /**
     * Determine whether the user can remove team members.
     *
     * Admins may do so in every working group, but not in the "Mitglieder"
     * team, because that would end the club membership.
     */
    public function removeTeamMember(User $user, Team $team): bool
    {
        return $user->ownsTeam($team) || ($user->hasRole(Role::Admin) && ! $team->isMembersTeam());
    }

    /**
     * Determine whether the user can delete the model.
     *
     * Nobody may delete the "Mitglieder" team, not even its owner.
     */
    public function delete(User $user, Team $team): bool
    {
        return $user->ownsTeam($team) && ! $team->isMembersTeam();
    }
}
