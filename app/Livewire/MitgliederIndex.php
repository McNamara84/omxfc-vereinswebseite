<?php

namespace App\Livewire;

use App\Enums\Role;
use App\Models\User;
use App\Services\MembersTeamProvider;
use App\Services\UserRoleService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class MitgliederIndex extends Component
{
    #[Url(as: 'sort', except: 'name')]
    public string $sortBy = 'name';

    #[Url(as: 'dir', except: 'asc')]
    public string $sortDir = 'asc';

    #[Url(except: false)]
    public bool $nurOnline = false;

    #[Url(as: 'suche', except: '')]
    public string $search = '';

    private const int PAGE_SIZE = 15;

    #[Locked]
    public int $limit = self::PAGE_SIZE;

    private UserRoleService $userRoleService;

    private MembersTeamProvider $membersTeamProvider;

    private const array ALLOWED_SORT_FIELDS = ['name', 'role', 'mitgliedsbeitrag', 'mitglied_seit', 'last_activity'];

    private const array ROLE_RANKS = [
        Role::Mitglied->value => 1,
        Role::Ehrenmitglied->value => 2,
        Role::Kassenwart->value => 3,
        Role::Vorstand->value => 4,
        Role::Admin->value => 5,
    ];

    public function boot(
        UserRoleService $userRoleService,
        MembersTeamProvider $membersTeamProvider,
    ): void {
        $this->userRoleService = $userRoleService;
        $this->membersTeamProvider = $membersTeamProvider;
    }

    public function mount(): void
    {
        if ($this->sortBy === 'nachname') {
            $this->sortBy = 'name';
        }

        // Validate sort params from URL
        if (! in_array($this->sortBy, self::ALLOWED_SORT_FIELDS)) {
            $this->sortBy = 'name';
        }
        if (! in_array($this->sortDir, ['asc', 'desc'])) {
            $this->sortDir = $this->sortBy === 'last_activity' ? 'desc' : 'asc';
        } elseif (! request()->has('dir') && $this->sortBy === 'last_activity') {
            $this->sortDir = 'desc';
        }
    }

    #[Computed]
    public function members(): Collection
    {
        $team = $this->membersTeamProvider->getMembersTeamOrAbort();
        $query = $team->activeUsers()->with('maddraxikonAccountLink');

        if ($this->nurOnline) {
            $query->whereIn('users.id', array_keys($this->onlineUserIdSet));
        }

        if ($this->sortBy === 'role') {
            $query->orderByPivot('role', $this->sortDir);
        } elseif ($this->sortBy === 'name') {
            $query->orderBy(DB::raw($this->displayNameSortExpression()), $this->sortDir);
        } else {
            $query->orderBy($this->sortBy, $this->sortDir);
        }

        $members = $query->orderBy('users.id')->get();
        $needle = trim($this->search);
        if ($needle === '') {
            return $members;
        }

        // Nur tatsächlich sichtbare Angaben durchsuchen, auch bei direkt eingegebener URL.
        return $members->filter(function (User $member) use ($needle): bool {
            $fields = [$member->nicknameOrName(), ...$member->displayAliases()];
            if ($this->canViewDetails) {
                $fields[] = $member->stadt;
                $fields[] = $member->vorname.' '.$member->nachname;
            }

            return mb_stripos(implode(' ', $fields), $needle) !== false;
        })->values();
    }

    private function displayNameSortExpression(): string
    {
        $civilNameExpression = DB::getDriverName() === 'sqlite'
            ? "TRIM(COALESCE(NULLIF(TRIM(users.vorname), ''), '') || ' ' || COALESCE(NULLIF(TRIM(users.nachname), ''), ''))"
            : "TRIM(CONCAT_WS(' ', NULLIF(TRIM(users.vorname), ''), NULLIF(TRIM(users.nachname), '')))";
        $placeholder = str_replace("'", "''", User::UNKNOWN_DISPLAY_NAME);

        return "COALESCE(NULLIF(TRIM(users.alias), ''), NULLIF(TRIM(users.name), ''), NULLIF({$civilNameExpression}, ''), '{$placeholder}')";
    }

    #[Computed]
    public function onlineUserIdSet(): array
    {
        return array_flip(
            DB::table('sessions')
                ->whereNotNull('user_id')
                ->where('last_activity', '>=', now()->subMinutes(5)->timestamp)
                ->pluck('user_id')
                ->toArray()
        );
    }

    #[Computed]
    public function canViewDetails(): bool
    {
        return Auth::user()->can('manage', User::class);
    }

    #[Computed]
    public function currentUserRank(): int
    {
        $team = $this->membersTeamProvider->getMembersTeamOrAbort();
        $role = $this->userRoleService->getRole(Auth::user(), $team);

        return self::ROLE_RANKS[$role->value] ?? 0;
    }

    public function getRoleRanks(): array
    {
        return self::ROLE_RANKS;
    }

    public function sort(string $column): void
    {
        if (! in_array($column, self::ALLOWED_SORT_FIELDS)) {
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDir = $column === 'last_activity' ? 'desc' : 'asc';
        }

        $this->limit = self::PAGE_SIZE;
        unset($this->members, $this->onlineUserIdSet);
    }

    public function loadMore(bool $all = false): void
    {
        $this->limit = $all ? $this->members->count() : $this->limit + self::PAGE_SIZE;
    }

    public function updatedSearch(): void
    {
        $this->limit = self::PAGE_SIZE;
        unset($this->members);
    }

    public function updatedNurOnline(): void
    {
        $this->limit = self::PAGE_SIZE;
        unset($this->members, $this->onlineUserIdSet);
    }

    public function placeholder()
    {
        return view('components.skeleton-table', ['columns' => 4, 'rows' => 10, 'hasAvatar' => true]);
    }

    public function render()
    {
        return view('livewire.mitglieder-index', [
            'roleRanks' => self::ROLE_RANKS,
            'currentUser' => Auth::user(),
        ])->layout('layouts.member', ['title' => 'Mitgliederliste']);
    }
}
