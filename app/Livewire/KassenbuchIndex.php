<?php

namespace App\Livewire;

use App\Enums\KassenbuchEditReasonType;
use App\Enums\Role;
use App\Livewire\Concerns\PaginatesLists;
use App\Models\KassenbuchEditRequest;
use App\Models\KassenbuchEntry;
use App\Models\Kassenstand;
use App\Services\KassenbuchService;
use App\Services\MembersTeamProvider;
use App\Services\UserRoleService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Component;

class KassenbuchIndex extends Component
{
    use PaginatesLists;

    // Suchbegriffe können Namen und E-Mail-Adressen enthalten und stehen deshalb nie in der Adresse.
    public string $memberSearch = '';

    public string $entrySearch = '';

    public bool $onlyRequests = false;

    private UserRoleService $userRoleService;

    private MembersTeamProvider $membersTeamProvider;

    private KassenbuchService $kassenbuchService;

    public function boot(
        UserRoleService $userRoleService,
        MembersTeamProvider $membersTeamProvider,
        KassenbuchService $kassenbuchService,
    ): void {
        $this->userRoleService = $userRoleService;
        $this->membersTeamProvider = $membersTeamProvider;
        $this->kassenbuchService = $kassenbuchService;
    }

    public function updatedMemberSearch(): void
    {
        $this->resetPage('mitglieder');
    }

    public function updatedEntrySearch(): void
    {
        $this->resetPage('buchungen');
    }

    public function updatedOnlyRequests(): void
    {
        $this->resetPage('buchungen');
    }

    #[Computed]
    public function userRole(): Role
    {
        $team = $this->membersTeamProvider->getMembersTeamOrAbort();

        return $this->userRoleService->getRole(Auth::user(), $team);
    }

    #[Computed]
    public function canViewKassenbuch(): bool
    {
        return Auth::user()->can('viewAll', KassenbuchEntry::class);
    }

    #[Computed]
    public function canManageKassenbuch(): bool
    {
        return Auth::user()->can('manage', KassenbuchEntry::class);
    }

    #[Computed]
    public function canProcessEditRequests(): bool
    {
        return Auth::user()->can('processEditRequest', KassenbuchEntry::class);
    }

    #[Computed]
    public function kassenstand(): Kassenstand
    {
        $team = $this->membersTeamProvider->getMembersTeamOrAbort();

        return $this->kassenbuchService->getOrCreateKassenstand($team);
    }

    #[Computed]
    public function members(): ?LengthAwarePaginator
    {
        if (! $this->canViewKassenbuch) {
            return null;
        }

        $team = $this->membersTeamProvider->getMembersTeamOrAbort();

        $members = $team->activeUsers()
            ->orderBy('bezahlt_bis')
            ->orderBy('users.id');
        $this->whereWords($members, ['users.name', 'users.vorname', 'users.nachname', 'users.email'], $this->memberSearch);

        return $this->pageOf($members, 'mitglieder');
    }

    #[Computed]
    public function kassenbuchEntries(): ?LengthAwarePaginator
    {
        if (! $this->canViewKassenbuch) {
            return null;
        }

        $entries = $this->entries()
            ->with(['pendingRequest', 'pendingEditRequest', 'approvedEditRequest', 'pendingDeleteRequest', 'creator', 'lastEditor'])
            ->when($this->onlyRequests, fn (Builder $query) => $query->withOpenRequest());
        $this->whereWords($entries, ['beschreibung'], $this->entrySearch);

        return $this->pageOf($entries, 'buchungen');
    }

    /** Die neuesten Buchungen für die Übersicht, unabhängig von Suche und Seite. */
    #[Computed]
    public function latestEntries(): ?Collection
    {
        return $this->canViewKassenbuch ? $this->entries()->limit(3)->get() : null;
    }

    #[Computed]
    public function openRequestCount(): int
    {
        return $this->canViewKassenbuch ? $this->entries()->withOpenRequest()->count() : 0;
    }

    /** @return Builder<KassenbuchEntry> */
    private function entries(): Builder
    {
        return KassenbuchEntry::where('team_id', $this->membersTeamProvider->getMembersTeamOrAbort()->id)
            ->orderByDesc('buchungsdatum')
            ->orderByDesc('id');
    }

    #[Computed]
    public function pendingRequests(): ?Collection
    {
        if (! $this->canProcessEditRequests) {
            return null;
        }

        $team = $this->membersTeamProvider->getMembersTeamOrAbort();

        return KassenbuchEditRequest::with(['entry', 'requester'])
            ->where('status', KassenbuchEditRequest::STATUS_PENDING)
            ->whereHas('entry', fn ($q) => $q->where('team_id', $team->id))
            ->orderBy('created_at', 'desc')
            ->get();
    }

    #[Computed]
    public function editReasonTypes(): array
    {
        return KassenbuchEditReasonType::cases();
    }

    #[Computed]
    public function memberData()
    {
        return Auth::user();
    }

    #[Computed]
    public function renewalWarning(): bool
    {
        return $this->kassenbuchService->checkRenewalWarning(Auth::user());
    }

    public function placeholder()
    {
        return view('components.skeleton-table', ['columns' => 5, 'rows' => 10]);
    }

    public function render()
    {
        return view('livewire.kassenbuch-index')
            ->layout('layouts.member', ['title' => 'Kassenbuch']);
    }
}
