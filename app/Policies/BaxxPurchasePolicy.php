<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class BaxxPurchasePolicy
{
    /**
     * Zahlungen bestätigen, Käufe stornieren und erstatten.
     *
     * Entscheidend ist die Rolle im Mitglieder-Team: Es geht um Geld des Vereins.
     */
    public function manage(User $user): bool
    {
        return $user->hasAnyMitgliederTeamRole(Role::Admin, Role::Vorstand, Role::Kassenwart);
    }
}
