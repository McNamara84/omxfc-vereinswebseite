<?php

namespace App\Http\Controllers;

use App\Actions\Fanfiction\PublishFanfiction;
use App\Enums\FanfictionStatus;
use App\Enums\UploadImageType;
use App\Http\Controllers\Concerns\MembersTeamAware;
use App\Models\Fanfiction;
use App\Services\FanfictionService;
use App\Services\Images\UploadImageVariants;
use App\Services\UserRoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class FanfictionAdminController extends Controller
{
    use MembersTeamAware;

    public function __construct(
        private readonly UserRoleService $userRoleService,
        private readonly FanfictionService $fanfictionService,
        private readonly UploadImageVariants $uploadImageVariants,
    ) {}

    protected function getUserRoleService(): UserRoleService
    {
        return $this->userRoleService;
    }

    /**
     * Übersicht aller Fanfiction (inkl. Entwürfe) für Vorstand.
     */
    public function index(): View
    {
        $fanfictions = Fanfiction::with(['author', 'creator'])
            ->forTeam($this->memberTeam()->id)
            ->orderByDesc('created_at')
            ->get();

        return view('admin.fanfiction.index', [
            'fanfictions' => $fanfictions,
        ]);
    }

    /**
     * Löscht eine Fanfiction.
     */
    public function destroy(Fanfiction $fanfiction): RedirectResponse
    {
        // Delete photos from storage
        foreach ($fanfiction->photos ?? [] as $path) {
            $this->uploadImageVariants->delete('public', $path, UploadImageType::Fanfiction);
        }

        $wasPublished = $fanfiction->status === FanfictionStatus::Published;
        $this->fanfictionService->deleteRewardForFanfiction($fanfiction);
        $fanfiction->delete();

        if ($wasPublished) {
            $this->invalidateFanfictionCountCache();
        }

        return redirect()
            ->route('admin.fanfiction.index')
            ->with('success', 'Fanfiction erfolgreich gelöscht.');
    }

    /**
     * Veröffentlicht einen Entwurf.
     */
    public function publish(Fanfiction $fanfiction): RedirectResponse
    {
        $published = app(PublishFanfiction::class)->execute($fanfiction);

        return redirect()->route('admin.fanfiction.index')
            ->with($published ? 'success' : 'info', $published ? 'Fanfiction erfolgreich veröffentlicht.' : 'Diese Fanfiction ist bereits veröffentlicht.');
    }

    /**
     * Invalidate the cached fanfiction count on the dashboard.
     */
    private function invalidateFanfictionCountCache(): void
    {
        $team = $this->memberTeam();
        Cache::forget("fanfiction_count_{$team->id}");
    }
}
