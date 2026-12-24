<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Controllers\Concerns\MembersTeamAware;
use App\Models\NewsletterAusgabe;
use App\Services\UserRoleService;
use Illuminate\View\View;

class NewsletterArchivController extends Controller
{
    use MembersTeamAware;

    private const int PENDING_LIMIT = 5;

    public function __construct(
        private readonly UserRoleService $userRoleService,
    ) {}

    protected function getUserRoleService(): UserRoleService
    {
        return $this->userRoleService;
    }

    public function index(): View
    {
        $role = $this->authorizeMemberArea();

        $ausgaben = NewsletterAusgabe::query()
            ->visibleInArchivFor($role)
            ->orderByDesc('published_at')
            ->orderByDesc('sent_at')
            ->paginate(12);

        $canManage = in_array($role, [Role::Admin, Role::Vorstand], true);

        return view('newsletter.archiv.index', [
            'ausgaben' => $ausgaben,
            'canManage' => $canManage,
            'pendingAusgaben' => $canManage
                ? NewsletterAusgabe::query()->draft()->orderByDesc('sent_at')->orderByDesc('created_at')->limit(self::PENDING_LIMIT)->get()
                : collect(),
            'pendingCount' => $canManage ? NewsletterAusgabe::query()->draft()->count() : 0,
        ]);
    }

    public function show(NewsletterAusgabe $newsletterAusgabe): View
    {
        $role = $this->authorizeMemberArea();

        if (! $newsletterAusgabe->isVisibleInArchivFor($role)) {
            abort(404);
        }

        return view('newsletter.archiv.show', [
            'newsletterAusgabe' => $newsletterAusgabe,
        ]);
    }
}
