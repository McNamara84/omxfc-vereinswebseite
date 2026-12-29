<?php

namespace App\Support\Navigation;

use App\Enums\Role;
use App\Models\Reward;
use App\Models\User;
use App\Services\BildersucheAccessService;
use App\Services\MaddraxiversumAccess;
use App\Services\Memberships\MembershipContext;
use App\Services\RewardService;
use App\Services\Timeline\TimelineAccess;
use Illuminate\Support\Str;

class NavigationBuilder
{
    public function build(?User $user, array $context = [], ?string $scope = null): array
    {
        $scope ??= $user ? 'member' : 'public';
        if (! in_array($scope, ['member', 'public'], true)) {
            throw new \InvalidArgumentException('Unknown navigation scope.');
        }
        if ($scope === 'member' && ! app(NavigationContext::class)->canAccessMembers($user)) {
            return ['featured' => [], 'sections' => [], 'direct' => []];
        }
        $entries = config($scope === 'member' ? 'navigation.auth' : 'navigation.guest', []);
        $context['hasCurrentEvent'] = app(NavigationContext::class)->hasCurrentEvent();
        // Der Menüpunkt steht nur im Mitgliederbereich, öffentliche Seiten sparen die Abfrage.
        $context['baxxShopActive'] = $scope === 'member' && app(NavigationContext::class)->baxxShopIsActive();
        $visibilityState = $this->buildVisibilityState($user);

        $resolvedEntries = $this->resolveEntries($entries, $user, $context, $visibilityState);

        return [
            'direct' => array_values(array_filter($resolvedEntries, fn (array $entry): bool => ($entry['layout'] ?? 'section') === 'direct')),
            'featured' => array_values(array_filter(
                $resolvedEntries,
                fn (array $entry): bool => ($entry['layout'] ?? 'section') === 'featured'
            )),
            'sections' => array_values(array_filter(
                $resolvedEntries,
                fn (array $entry): bool => ($entry['layout'] ?? 'section') === 'section'
            )),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $entries
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $visibilityState
     * @return array<int, array<string, mixed>>
     */
    private function resolveEntries(array $entries, ?User $user, array $context, array $visibilityState): array
    {
        return array_values(array_filter(array_map(
            fn (array $entry): ?array => $this->resolveEntry($entry, $user, $context, $visibilityState),
            $entries,
        )));
    }

    /**
     * @param  array<string, mixed>  $entry
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $visibilityState
     * @return array<string, mixed>|null
     */
    private function resolveEntry(array $entry, ?User $user, array $context, array $visibilityState): ?array
    {
        if (! $this->passesVisibility($entry, $user, $context, $visibilityState)) {
            return null;
        }

        if (isset($entry['label_context_key'])) {
            $label = (string) data_get($context, $entry['label_context_key'], '');

            if ($label === '') {
                return null;
            }

            $entry['title'] = $label;
        }

        if (isset($entry['items'])) {
            $items = $this->resolveEntries($entry['items'], $user, $context, $visibilityState);

            if ($items === []) {
                return null;
            }

            return [
                'layout' => $entry['layout'] ?? 'section',
                'title' => $entry['title'],
                'tour_key' => $entry['tour_key'] ?? null,
                'icon' => $entry['icon'] ?? null,
                'items' => $items,
                'active' => collect($items)->contains(fn (array $item): bool => (bool) ($item['active'] ?? false)),
            ];
        }

        $href = $entry['href'] ?? route($entry['route']);
        $active = $this->isActive($entry['active_patterns'] ?? [$entry['route']]);
        $current = $active && request()->url() === strtok($href, '?');

        return [
            'layout' => $entry['layout'] ?? 'section',
            'title' => $entry['title'],
            'tour_key' => $entry['tour_key'] ?? null,
            'icon' => $entry['icon'] ?? null,
            'href' => $href,
            'key' => $entry['route'] ?? $href,
            'search_aliases' => $entry['search_aliases'] ?? [],
            'active' => $active,
            'aria_current' => $current ? 'page' : ($active ? 'location' : null),
            'accent' => (bool) ($entry['accent'] ?? false),
            'public' => $this->isPublicRoute($entry['route'] ?? ''),
        ];
    }

    public function isPublicRoute(string $route): bool
    {
        return Str::is(config('navigation.public_routes', []), $route);
    }

    /** @return list<array<string, mixed>> */
    public function unlocked(User $user, array $navigation): array
    {
        if (empty($navigation['sections']) || ! app(NavigationContext::class)->canAccessMembers($user)) {
            return [];
        }

        $slugs = app(RewardService::class)->getUnlockedRewardSlugs($user);
        $available = [
            'mitglieder.karte' => in_array('mitgliederkarte', $slugs, true),
            'kompendium.index' => in_array('kompendium', $slugs, true) || $user->isMemberOfTeam('AG Maddraxikon'),
            'maddraxiversum.index' => (new MaddraxiversumAccess($user, $slugs))->hasAccess,
            'statistik.index' => $slugs !== [] && Reward::query()->whereIn('slug', $slugs)->where('category', 'Statistiken')->exists(),
            'bildersuche.index' => app(BildersucheAccessService::class)->hasAccess($user),
            'zeitleiste.index' => app(TimelineAccess::class)->unlocked($user),
        ];

        $items = collect($navigation['sections'])->pluck('items')->collapse()->keyBy('key');

        return $items->only(array_keys(array_filter($available)))->values()->all();
    }

    /**
     * @param  array<string, mixed>  $definition
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $visibilityState
     */
    private function passesVisibility(array $definition, ?User $user, array $context, array $visibilityState): bool
    {
        if (isset($definition['visible_any'])) {
            $matchesAny = collect($definition['visible_any'])
                ->contains(fn (array $predicate): bool => $this->passesVisibility($predicate, $user, $context, $visibilityState));

            if (! $matchesAny) {
                return false;
            }
        }

        if (isset($definition['visible_all'])) {
            $matchesAll = collect($definition['visible_all'])
                ->every(fn (array $predicate): bool => $this->passesVisibility($predicate, $user, $context, $visibilityState));

            if (! $matchesAll) {
                return false;
            }
        }

        return $this->matchesPredicate($definition, $user, $context, $visibilityState);
    }

    /**
     * @param  array<string, mixed>  $predicate
     * @param  array<string, mixed>  $context
     * @param  array<string, mixed>  $visibilityState
     */
    private function matchesPredicate(array $predicate, ?User $user, array $context, array $visibilityState): bool
    {
        if (isset($predicate['config_enabled'])) {
            $configKey = $predicate['config_enabled'];

            if (! is_string($configKey) || ! (bool) config($configKey, false)) {
                return false;
            }
        }

        if (isset($predicate['visibility_flag']) && ! (bool) data_get($context, $predicate['visibility_flag'], false)) {
            return false;
        }

        if (($predicate['requires_auth'] ?? false) && ! $user) {
            return false;
        }

        if (($predicate['requires_guest'] ?? false) && $user) {
            return false;
        }

        if (($predicate['vorstand'] ?? false) && ! ($visibilityState['has_vorstand_role'] ?? false)) {
            return false;
        }

        if (($predicate['veranstaltungsverwaltung'] ?? false) && ! ($visibilityState['can_manage_veranstaltungen'] ?? false)) {
            return false;
        }

        if (isset($predicate['roles_any'])) {
            $roles = array_values(array_filter(
                $predicate['roles_any'],
                fn (mixed $role): bool => $role instanceof Role,
            ));
            $currentRole = $visibilityState['current_role'] ?? null;

            if ($roles === [] || ! $currentRole instanceof Role || ! in_array($currentRole, $roles, true)) {
                return false;
            }
        }

        if (isset($predicate['mitglieder_roles_any'])) {
            $roles = array_values(array_filter(
                $predicate['mitglieder_roles_any'],
                fn (mixed $role): bool => $role instanceof Role,
            ));
            $mitgliederRole = $visibilityState['mitglieder_team_role'] ?? null;

            if ($roles === [] || ! $mitgliederRole instanceof Role || ! in_array($mitgliederRole, $roles, true)) {
                return false;
            }
        }

        if (isset($predicate['team_any'])) {
            $teamNames = array_filter($predicate['team_any'], is_string(...));
            $memberTeamNames = $visibilityState['team_names'] ?? [];

            if (! $user || $teamNames === [] || ! collect($teamNames)->contains(fn (string $teamName): bool => isset($memberTeamNames[$teamName]))) {
                return false;
            }
        }

        if (($predicate['has_non_personal_team'] ?? false) && ! ($visibilityState['has_non_personal_team'] ?? false)) {
            return false;
        }

        if (($predicate['has_non_personal_owned_team'] ?? false) && ! ($visibilityState['has_non_personal_owned_team'] ?? false)) {
            return false;
        }

        if (($predicate['owns_working_group'] ?? false) && ! ($visibilityState['owns_working_group'] ?? false)) {
            return false;
        }

        if (isset($predicate['can'])) {
            [$ability, $arguments] = $predicate['can'];

            if (! $user || ! $user->can($ability, $arguments)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildVisibilityState(?User $user): array
    {
        if (! $user) {
            return [
                'current_role' => null,
                'has_vorstand_role' => false,
                'can_manage_veranstaltungen' => false,
                'team_names' => [],
                'has_non_personal_team' => false,
                'has_non_personal_owned_team' => false,
            ];
        }

        $roles = app(MembershipContext::class)->navigationRoles($user);
        $user->loadMissing('ownedTeams');
        $currentRole = $roles['current'];
        $mitgliederTeamRole = $roles['members'];
        $teamNames = array_values(array_filter($user->teams->pluck('name')->all(), is_string(...)));

        return [
            'current_role' => $currentRole,
            'mitglieder_team_role' => $mitgliederTeamRole,
            'has_vorstand_role' => $currentRole instanceof Role
                && in_array($currentRole, [Role::Admin, Role::Vorstand, Role::Kassenwart], true),
            'can_manage_veranstaltungen' => $mitgliederTeamRole instanceof Role
                && in_array($mitgliederTeamRole, [Role::Admin, Role::Vorstand, Role::Kassenwart], true),
            'team_names' => array_fill_keys($teamNames, true),
            'has_non_personal_team' => $user->teams->contains(fn ($team): bool => ! $team->personal_team),
            'owns_working_group' => $user->ownedWorkingGroups()->isNotEmpty(),
            'has_non_personal_owned_team' => $user->ownedTeams->contains(fn ($team): bool => ! $team->personal_team),
        ];
    }

    /**
     * @param  array<int, string>  $patterns
     */
    private function isActive(array $patterns): bool
    {
        return request()->routeIs(...$patterns);
    }
}
