<?php

namespace App\Actions\Fortify;

use Laravel\Fortify\Actions\DisableTwoFactorAuthentication as DisableTwoFactor;

class DisableTwoFactorAuthentication extends DisableTwoFactor
{
    #[\Override]
    public function __invoke($user): void
    {
        abort_if($user->hasEnabledTwoFactorAuthentication() && $user->requiresTwoFactorAuthentication(), 403);

        parent::__invoke($user);
    }
}
