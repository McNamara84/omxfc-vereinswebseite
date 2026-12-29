<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\Auktion;
use App\Models\BaxxPurchase;
use App\Models\BookOffer;
use App\Models\BookRequest;
use App\Models\CoverRating;
use App\Models\KassenbuchEntry;
use App\Models\Poll;
use App\Models\RpgCharacter;
use App\Models\RpgCheck;
use App\Models\RpgCombat;
use App\Models\RpgItemType;
use App\Models\RpgNpc;
use App\Models\Team;
use App\Models\ThreeDModel;
use App\Models\Todo;
use App\Models\User;
use App\Models\Veranstaltung;
use App\Policies\AuktionPolicy;
use App\Policies\BaxxPurchasePolicy;
use App\Policies\BookOfferPolicy;
use App\Policies\BookRequestPolicy;
use App\Policies\CoverRatingPolicy;
use App\Policies\KassenbuchEntryPolicy;
use App\Policies\PollPolicy;
use App\Policies\RpgCharacterPolicy;
use App\Policies\RpgCheckPolicy;
use App\Policies\RpgCombatPolicy;
use App\Policies\RpgItemPolicy;
use App\Policies\RpgNpcPolicy;
use App\Policies\TeamPolicy;
use App\Policies\ThreeDModelPolicy;
use App\Policies\TodoPolicy;
use App\Policies\UserPolicy;
use App\Policies\VeranstaltungPolicy;
use App\Services\RpgAccess;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    #[\Override]
    protected $policies = [
        Team::class => TeamPolicy::class,
        BaxxPurchase::class => BaxxPurchasePolicy::class,
        BookOffer::class => BookOfferPolicy::class,
        BookRequest::class => BookRequestPolicy::class,
        CoverRating::class => CoverRatingPolicy::class,
        Auktion::class => AuktionPolicy::class,
        Todo::class => TodoPolicy::class,
        KassenbuchEntry::class => KassenbuchEntryPolicy::class,
        User::class => UserPolicy::class,
        Poll::class => PollPolicy::class,
        ThreeDModel::class => ThreeDModelPolicy::class,
        Veranstaltung::class => VeranstaltungPolicy::class,
        RpgCharacter::class => RpgCharacterPolicy::class,
        RpgCheck::class => RpgCheckPolicy::class,
        RpgCombat::class => RpgCombatPolicy::class,
        RpgNpc::class => RpgNpcPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        $this->registerPolicies();
        Gate::policy(RpgItemType::class, RpgItemPolicy::class);

        Gate::define('access-management', fn (User $user): bool => $user->hasVorstandRole()
            || $user->hasAnyMitgliederTeamRole(Role::Admin, Role::Vorstand, Role::Kassenwart)
            || $user->ownedWorkingGroups()->isNotEmpty());

        Gate::define('manage-rpg-experience', fn (User $user): bool => app(RpgAccess::class)->isLeader($user));
        Gate::define('manage-rpg-inventory', fn (User $user): bool => app(RpgAccess::class)->isLeader($user));
        Gate::define('manage-rpg-items', fn (User $user): bool => app(RpgAccess::class)->isLeader($user));
        Gate::define('access-rpg-checks', fn (User $user): bool => app(RpgAccess::class)->isMember($user->id));
        Gate::define('access-rpg-combats', fn (User $user): bool => config('rpg-combat.enabled') && app(RpgAccess::class)->isMember($user->id));
        Gate::define('manage-rpg-checks', fn (User $user): bool => app(RpgAccess::class)->isLeader($user));
        Gate::define('manage-rpg-npcs', fn (User $user): bool => app(RpgAccess::class)->isLeader($user));

        Gate::define('access-dashboard', fn (User $user) => $user->currentTeam !== null
            && $user->hasTeamPermission($user->currentTeam, 'read'));

        Gate::define('view-maddraxiversum-wiki-cities', fn (User $user): bool => $user->mitgliederTeamRole() === Role::Admin);

        Gate::define('access-rpg-char-editor', fn (User $user) => $user->hasAnyMitgliederTeamRole(Role::Admin)
            || $user->isMemberOfTeam('AG Rollenspiel'));
    }
}
