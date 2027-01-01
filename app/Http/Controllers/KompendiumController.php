<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\KompendiumRoman;
use App\Models\Reward;
use App\Models\User;
use App\Services\KompendiumSearchAnalyticsService;
use App\Services\KompendiumSearchRunner;
use App\Services\KompendiumSearchService;
use App\Services\KompendiumSearchSorter;
use App\Services\KompendiumService;
use App\Services\RewardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KompendiumController extends Controller
{
    public function __construct(
        private readonly KompendiumService $kompendiumService,
        private readonly KompendiumSearchRunner $searchRunner,
        private readonly KompendiumSearchSorter $searchSorter,
        private readonly KompendiumSearchAnalyticsService $searchAnalytics,
        private readonly RewardService $rewardService,
    ) {}

    /* --------------------------------------------------------------------- */
    /*  Zugangs-Check: Reward gekauft ODER AG-Maddraxikon-Mitglied */
    /* --------------------------------------------------------------------- */

    /**
     * Prüft ob der User Zugang zur Kompendium-Suche hat.
     * Zugang besteht bei gekauftem Kompendium-Reward ODER Mitgliedschaft in AG Maddraxikon.
     */
    private function hatKompendiumZugang(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        // AG-Maddraxikon-Mitgliedschaft gewährt sofortigen Zugang
        if ($user->isMemberOfTeam('AG Maddraxikon')) {
            return true;
        }

        // Reward-basierter Zugang
        return $this->rewardService->hasUnlockedReward($user, 'kompendium');
    }

    /* --------------------------------------------------------------------- */
    /*  GET /kompendium  – Übersichtsseite */
    /* --------------------------------------------------------------------- */
    public function index(): View
    {
        $user = Auth::user();
        $hatZugang = $this->hatKompendiumZugang($user);

        // Kompendium-Reward aus der DB laden
        $kompendiumReward = Reward::query()->where('slug', 'kompendium')->first();

        // Zusammengefasste Übersicht (Maddrax-Zyklen konsolidiert, Miniserien als ein Eintrag)
        $indexierteRomaneSummary = $this->kompendiumService->getZusammengefassteUebersicht();

        // Prüfen ob User Admin ist
        $istAdmin = $user?->currentTeam?->hasUserWithRole($user, Role::Admin->value) ?? false;

        return view('pages.kompendium', [
            'showSearch' => $hatZugang,
            'kompendiumReward' => $kompendiumReward,
            'indexierteRomaneSummary' => $indexierteRomaneSummary,
            'istAdmin' => $istAdmin,
        ]);
    }

    /* --------------------------------------------------------------------- */
    /*  GET /kompendium/suche  (AJAX) */
    /* --------------------------------------------------------------------- */
    public function search(Request $request): JsonResponse
    {
        /* ----- Zugangs-Check ----------------------------------------------- */
        $user = Auth::user();

        if (! $this->hatKompendiumZugang($user)) {
            return response()->json([
                'message' => 'Zugang erfordert den Kauf des Kompendium-Rewards oder AG-Maddraxikon-Mitgliedschaft.',
            ], 403);
        }

        /* ----- Validierung ------------------------------------------------- */
        $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:'.KompendiumSearchService::MAX_QUERY_LENGTH],
            'page' => 'sometimes|integer|min:1',
            'serien' => 'sometimes|array',
            'serien.*' => ['string', Rule::in(array_keys(KompendiumService::SERIEN))],
            'sort' => ['sometimes', 'string', Rule::in($this->searchSorter->validSorts())],
            'direction' => ['sometimes', 'string', Rule::in($this->searchSorter->validDirections())],
        ]);

        $page = (int) $request->input('page', 1);
        $sort = $this->searchSorter->normalizeSort($request->input('sort'));
        $direction = $this->searchSorter->normalizeDirection($request->input('direction'), $sort);

        /* ----- Suche ------------------------------------------------------- */
        $query = $this->searchRunner->prepare((string) $request->input('q'));

        if (! $query->hasPositiveOperands) {
            if ($page === 1) {
                $this->searchAnalytics->record('api_search', 0, 'no_positive_operands');
            }

            return response()->json([
                'data' => [],
                'currentPage' => 1,
                'lastPage' => 1,
                'serienCounts' => [],
                'isPhraseSearch' => $query->isPhraseSearch(),
                'searchInfo' => $query->info(),
                'sort' => $sort,
                'direction' => $direction,
                'message' => 'Bitte gib mindestens einen positiven Suchbegriff ein.',
            ]);
        }

        $result = $this->searchRunner->run($query, $request->input('serien', []), $sort, $direction, $page);

        $responseData = [
            'data' => $result->hits,
            'currentPage' => $page,
            'lastPage' => $result->lastPage,
            'serienCounts' => $result->serienCounts,
            'isPhraseSearch' => $query->isPhraseSearch(),
            'searchInfo' => $query->info(),
            'sort' => $sort,
            'direction' => $direction,
        ];

        if ($result->candidatesTruncated) {
            $responseData['candidatesTruncated'] = true;
            $responseData['scannedCandidates'] = $result->scannedCandidates;
        }

        if ($page === 1) {
            $this->searchAnalytics->record('api_search', $result->total, searchMode: $result->searchMode, durationMs: $result->durationMs);
        }

        return response()->json($responseData);
    }

    /* --------------------------------------------------------------------- */
    /*  GET /kompendium/serien – Verfügbare Serien für Filter */
    /* --------------------------------------------------------------------- */
    public function getVerfuegbareSerien(): JsonResponse
    {
        /* ----- Zugangs-Check ----------------------------------------------- */
        $user = Auth::user();

        if (! $this->hatKompendiumZugang($user)) {
            return response()->json([
                'message' => 'Zugang erfordert den Kauf des Kompendium-Rewards oder AG-Maddraxikon-Mitgliedschaft.',
            ], 403);
        }

        // Nur Serien zurückgeben, die indexierte Romane haben
        $serien = KompendiumRoman::indexiert()
            ->select('serie')
            ->distinct()
            ->pluck('serie')
            ->mapWithKeys(function ($key) {
                if (! isset(KompendiumService::SERIEN[$key])) {
                    Log::warning("Unbekannte Serie '{$key}' in Kompendium gefunden – bitte in KompendiumService::SERIEN ergänzen.");
                }

                return [$key => KompendiumService::SERIEN[$key] ?? $key];
            });

        return response()->json($serien);
    }
}
