<?php

namespace App\Http\Controllers;

use App\Models\Reward;
use App\Services\RewardService;
use App\Services\Timeline\TimelineAccess;
use App\Services\Timeline\TimelineEditions;
use App\Services\Timeline\TimelineExpansion2012;
use App\Services\Timeline\TimelineExpansion2516;
use App\Services\Timeline\TimelineExpansion2556;
use App\Services\Timeline\TimelineParser;
use App\Services\Timeline\TimelineWindow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class TimelineController extends Controller
{
    public function __construct(private readonly TimelineAccess $access, private readonly TimelineEditions $editions) {}

    public function preview(): View
    {
        $snapshot = $this->editions->snapshot();
        $teasers = [];
        foreach ($snapshot['events'] as $event) {
            if ($event['preview']) {
                $teasers[] = array_intersect_key($event, array_flip(['title', 'label', 'sources', 'world']));
            }
        }

        return view('timeline.preview', [
            'teasers' => $teasers, 'price' => $this->reward()->cost_baxx,
            'throughYear' => $this->throughYear($snapshot['pages']),
        ]);
    }

    public function index(Request $request, TimelineWindow $window): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->access->eligible($user), 403);
        $editor = $this->access->editor($user);
        $draft = $request->boolean('entwurf');
        abort_if($draft && ! $editor, 403);
        $ready = $draft || $this->access->available();
        $unlocked = $this->access->unlocked($user);
        $confirmed = DB::table('timeline_preferences')->where('user_id', $user->id)->exists();
        $data = compact('ready', 'editor', 'draft', 'unlocked', 'confirmed');
        if (! $ready || ! $unlocked || ! $confirmed) {
            $data['reward'] = $this->reward();
            $data['wallet'] = $ready && ! $unlocked ? app(RewardService::class)->getWalletState($user) : null;

            return $this->privateView('timeline.access', $data);
        }

        $snapshot = $this->editions->snapshot($draft ? 'pending' : 'published');
        $throughYear = $this->throughYear($snapshot['pages']);
        $lastYear = $throughYear ?? 1000;
        $validator = Validator::make($request->query(), [
            'stufe' => ['sometimes', Rule::in(array_keys(TimelineWindow::LEVELS))],
            'jahr' => ['sometimes', 'integer', 'between:'.TimelineParser::START.','.TimelineParser::END, 'not_in:0'],
            'monat' => ['sometimes', 'integer', 'between:1,12'],
            'q' => ['nullable', 'string', 'max:120'], 'seite' => ['sometimes', 'integer', 'min:1'],
            'auswahl' => ['nullable', 'string', 'regex:/^[a-f0-9]{20}$/'],
            'ereignis' => ['nullable', 'string', 'regex:/^[a-f0-9]{20}$/'],
            'liste' => ['boolean'], 'entwurf' => ['boolean'],
        ]);
        if ($validator->fails()) {
            return to_route('zeitleiste.index')->withErrors(['timeline' => 'Bitte prüfe deine Auswahl. Das Jahr muss zwischen 3,5 Mrd. v. Chr. und '.$lastYear.' liegen. Ein Jahr null gibt es nicht.']);
        }
        abort_if($snapshot['events'] === [], 404);
        $data += $window->build($snapshot['events'], $validator->validated(), $throughYear);
        $data += ['throughYear' => $throughYear, 'lastYear' => $lastYear, 'endLabel' => TimelineWindow::endLabel($throughYear)];
        $data['impact'] = isset($snapshot['events'][TimelineExpansion2012::IMPACT]) ? TimelineExpansion2012::IMPACT : null;
        $data['landing'] = isset($snapshot['events'][TimelineExpansion2516::LANDING]) ? TimelineExpansion2516::LANDING : null;
        $data['blackout'] = isset($snapshot['events'][TimelineExpansion2556::BLACKOUT]) ? TimelineExpansion2556::BLACKOUT : null;
        if ($data['event'] !== null) {
            $data['source'] = $snapshot['pages'][$data['event']['page']];
        }

        return $this->privateView('timeline.index', $data);
    }

    public function purchase(Request $request, RewardService $rewards): RedirectResponse
    {
        $input = $request->validate(['price' => ['required', 'integer', 'min:0'], 'confirm' => ['accepted']]);
        $rewards->purchaseReward($request->user(), $this->reward(), (int) $input['price']);

        return to_route('zeitleiste.index', $request->query());
    }

    public function confirm(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->access->unlocked($user) && ($this->access->available() || $this->access->editor($user)), 403);
        DB::table('timeline_preferences')->insertOrIgnore(['user_id' => $user->id, 'acknowledged_at' => now()]);

        return to_route('zeitleiste.index', $request->query());
    }

    public function review(Request $request): Response
    {
        abort_unless($this->access->editor($request->user()), 403);
        $edition = $this->editions->latest();
        $draft = json_decode($edition->snapshot, true, flags: JSON_THROW_ON_ERROR);
        $current = $this->editions->snapshot();
        $removed = array_diff_key($current['events'], $draft['events']);
        $gaps = array_diff($this->editions->titles(), array_column($draft['pages'], 'title'));
        $changes = array_filter($draft['events'], fn ($event, $id) => ($current['events'][$id] ?? null) !== $event, ARRAY_FILTER_USE_BOTH);
        $withoutIssue = array_filter($draft['events'], fn ($event) => $event['sources'] === ['Maddraxikon']);
        $events = match (true) {
            $request->boolean('ohne_heft') => $withoutIssue,
            $request->boolean('changes') => $changes,
            default => $draft['events'],
        };
        $page = max(1, min($request->integer('page', 1), (int) ceil(count($events) / 20)));
        $rows = array_slice($events, ($page - 1) * 20, 20, true);
        $lastPage = (int) ceil(count($events) / 20);

        return $this->privateView('timeline.review', compact('edition', 'draft', 'rows', 'removed', 'current', 'changes', 'page', 'lastPage', 'gaps', 'withoutIssue'));
    }

    public function decide(Request $request): RedirectResponse
    {
        abort_unless($this->access->editor($request->user()), 403);
        $input = $request->validate([
            'edition' => 'required|integer', 'version' => 'required|integer',
            'action' => 'required|in:edit,publish,reject',
            'event' => 'required_if:action,edit|string', 'title' => 'required_if:action,edit|string|max:85',
            'level' => 'required_if:action,edit|integer|between:1,4', 'preview' => 'boolean',
            'reason' => 'nullable|required_if:action,reject|string|max:1000', 'removals' => 'boolean',
            'approve' => 'accepted_if:action,publish',
        ]);
        $this->editions->review($request->user(), $input);

        return to_route('verwaltung.zeitleiste', $request->query())->with('timeline', match ($input['action']) {
            'publish' => 'Die Zeitleiste ist veröffentlicht.', 'reject' => 'Entwurf abgelehnt.', 'edit' => 'Änderungen gespeichert.',
        });
    }

    /** @param array<int,array{title:string,revision:int}> $pages */
    private function throughYear(array $pages): ?int
    {
        $years = array_filter(array_column($pages, 'title'), ctype_digit(...));

        return $years === [] ? null : (int) max($years);
    }

    private function privateView(string $view, array $data): Response
    {
        return response()->view($view, $data)->header('Cache-Control', 'private, no-store');
    }

    private function reward(): Reward
    {
        return Reward::query()->where('slug', 'zeitleiste')->firstOrFail();
    }
}
