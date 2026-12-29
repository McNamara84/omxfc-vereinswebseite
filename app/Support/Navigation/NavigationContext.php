<?php

namespace App\Support\Navigation;

use App\Enums\PollVisibility;
use App\Enums\Role;
use App\Models\BaxxShopSetting;
use App\Models\User;
use App\Models\Veranstaltung;
use App\Services\Polls\ActivePollResolver;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;

class NavigationContext
{
    public function canAccessMembers(?User $user): bool
    {
        if (! $user || ! $user->currentTeam) {
            return false;
        }

        // Match the verified middleware: having the method does not require verification.
        if ($user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail()) {
            return false;
        }

        $role = $user->mitgliederTeamRole();

        return $role instanceof Role
            && $role !== Role::Anwaerter
            && Gate::forUser($user)->allows('access-dashboard');
    }

    public function publicHome(?User $user): string
    {
        return route('home', $this->canAccessMembers($user) ? ['ansicht' => 'oeffentlich'] : []);
    }

    public function hasCurrentEvent(): bool
    {
        $attributes = request()->attributes;
        if (! $attributes->has('hasCurrentEvent')) {
            $attributes->set('hasCurrentEvent', Veranstaltung::query()->aktuell()->exists());
        }

        return $attributes->get('hasCurrentEvent');
    }

    public function baxxShopIsActive(): bool
    {
        $attributes = request()->attributes;
        if (! $attributes->has('baxxShopActive')) {
            $attributes->set('baxxShopActive', BaxxShopSetting::pageIsActive());
        }

        return $attributes->get('baxxShopActive');
    }

    /** @return array<string, mixed> */
    public function polls(): array
    {
        $empty = ['activePollMenuLabel' => null, 'showActivePollForAuth' => false, 'showActivePollForGuest' => false];

        if (! Schema::hasTable('polls')) {
            return $empty;
        }

        return Cache::remember('polls.active_for_menu.v2', now()->addMinutes(10), function () {
            $poll = app(ActivePollResolver::class)->current();
            $visible = (bool) $poll?->isWithinVotingWindow();

            return [
                'activePollMenuLabel' => $poll?->menu_label,
                'showActivePollForAuth' => $visible,
                'showActivePollForGuest' => $visible && $poll->visibility === PollVisibility::Public,
            ];
        });
    }
}
