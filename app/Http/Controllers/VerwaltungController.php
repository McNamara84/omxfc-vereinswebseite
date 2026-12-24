<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\TodoStatus;
use App\Models\RpgAdvancementRequest;
use App\Models\Todo;
use App\Models\User;
use App\Services\MembersTeamProvider;
use App\Support\Navigation\NavigationBuilder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VerwaltungController extends Controller
{
    public function index(Request $request, NavigationBuilder $builder, MembersTeamProvider $teams): View
    {
        $user = $request->user();
        $navigation = $builder->build($user, scope: 'member');

        // Dieselben Ziele und Prüfungen wie im Menü, auch nach einem Wechsel der Arbeitsgruppe.
        $links = collect($navigation['sections'])->pluck('items')->collapse()->keyBy('key');
        $groups = $user->ownedWorkingGroups();
        $team = $teams->getMembersTeamOrAbort();
        $applications = $this->canReviewApplications($user)
            ? $team->users()->wherePivot('role', Role::Anwaerter->value)->count()
            : null;
        $proofs = $user->can('verify', Todo::class)
            ? Todo::where('team_id', $team->id)->where('status', TodoStatus::Completed)->count()
            : null;

        return view('verwaltung.index', compact('user', 'links', 'groups', 'applications', 'proofs'));
    }

    public function applications(Request $request, MembersTeamProvider $teams): View
    {
        abort_unless($this->canReviewApplications($request->user()), 403);

        $applicants = $teams->getMembersTeamOrAbort()->users()
            ->wherePivot('role', Role::Anwaerter->value)
            ->oldest('users.created_at')->orderBy('users.id')
            ->get(['users.id', 'users.name', 'users.email', 'users.email_verified_at', 'users.mitgliedsbeitrag', 'users.created_at']);

        return view('verwaltung.antraege', compact('applicants'));
    }

    public function gameMaster(): View
    {
        $pending = RpgAdvancementRequest::with('character')->where('status', 'pending')->oldest('id')->limit(3)->get();

        return view('verwaltung.spielleitung', compact('pending'));
    }

    private function canReviewApplications(User $user): bool
    {
        return $user->hasAnyMitgliederTeamRole(Role::Kassenwart, Role::Vorstand, Role::Admin);
    }
}
