<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Membership;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Regelt, wer ein Team übernimmt, wenn das Konto seines Besitzers gelöscht wird.
 */
final class TeamSuccession
{
    /** Rollen, die "Mitglieder" übernehmen, in dieser Reihenfolge. */
    private const array CLUB_ROLES = [Role::Admin, Role::Vorstand, Role::Kassenwart];

    /**
     * Eine AG geht an ihr dienstältestes Mitglied. "Mitglieder" und AGs ohne
     * weiteres Mitglied gehen an den dienstältesten Admin, ersatzweise an
     * Vorstand oder Kassenwart.
     *
     * @throws ValidationException wenn niemand das Team übernehmen kann.
     */
    public function handOver(Team $team, User $leaving): void
    {
        $club = $this->clubMemberships($leaving);
        $successor = ($team->isMembersTeam() ? null : $this->groupSuccessor($team, $club))
            ?? $this->clubSuccessor($club);

        if ($successor === null) {
            throw ValidationException::withMessages([
                'account' => 'Dein Konto kann gerade nicht gelöscht werden: Niemand sonst ist Admin, Vorstand oder Kassenwart und könnte „'.$team->name.'“ übernehmen. Gib zuerst jemandem eine dieser Rollen.',
            ]);
        }

        if (! $team->isMembersTeam()) {
            $team->users()->syncWithoutDetaching([$successor->user_id => ['role' => $successor->role]]);
        }

        $team->update(['user_id' => $successor->user_id]);
    }

    /**
     * Aktive Vereinsmitglieder mit bestehendem Konto. team_user hat keinen
     * Fremdschlüssel und kann noch Einträge gelöschter Konten enthalten.
     *
     * @return Collection<int, Membership>
     */
    private function clubMemberships(User $leaving): Collection
    {
        return Membership::query()
            ->where('team_id', Team::membersTeam()?->id)
            ->where('user_id', '!=', $leaving->id)
            ->where('role', '!=', Role::Anwaerter->value)
            ->whereIn('user_id', User::query()->select('id'))
            ->orderBy('id')
            ->get()
            ->keyBy('user_id');
    }

    /** @param  Collection<int, Membership>  $club */
    private function groupSuccessor(Team $team, Collection $club): ?Membership
    {
        return Membership::query()
            ->where('team_id', $team->id)
            ->orderBy('id')
            ->pluck('user_id')
            ->map(static fn (int $userId): ?Membership => $club->get($userId))
            ->filter()
            ->first();
    }

    /** @param  Collection<int, Membership>  $club */
    private function clubSuccessor(Collection $club): ?Membership
    {
        foreach (self::CLUB_ROLES as $role) {
            $membership = $club->firstWhere('role', $role->value);

            if ($membership !== null) {
                return $membership;
            }
        }

        return null;
    }
}
