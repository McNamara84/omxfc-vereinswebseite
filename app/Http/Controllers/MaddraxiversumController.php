<?php

namespace App\Http\Controllers;

use App\Data\WebsiteFeedback\WebsiteFeedbackData;
use App\Enums\Role;
use App\Enums\WebsiteFeedbackCategory;
use App\Models\Mission;
use App\Models\Reward;
use App\Models\User;
use App\Services\Maddraxikon\MaddraxikonApiClient;
use App\Services\MaddraxiversumAccess;
use App\Services\MaddraxiversumBaxxService;
use App\Services\MissionCompletionService;
use App\Services\RewardService;
use App\Services\WebsiteFeedback\FeedbackDeliveryService;
use App\Services\WebsiteFeedback\FeedbackRecipientResolver;
use App\Services\WebsiteFeedback\FeedbackSubmissionThrottle;
use App\Services\WebsiteFeedback\MapFeedbackLink;
use App\Support\MaddraxiversumAtlas;
use App\Support\MaddraxiversumFog;
use App\Support\MaddraxiversumPlaces;
use App\Support\MaddraxiversumRegionPlan;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use GdImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * @phpstan-type PlanSection array{
 *     cycle?: int, worldOnly?: bool, diagramImage?: string, mapImage?: string,
 *     origin?: array{int, int}, zoom?: int, scale?: float, view?: string, ...
 * }
 * @phpstan-type PlanCatalog array{sections: array<string, PlanSection>, views?: array<string, PlanSection>,
 *     sites?: array<string, array{cycle?: int, worldOnly?: bool, ...}>, ...}
 */
class MaddraxiversumController extends Controller
{
    private const int MAX_ZOOM = 12;

    private const int WORLD_ZOOM = 6;

    // Ab Z9 überlagern die feineren Küsten, Inseln und Untiefen die durchgehende Tiefenkarte.
    private const int SEA_ZOOM = 9;

    public function __construct(
        private readonly RewardService $rewards,
        private readonly MaddraxiversumBaxxService $maddraxiversumBaxxService,
        private readonly MapFeedbackLink $feedbackLink,
    ) {}

    /** @return array{review: ?array, access: ?MaddraxiversumAccess, fog: ?MaddraxiversumFog, canRevealWorld: bool, cycles: list<int>, search: bool} */
    private function mapContext(Request $request): array
    {
        $review = $this->feedbackLink->review($request);
        if ($review !== null) {
            return [
                'review' => $review['position'],
                'access' => null,
                'fog' => new MaddraxiversumFog($review['countries']),
                'cycles' => $review['cycles'],
                'canRevealWorld' => ! $review['position']['fog'],
                'search' => false,
            ];
        }

        $user = $request->user();
        $access = MaddraxiversumAccess::forUser($user);

        return [
            'review' => null,
            'access' => $access,
            'fog' => $access->hasAccess ? $access->fog() : null,
            'cycles' => $access->cycles(),
            'canRevealWorld' => $user->hasRole(Role::Admin),
            'search' => $access->canSearch(),
        ];
    }

    public function index(Request $request): Response
    {
        $context = $this->mapContext($request);
        $review = $context['review'];
        $fog = $context['fog'];
        $places = $fog ? new MaddraxiversumPlaces($fog) : null;
        $offers = $context['access']?->offers() ?? [];

        return response()->view('maddraxiversum.index', [
            'showMap' => $fog !== null,
            'kratersee' => $fog ? $this->kraterseeGuide($fog, array_column($offers, 'country')) : [],
            'millan' => $fog && MaddraxiversumAtlas::Millan->available(),
            'zueri' => $fog && ($fog->allows('suizza') || $context['canRevealWorld']) && MaddraxiversumAtlas::Zueri->available(),
            'personalZueri' => $fog?->allows('suizza'),
            'coellen' => $fog && ($fog->allows('doyzland') || $context['canRevealWorld']) && MaddraxiversumAtlas::Coellen->available(),
            'personalCoellen' => $fog?->allows('doyzland'),
            'bryssels' => $fog && ($fog->allows('beljeq') || $context['canRevealWorld']) && MaddraxiversumAtlas::Bryssels->available(),
            'personalBryssels' => $fog?->allows('beljeq'),
            'landan' => $fog && ($fog->allows('britana') || $context['canRevealWorld']) && MaddraxiversumAtlas::Landan->available(),
            'personalLandan' => $fog?->allows('britana'),
            'parii' => $fog && ($fog->allows('fraace') || $context['canRevealWorld']) && MaddraxiversumAtlas::Parii->available(),
            'personalParii' => $fog?->allows('fraace'),
            'inseln' => $fog && ($fog->allows('sveedi') || $context['canRevealWorld']) && MaddraxiversumAtlas::Inseln->available(),
            'personalInseln' => $fog?->allows('sveedi'),
            'review' => $review,
            'reviewQuery' => $this->reviewQuery($request, $review),
            'canSearch' => $context['search'],
            'placePlans' => $places?->plans($context['canRevealWorld']) ?? [],
            'placePreviews' => $places?->previews(array_column($offers, 'country')) ?? [],
            'regionPlans' => $this->regionPlans($fog, $context['canRevealWorld']),
            'offers' => $offers,
            'cycleOffers' => $context['access']?->cycleOffers() ?? [],
            'searchOffer' => $context['access']?->searchOffer(),
            'baseReward' => $fog ? null : Reward::active()->where('slug', MaddraxiversumAccess::BASE)->first(),
            'wallet' => $review === null ? $this->rewards->getWalletState($request->user()) : null,
            'maxZoom' => self::MAX_ZOOM,
            'worldZoom' => self::WORLD_ZOOM,
            'seaZoom' => self::SEA_ZOOM,
            'canRevealWorld' => $context['canRevealWorld'],
            'rewardConfiguration' => $this->maddraxiversumBaxxService->getMemberConfiguration(),
        ], 200, ['Cache-Control' => 'private, no-store']);
    }

    /** @param list<string> $offers */
    private function kraterseeGuide(MaddraxiversumFog $fog, array $offers): array
    {
        $guide = File::json(resource_path('maps/maddraxiversum/kratersee-guide.json'));
        foreach ($guide as $key => $region) {
            if ($fog->allows($key)) {
                continue;
            }
            if (in_array($key, $offers, true)) {
                $guide[$key] = ['label' => $region['label']];
            } else {
                unset($guide[$key]);
            }
        }

        return $guide;
    }

    /** Die Orte dürfen im Browser liegen bleiben, werden aber bei jedem Aufruf neu bestätigt. */
    public function places(Request $request): JsonResponse
    {
        $context = $this->mapContext($request);
        abort_if($context['fog'] === null, 403);

        $places = new MaddraxiversumPlaces($context['fog'])->catalog($context['canRevealWorld']);
        if (! $context['search']) {
            // Heutige Namen gehören zur freigeschalteten Ortssuche.
            $places = array_map(static fn (array $place): array => array_diff_key($place, ['searchNames' => true]), $places);
        }

        $response = response()->json($places, 200, ['Cache-Control' => 'private, no-cache'],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $response->setEtag(hash('xxh128', (string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }

    /** Ortsatlas einer Region als fertiges HTML, das der Browser beim Öffnen in die Karte einsetzt. */
    public function regionPlan(Request $request, MaddraxiversumRegionPlan $atlas): Response
    {
        $context = $this->authorizeRegionPlan($request, $atlas);

        return response()->view('maddraxiversum.city-plan', [
            'plan' => $this->planCatalog($atlas->value, $context['cycles'], $context['canRevealWorld']),
            'atlas' => $atlas->value,
            'name' => $atlas->label(),
            'title' => $atlas->title(),
            'review' => $context['review'],
            'reviewQuery' => $this->reviewQuery($request, $context['review']),
            'canRevealWorld' => $context['canRevealWorld'],
        ], 200, ['Cache-Control' => 'private, no-store']);
    }

    public function regionPlanDrawing(Request $request, MaddraxiversumRegionPlan $atlas, string $drawing): Response
    {
        $this->authorizeRegionPlan($request, $atlas);
        abort_unless(is_file($atlas->drawing($drawing)), 404);

        return response()->file($atlas->drawing($drawing), [
            'Content-Type' => 'image/svg+xml', 'Cache-Control' => 'private, no-store',
        ])->setPrivate();
    }

    /** @return list<string> */
    private function regionPlans(?MaddraxiversumFog $fog, bool $canRevealWorld): array
    {
        $plans = $fog === null ? [] : array_filter(MaddraxiversumRegionPlan::cases(),
            static fn (MaddraxiversumRegionPlan $plan): bool => $canRevealWorld || $fog->allows($plan->country()));

        return array_column($plans, 'value');
    }

    /** @return array{review: ?array, canRevealWorld: bool, cycles: list<int>} */
    private function authorizeRegionPlan(Request $request, MaddraxiversumRegionPlan $atlas): array
    {
        $context = $this->mapContext($request);
        abort_unless(in_array($atlas->value, $this->regionPlans($context['fog'], $context['canRevealWorld']), true), 403);

        return ['review' => $context['review'], 'canRevealWorld' => $context['canRevealWorld'], 'cycles' => $context['cycles']];
    }

    /** Nachgeladene Kartendaten brauchen denselben Rückmeldungs-Link wie die Seite. */
    private function reviewQuery(Request $request, ?array $review): string
    {
        return $review === null ? '' : '?'.http_build_query(['review' => $request->query('review')]);
    }

    public function purchaseCountry(Request $request, string $country): JsonResponse
    {
        return $this->purchase($request, $country);
    }

    public function purchaseCycle(Request $request, int $cycle): JsonResponse
    {
        return $this->purchase($request, MaddraxiversumAccess::CYCLES[$cycle]);
    }

    public function purchaseSearch(Request $request): JsonResponse
    {
        return $this->purchase($request, MaddraxiversumAccess::SEARCH);
    }

    private function purchase(Request $request, string $key): JsonResponse
    {
        abort_if($request->has('review'), 403);
        $data = $request->validate(['cost' => ['required', 'integer', 'min:1']]);
        $reward = Reward::where('slug', MaddraxiversumAccess::slug($key))->firstOrFail();
        $user = $request->user();
        try {
            $purchase = $this->rewards->purchaseReward($user, $reward, (int) $data['cost']);
        } catch (ValidationException $exception) {
            $access = MaddraxiversumAccess::forUser($user);

            return response()->json([
                'message' => collect($exception->errors())->flatten()->first(),
                'offers' => $access->offers(),
                'cycleOffers' => $access->cycleOffers(),
                'searchOffer' => $access->searchOffer(),
                'wallet' => $this->rewards->getWalletState($user),
            ], 422, ['Cache-Control' => 'private, no-store']);
        }

        return response()->json(['cost' => $purchase->cost_baxx], 201, ['Cache-Control' => 'private, no-store']);
    }

    public function feedback(
        Request $request,
        FeedbackRecipientResolver $recipients,
        FeedbackSubmissionThrottle $throttle,
        FeedbackDeliveryService $delivery,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        $access = MaddraxiversumAccess::forUser($user);
        abort_unless($access->hasAccess && ! $request->has('review'), 403);

        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'zoom' => ['required', 'integer', function (string $attribute, mixed $value, \Closure $fail) use ($request, $access): void {
                if (! MaddraxiversumAtlas::validPosition(
                    round($request->float('lat'), 6), round($request->float('lng'), 6), (int) $value,
                    $request->boolean('fog', true) ? $access->fog() : null,
                )) {
                    $fail('Für diese Position ist die Zoomstufe nicht verfügbar.');
                }
            }],
            'fog' => ['sometimes', 'boolean'],
            'message' => [
                'required', 'string',
                'min:'.max(1, (int) config('feedback.message_min_length')),
                'max:'.max(1, (int) config('feedback.message_max_length')),
            ],
        ], [
            'message.required' => 'Bitte beschreibe deinen Vorschlag.',
            'message.min' => 'Bitte schreibe mindestens :min Zeichen.',
            'message.max' => 'Bitte schreibe höchstens :max Zeichen.',
        ]);

        $fog = $request->boolean('fog', true);
        abort_unless($fog || $user->hasRole(Role::Admin), 403);

        $position = [
            'lat' => round((float) $data['lat'], 6),
            'lng' => round((float) $data['lng'], 6),
            'zoom' => (int) $data['zoom'],
            'fog' => $fog,
        ];
        $feedback = new WebsiteFeedbackData(
            category: WebsiteFeedbackCategory::Idea,
            message: sprintf("Position: %.6F, %.6F · Zoomstufe %d\n\n%s", $position['lat'], $position['lng'], $position['zoom'], $data['message']),
            pageTitle: 'Kartenfeedback · Maddraxiversum',
            pageUrl: $this->feedbackLink->url($position, $access->countries(), $access->cycles()),
            submittedAt: CarbonImmutable::now(),
        );

        $reservation = $throttle->reserve($user);
        if ($reservation === null) {
            return response()->json(['message' => 'Du hast schon mehrere Rückmeldungen gesendet. Bitte versuche es später erneut.'], 429);
        }

        $emails = rescue($recipients->resolve(...), []);
        if ($emails === [] || ! $delivery->queue($feedback, $emails)) {
            $reservation->release();

            return response()->json(['message' => 'Dein Vorschlag konnte nicht gesendet werden. Bitte versuche es später erneut.'], 503);
        }

        return response()->json(['sent' => true]);
    }

    /** @return array{fog: MaddraxiversumFog, cycles: list<int>, search: bool} */
    private function authorizeLayer(Request $request, string $layer): array
    {
        $context = $this->mapContext($request);
        abort_if($context['fog'] === null, 403);
        if ($context['review'] !== null) {
            abort_unless($layer === ($context['review']['fog'] ? 'ittalya' : 'welt'), 403);
        } else {
            abort_if($layer === 'welt' && ! $context['canRevealWorld'], 403);
        }

        return ['fog' => $context['fog'], 'cycles' => $context['cycles'], 'search' => $context['search']];
    }

    private function authorizeAtlas(Request $request, string $layer, MaddraxiversumAtlas $atlas): MaddraxiversumFog
    {
        $fog = $this->authorizeLayer($request, $layer)['fog'];
        abort_unless($layer === 'welt' || $fog->allows($atlas->country()), 403);
        abort_unless($atlas->available(), 404);

        return $fog;
    }

    public function atlas(Request $request, string $layer, MaddraxiversumAtlas $atlas, string $asset): Response
    {
        $fog = $this->authorizeAtlas($request, $layer, $atlas);
        $world = $layer === 'welt';
        $south = $world || $fog->allows('doyzland');
        $headers = ['Cache-Control' => 'private, no-store'];
        if ($asset === 'katalog') {
            $catalog = File::json($atlas->path('catalog.json'));
            if ($atlas === MaddraxiversumAtlas::Inseln && ! $world) {
                // Both the description and its clickable coordinates belong to the same entitlement.
                $hidden = $south ? ['54'] : ['54', '56'];
                $catalog['places'] = array_values(array_filter($catalog['places'],
                    static fn (array $place): bool => ! in_array($place['id'], $hidden, true)));
                foreach ($hidden as $id) {
                    unset($catalog['plates']['kalter-sund'][$id]);
                }
            }

            return response()->json([
                ...$catalog,
                'coverage' => $atlas->coverage(),
            ], 200, $headers);
        }

        $image = $atlas->path(match ($asset) {
            'uebersicht' => 'overview.webp',
            'panorama' => 'panorama.webp',
            'gruft' => 'art/vault.webp',
            'see' => 'art/lake.webp',
            'saal' => $atlas === MaddraxiversumAtlas::Coellen ? 'art/hall.webp' : abort(404),
            'ring' => $atlas === MaddraxiversumAtlas::Coellen ? 'ring.webp' : abort(404),
            'kugeln' => $atlas === MaddraxiversumAtlas::Bryssels ? 'art/now.webp' : abort(404),
            'kugeln-2516' => $atlas === MaddraxiversumAtlas::Bryssels ? 'art/then.webp' : abort(404),
            'beljeq' => $atlas === MaddraxiversumAtlas::Bryssels ? 'art/land.webp' : abort(404),
            'umland' => $atlas === MaddraxiversumAtlas::Landan ? 'art/land.webp' : abort(404),
            'bunker' => $atlas === MaddraxiversumAtlas::Landan ? 'art/schnitt.webp' : abort(404),
            'dornenwall' => $atlas === MaddraxiversumAtlas::Parii ? 'art/wall.webp' : abort(404),
            'turmschnitt' => $atlas === MaddraxiversumAtlas::Parii ? 'art/ts.webp' : abort(404),
            'palastschnitt' => $atlas === MaddraxiversumAtlas::Parii ? 'art/ps.webp' : abort(404),
            'inselgruppe' => $atlas === MaddraxiversumAtlas::Inseln ? 'art/gruppe.webp' : abort(404),
            'festungsschnitt' => $atlas === MaddraxiversumAtlas::Inseln ? 'art/schnitt.webp' : abort(404),
            'maennerinsel' => $atlas === MaddraxiversumAtlas::Inseln ? 'art/born.webp' : abort(404),
            'kalter-sund' => $atlas === MaddraxiversumAtlas::Inseln
                ? 'art/'.($world ? 'welt' : ($south ? 'doyzland' : 'nebel')).'.webp' : abort(404),
            'vorschau' => 'teaser.webp',
            default => abort(404),
        });
        abort_unless(is_file($image), 404);

        return response()->file($image, $headers + ['Content-Type' => 'image/webp'])->setPrivate();
    }

    public function atlasTile(Request $request, string $layer, MaddraxiversumAtlas $atlas, int $z, int $x, int $y): Response
    {
        $fog = $this->authorizeAtlas($request, $layer, $atlas);
        $level = $atlas->nativeZoom($z, $x, $y) ?? abort(404);
        $tile = $this->overlayBlock(null, $atlas->value, $level, $x, $y, 1 << ($z - $level)) ?? abort(404);
        if ($layer === 'ittalya') {
            $fog->apply($tile, $z, $x, $y);
        }

        return response()->stream(static fn () => imagewebp($tile, null, 94), 200, [
            'Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store',
        ]);
    }

    public function polarOverview(Request $request): Response
    {
        // Die Polansicht zeigt für alle dieselben freien Gewässer ohne Landfreigaben.
        abort_if($this->mapContext($request)['fog'] === null, 403);

        return response()->file(resource_path('maps/maddraxiversum/nordpolarmeer.png'), [
            'Cache-Control' => 'no-store',
        ])->setPrivate();
    }

    public function waashton(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'waashton', 'district-of-columbia');
    }

    public function maryland(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'maryland', 'maryland');
    }

    public function floydaa(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'floydaa', 'floydaa');
    }

    public function virginia(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'virginia', 'virginia');
    }

    public function tennessee(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'tennessee', 'tennessee');
    }

    public function northCarolina(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'north-carolina', 'north-carolina');
    }

    public function southCarolina(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'south-carolina', 'south-carolina');
    }

    public function georgia(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'georgia', 'georgia');
    }

    public function texx(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'texx', 'texx');
    }

    public function arkansas(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'arkansas', 'arkansas');
    }

    public function newMexico(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'new-mexico', 'new-mexico');
    }

    public function oklahoma(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'oklahoma', 'oklahoma');
    }

    public function arizona(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'arizona', 'arizona');
    }

    public function nevada(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'nevada', 'nevada');
    }

    public function calfoonien(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'calfoonien', 'calfoonien');
    }

    public function oregon(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'oregon', 'oregon');
    }

    public function washington(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'washington', 'washington');
    }

    public function britischKolumbien(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'britisch-kolumbien', 'britisch-kolumbien');
    }

    public function yukon(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'yukon', 'yukon');
    }

    public function alaska(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'alaska', 'alaska');
    }

    public function tschukotka(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'tschukotka', 'tschukotka');
    }

    public function magadan(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'magadan', 'magadan');
    }

    public function tjumen(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'tjumen', 'tjumen');
    }

    public function komi(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'komi', 'komi');
    }

    public function perm(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'perm', 'perm');
    }

    public function poolen(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'poolen', 'poolen');
    }

    public function swerdlowsk(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'swerdlowsk', 'swerdlowsk');
    }

    public function nordwestTerritorien(Request $request, string $layer, string $section): Response
    {
        return $this->placePlan($request, $layer, $section, 'nordwest-territorien', 'nordwest-territorien');
    }

    /**
     * @param  list<int>  $cycles
     * @return PlanCatalog
     */
    private function planCatalog(string $atlas, array $cycles, bool $canRevealWorld = false): array
    {
        /** @var PlanCatalog $catalog */
        $catalog = File::json(resource_path("maps/maddraxiversum/{$atlas}.json"));
        // Auch beim direkten Bildabruf gelten die Freigaben für Zyklen und Nachbargebiete.
        $locked = static fn (array $item): bool => (! $canRevealWorld && ($item['worldOnly'] ?? false))
            || (isset($item['cycle']) && ! in_array($item['cycle'], $cycles, true));
        foreach ($catalog['sections'] as $id => $section) {
            // Mehrere Stationen können denselben Kartenausschnitt mit seinen Markern nutzen.
            if (isset($section['view'])) {
                $section += $catalog['views'][$section['view']];
                $catalog['sections'][$id] = $section;
            }
            if ($locked($section)) {
                unset($catalog['sections'][$id]);
            } elseif (! $canRevealWorld && isset($section['worldLabels'])) {
                unset($catalog['sections'][$id]['worldLabels']);
            }
        }
        unset($catalog['views']);

        // Die Ortsblätter werden separat von den Abschnitten an den Browser übergeben.
        foreach ($catalog['sites'] ?? [] as $id => $site) {
            if ($locked($site)) {
                unset($catalog['sites'][$id]);
            }
        }

        return $catalog;
    }

    private function placePlan(Request $request, string $layer, string $section, string $atlas, string $country): Response
    {
        ['fog' => $fog, 'cycles' => $cycles] = $this->authorizeLayer($request, $layer);
        abort_unless($layer === 'welt' || $fog->allows($country), 403);
        $catalog = $this->planCatalog($atlas, $cycles, $layer === 'welt');
        $plan = $catalog['sections'][$section] ?? null;
        $headers = ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store'];
        // Die frühere Nachbarvorschau von Tschukotka nutzt dieselben vier Bildvorlagen.
        // Die Freigabe und der Nebel beziehen sich weiterhin auf den angeforderten Atlas.
        $filename = $plan['diagramImage'] ?? $plan['mapImage'] ?? $section;
        $shared = $atlas === 'magadan' && in_array($filename, ['karte-oberlauf', 'karte-felsen', 'karte-stadt', 'plan-festung'], true);
        $path = resource_path('maps/maddraxiversum/'.($shared ? 'tschukotka' : $atlas).'/'.$filename.'.webp');

        // Schematische Pläne haben keinen geografischen Bezug zum Nebelraster.
        if (isset($plan['diagramImage'])) {
            return response()->file($path, $headers)->setPrivate();
        }
        if (! isset($plan['origin'], $plan['scale'])) {
            abort(404);
        }

        if ($layer === 'welt') {
            return response()->file($path, $headers)->setPrivate();
        }

        $image = imagecreatefromwebp($path) ?: abort(500);
        $fog->applyCityPlan($image, $plan['scale'], ...$plan['origin'], zoom: $plan['zoom'] ?? 12);

        return response()->stream(static fn () => imagewebp($image, null, 92), 200, $headers);
    }

    public function labels(Request $request, string $layer): JsonResponse
    {
        ['fog' => $fog, 'search' => $search] = $this->authorizeLayer($request, $layer);
        $catalog = File::get(resource_path('maps/maddraxiversum/labels.json'));
        if ($layer === 'welt') {
            $levels = $this->labelLevels($catalog);
        } else {
            // Nur die gefilterten Daten teilen. Bei Regeländerungen die Schlüsselversion erhöhen.
            $digest = hash('sha256', $catalog.$fog->fingerprint());
            $levels = Cache::remember(
                'maddraxiversum.labels.fog.v5.'.MaddraxiversumFog::LABEL_MARGIN.'.'.$digest,
                now()->addWeek(),
                fn (): array => $this->labelLevels($catalog, $fog),
            );
        }

        $data = ['margin' => MaddraxiversumFog::LABEL_MARGIN, 'levels' => $levels];
        if ($search) {
            // Heutige Namen nur zu Beschriftungen liefern, die der Nebel bereits freigibt.
            $names = array_flip(array_column(array_merge(...array_values($levels)), 'name'));
            $data['searchNames'] = (object) array_intersect_key(
                File::json(resource_path('maps/maddraxiversum/label-search-names.json')), $names,
            );
        }

        return response()->json($data, 200, ['Cache-Control' => 'private, no-store']);
    }

    private function labelLevels(string $catalog, ?MaddraxiversumFog $fog = null): array
    {
        $levels = [];
        foreach (json_decode($catalog, true, flags: JSON_THROW_ON_ERROR) as $zoom => $labels) {
            foreach ($labels as $label) {
                $region = $label['region'] ?? null;
                unset($label['region']);
                // Im Nebel nur den westlichen, kompakten Anker des Eisgebirges ausliefern.
                if (isset($label['compact'])) {
                    $compact = array_replace($label, $label['compact']);
                    unset($compact['compact']);
                    if ($fog !== null) {
                        $label = $compact;
                    } else {
                        $label['compact'] = $this->labelLayout($compact);
                    }
                }
                // Jeden möglichen Anker einzeln prüfen, bevor Koordinaten zum Client gelangen.
                $alternatives = $label['alternatives'] ?? [];
                unset($label['alternatives']);
                $visible = [];
                foreach ([[], ...$alternatives] as $position) {
                    // Der Roanoke River hat eigene Anker in Virginia und North Carolina.
                    $required = $position['region'] ?? $region;
                    if ($fog && $required !== null && ! $fog->allows($required)) {
                        continue;
                    }
                    unset($position['region']);
                    $candidate = $this->labelLayout(array_replace($label, $position));
                    if ($fog === null || $this->labelVisible($fog, $zoom, $candidate)) {
                        // Der Name kann vor der Küste stehen, sein Sprungziel aber an Land.
                        /** @var array{lat: float, lon: float, zoom: int}|null $target */
                        $target = $candidate['focus'] ?? null;
                        if ($fog && $target && ! $fog->contains($target['lat'], $target['lon'])) {
                            unset($candidate['focus']);
                        }
                        $visible[] = $candidate;
                    }
                }
                if (! $visible) {
                    continue;
                }
                $label = array_shift($visible);
                if ($visible) {
                    $label['alternatives'] = $visible;
                }
                $levels[$zoom][] = $label;
            }
        }

        return $levels;
    }

    private function labelVisible(MaddraxiversumFog $fog, int $zoom, array $label): bool
    {
        return $fog->revealsLabel(
            $label['lat'], $label['lon'], $zoom, $label['width'], $label['height'],
            $label['anchorX'] ?? null, $label['anchorY'] ?? null,
        ) && (! isset($label['diameter'])
            || $fog->revealsLabel($label['lat'], $label['lon'], $zoom, $label['diameter'], $label['diameter']));
    }

    private function labelLayout(array $label): array
    {
        $width = $label['width'];
        $height = (int) ceil($label['size'] * 1.25);
        $label['height'] = $height;
        if (isset($label['angle'])) {
            // Für die Nebelprüfung zählt das gesamte Rechteck des gedrehten Schriftzugs.
            $angle = deg2rad($label['angle']);
            $cos = abs(cos($angle));
            $sin = abs(sin($angle));
            $label['textWidth'] = $width;
            $label['width'] = (int) ceil($width * $cos + $height * $sin);
            $label['height'] = (int) ceil($width * $sin + $height * $cos);
        } elseif (($label['kind'] ?? null) === 'peak') {
            // Der Punkt bleibt auf der Gipfelkoordinate. Nur der Text weicht aus.
            // Ein bereits im Relief sichtbarer Krater braucht kein zusätzliches Gipfelzeichen.
            if (! ($label['terrain'] ?? false)) {
                $label['diameter'] = 12;
            }
            $label['height'] += isset($label['elevation']) ? 16 : 0;
            [$label['anchorX'], $label['anchorY']] = match ($label['side'] ?? 'right') {
                'left' => [$width + ($label['gap'] ?? 10), intdiv($label['height'], 2)],
                'below' => [intdiv($width, 2), -($label['gap'] ?? 27)],
                default => [-10, intdiv($label['height'], 2)],
            };
        }

        return $label;
    }

    public function journeys(Request $request, string $layer): JsonResponse
    {
        ['fog' => $fog, 'cycles' => $cycles] = $this->authorizeLayer($request, $layer);
        $catalog = File::get(resource_path('maps/maddraxiversum/journeys.json'));
        if ($layer === 'welt') {
            $data = json_decode($catalog, true, flags: JSON_THROW_ON_ERROR);
            unset($data['fogDescriptions']);
            foreach ($data['books'] as &$book) {
                unset($book['region']);
            }
            unset($book);
            foreach ($data['legs'] as &$leg) {
                unset($leg['fogText']);
            }
            unset($leg);
        } else {
            $digest = hash('sha256', $catalog.$fog->fingerprint());
            $data = Cache::remember(
                'maddraxiversum.journeys.fog.v6.'.$digest,
                now()->addWeek(),
                fn (): array => $this->visibleJourneys($catalog, $fog),
            );
        }

        // Nur der geometrische Zuschnitt wird geteilt. Auch namenlose Teilstücke
        // und die Weltansicht unterliegen der persönlichen Zyklusfreischaltung.
        foreach ($data['cycles'] as $index => $cycle) {
            $data['cycles'][$index]['available'] = $cycle['available'] && in_array($index + 1, $cycles, true);
        }
        foreach (['books', 'legs'] as $group) {
            $data[$group] = array_values(array_filter($data[$group],
                static fn (array $item): bool => in_array($item['cycle'], $cycles, true)));
        }

        return response()->json($data, 200, ['Cache-Control' => 'private, no-store']);
    }

    private function visibleJourneys(string $catalog, MaddraxiversumFog $fog): array
    {
        $data = json_decode($catalog, true, flags: JSON_THROW_ON_ERROR);
        $books = [];
        foreach ($data['books'] as $book) {
            // Für Romane ohne Bodenposition lässt sich keine Freigabe feststellen.
            if (! isset($book['point']) || ! $fog->allows($book['region'] ?? 'world') || ! $fog->contains(...$book['point'])) {
                continue;
            }

            unset($book['region']);
            $books[] = $this->journeyText($book, $data['fogDescriptions'][$book['number']] ?? [], $fog);
        }
        $visible = array_column($books, 'number');
        $legs = [];
        foreach ($data['legs'] as $leg) {
            foreach ($fog->visiblePaths($leg['path']) as $path) {
                if ($path === $leg['path'] && in_array($leg['book'], $visible, true)) {
                    $replacement = $leg['fogText'] ?? [];
                    unset($leg['fogText']);
                    $legs[] = $this->journeyText($leg, $replacement, $fog);
                } else {
                    // Auch Titel und Reiseberichte können das verdeckte Ziel verraten.
                    // Die Strichelung für Schätzungen gilt auch am Nebelrand.
                    $legs[] = ['path' => $path] + array_intersect_key($leg, [
                        'cycle' => true, 'who' => true, 'mode' => true, 'estimated' => true,
                    ]);
                }
            }
        }

        return ['cycles' => $data['cycles'], 'books' => $books, 'legs' => $legs];
    }

    // Auch ein vollständig sichtbarer Weg kann im Text auf einen gesperrten Ort verweisen.
    private function journeyText(array $entry, array $replacement, MaddraxiversumFog $fog): array
    {
        $requires = $replacement['requires'] ?? [];
        unset($replacement['requires']);

        return $requires && array_all($requires, $fog->allows(...))
            ? $entry : array_replace($entry, $replacement);
    }

    public function tile(Request $request, string $layer, int $z, int $x, int $y): Response
    {
        $fog = $this->authorizeLayer($request, $layer)['fog'];
        abort_if($z > self::MAX_ZOOM || $x >= (1 << $z) || $y >= (1 << $z), 404);

        $headers = ['Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store'];
        if ($z <= self::WORLD_ZOOM) {
            $path = resource_path("maps/maddraxiversum/{$z}/{$x}/{$y}.png");
            abort_unless(is_file($path), 404);

            if ($layer === 'welt') {
                return response()->file($path, $headers)->setPrivate();
            }

            $source = File::get($path);
            $digest = hash('sha256', $fog->fingerprint().$source);
            $png = Cache::remember(
                "maddraxiversum.tiles.fog.v1.{$z}.{$x}.{$y}.{$digest}",
                now()->addWeek(),
                static function () use ($fog, $source, $z, $x, $y): string {
                    $tile = imagecreatefromstring($source) ?: abort(500);
                    $fog->apply($tile, $z, $x, $y);
                    // Der Datenbank-Cache speichert Text. PNG-Binärdaten sind kein gültiges UTF-8.
                    ob_start();
                    try {
                        abort_unless(imagepng($tile), 500);

                        return base64_encode(ob_get_contents());
                    } finally {
                        ob_end_clean();
                    }
                },
            );

            return response()->stream(static function () use ($png): void {
                echo base64_decode($png);
            }, 200, $headers);
        }

        $tile = $this->detailTile($z, $x, $y);
        if ($layer === 'ittalya') {
            $fog->apply($tile, $z, $x, $y);
        }

        return response()->stream(static fn () => imagepng($tile), 200, $headers);
    }

    private function detailTile(int $z, int $x, int $y): GdImage
    {
        $tile = null;
        // Auf offener See genügt die Tiefenkarte. Die übrigen Meere ergänzen
        // Lücken zwischen den bereits ausgearbeiteten Ozeanen.
        for ($level = min($z, self::SEA_ZOOM); $level <= $z; $level++) {
            $scale = 1 << ($z - $level);
            if ($level < $z || $level <= self::SEA_ZOOM) {
                $tile = $this->overlayBlock($tile, 'randmeere', $level, $x, $y, $scale);
            }
            $tile = $this->overlayBlock($tile, 'midaa', $level, $x, $y, $scale);
            $tile = $this->overlayBlock($tile, 'pazifa', $level, $x, $y, $scale);
            $tile = $this->overlayBlock($tile, 'nordmeer', $level, $x, $y, $scale);
            // Am Übergang zur Nordsee die modellierten Inseln wie Doggarland erhalten.
            $tile = $this->overlayBlock($tile, 'alanta', $level, $x, $y, $scale);
            // Ein gemeinsames Relief für das Becken und alle Anrainer. Die
            // persönlichen Grenzen werden erst in der Zielauflösung maskiert.
            $tile = $this->overlayBlock($tile, 'kratersee', $level, $x, $y, $scale);
            $tile = $this->overlayBlock($tile, 'magadan', $level, $x, $y, $scale);
            $tile = $this->overlayBlock($tile, 'tjumen', $level, $x, $y, $scale);
            $tile = $this->overlayBlock($tile, 'komi', $level, $x, $y, $scale);
            $tile = $this->overlayBlock($tile, 'perm', $level, $x, $y, $scale);
            $tile = $this->overlayBlock($tile, 'poolen', $level, $x, $y, $scale);
            $tile = $this->overlayBlock($tile, 'swerdlowsk', $level, $x, $y, $scale);
            if ($level === self::SEA_ZOOM && $level < $z && $tile !== null) {
                // Die hochskalierte Tiefenkarte muss ihre korrigierten Blockränder behalten.
                $tile = $this->overlayBlock($tile, 'uebergaenge', $level, $x, $y, $scale);
            }
        }
        // Der New Yorker Kartenausschnitt reicht bis Perth Amboy. Die neuere
        // Küste von New Jersey spart das New Yorker Gebiet in der Bucht aus.
        foreach (['new-york', 'new-jersey', 'sylvaania', 'district-of-columbia', 'thul-izela', 'sveedi', 'britana', 'fraace', 'beljeq', 'doyzland', 'suizza', 'ittalya'] as $region) {
            $tile = $this->overlayBlock($tile, $region, $z, $x, $y);
        }

        // Ab Z10 sparen die Detailblöcke bestehendes Land über ihren Alphakanal aus.
        // Sie ersetzen auch Küstenwasser in einer Länderkarte, etwa vor Rooma.
        if ($z > self::SEA_ZOOM) {
            $tile = $this->overlayBlock($tile, 'randmeere', $z, $x, $y);
        }

        // Die zusammenhängenden Küsten enthalten auch das freie Wasser der
        // Chesapeake Bay und der Lagunen von Floydaa. Erst danach folgt der Nebel.
        $tile = $this->overlayBlock($tile, 'maryland', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'virginia', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'tennessee', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'north-carolina', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'south-carolina', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'georgia', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'texx', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'arkansas', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'new-mexico', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'oklahoma', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'nordwest-territorien', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'tschukotka', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'alaska', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'yukon', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'britisch-kolumbien', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'washington', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'oregon', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'calfoonien', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'nevada', $z, $x, $y);
        $tile = $this->overlayBlock($tile, 'arizona', $z, $x, $y);

        $tile = $this->overlayBlock($tile, 'floydaa', $z, $x, $y) ?? abort(404);

        // Nur vorhandenes Gelände angleichen. Der Nebel wird anschließend auf
        // das fertige Bild angewendet, auch bei nur einseitiger Freischaltung.
        return $this->overlayBlock($tile, 'uebergaenge', $z, $x, $y) ?? $tile;
    }

    private function overlayBlock(?GdImage $tile, string $region, int $level, int $x, int $y, int $scale = 1): ?GdImage
    {
        // Ein Block enthält 4 × 4 XYZ-Kacheln der Quellstufe.
        $span = 4 * $scale;
        $column = intdiv($x, $span);
        $row = intdiv($y, $span);
        $path = resource_path("maps/maddraxiversum/{$region}/{$level}/{$column}/{$row}.webp");
        if (! is_file($path)) {
            return $tile;
        }

        $block = imagecreatefromwebp($path) ?: abort(500);
        $size = intdiv(256, $scale);
        $left = ($x % $span) * $size;
        $top = ($y % $span) * $size;
        if ($tile === null) {
            $tile = imagecreatetruecolor(256, 256);
            imagesavealpha($tile, true);
            imagealphablending($tile, false);
        }
        if ($scale > 1) {
            $crop = imagecrop($block, ['x' => $left, 'y' => $top, 'width' => $size, 'height' => $size]) ?: abort(500);
            $block = imagescale($crop, 256, 256, IMG_BILINEAR_FIXED) ?: abort(500);
            $left = $top = 0;
        }
        imagecopy($tile, $block, 0, 0, $left, $top, 256, 256);
        imagealphablending($tile, true);

        return $tile;
    }

    public function getCities(Request $request, MaddraxikonApiClient $wiki): JsonResponse
    {
        $context = $this->mapContext($request);
        abort_if($context['fog'] === null, 403);
        $places = new MaddraxiversumPlaces($context['fog']);

        $cities = [];
        foreach ($wiki->mapCities() as $name => $city) {
            $point = $city['printouts']['Koordinaten'][0] ?? null;
            if (! is_numeric($point['lat'] ?? null) || ! is_numeric($point['lon'] ?? null)) {
                continue;
            }

            $city['visibleWithFog'] = $places->revealsCity($name, (float) $point['lat'], (float) $point['lon']);
            if ($city['visibleWithFog'] || $context['canRevealWorld']) {
                $cities[$name] = $city;
            }
        }

        return response()->json(['query' => ['results' => $cities]], 200, ['Cache-Control' => 'private, no-store']);
    }

    public function startMission(Request $request)
    {
        $user = Auth::user();

        // Prüfen, ob bereits eine aktive Mission existiert
        if (Mission::where('user_id', $user->id)->where('completed', false)->exists()) {
            return response()->json(['error' => 'Du hast bereits eine laufende Mission.'], 400);
        }

        $missionData = $request->validate([
            'name' => 'required|string',
            'origin' => 'required|string',
            'destination' => 'required|string',
            'travel_duration' => 'required|integer',
            'mission_duration' => 'required|integer',
        ]);

        $startedAt = Carbon::now();
        $arrivalAt = $startedAt->copy()->addSeconds($missionData['travel_duration']);
        $missionEndsAt = $arrivalAt->copy()->addSeconds($missionData['mission_duration'] + $missionData['travel_duration']);

        Mission::create([
            'user_id' => $user->id,
            'name' => $missionData['name'],
            'origin' => $missionData['origin'],
            'destination' => $missionData['destination'],
            'travel_duration' => $missionData['travel_duration'],
            'mission_duration' => $missionData['mission_duration'],
            'started_at' => $startedAt,
            'arrival_at' => $arrivalAt,
            'mission_ends_at' => $missionEndsAt,
        ]);

        return response()->json([
            'message' => 'Mission gestartet!',
            'arrival_at' => $arrivalAt,
            'mission_ends_at' => $missionEndsAt,
        ]);
    }

    public function checkMissionStatus(Request $request)
    {
        return response()->json(['status' => app(MissionCompletionService::class)->status(Auth::user())]);
    }

    public function getMissionStatus(Request $request)
    {
        try {
            /** @var User $user */
            $user = Auth::user();

            $mission = Mission::where('user_id', $user->id)
                ->where('completed', false)
                ->first();

            if (! $mission) {
                return response()->json(['status' => 'none']);
            }

            $now = Carbon::now();
            $totalDuration = $mission->travel_duration + $mission->mission_duration + $mission->travel_duration;
            $expectedEndTime = $mission->started_at->copy()->addSeconds($totalDuration);

            // Berechne die aktuelle Position des Gleiters
            $elapsedSeconds = $now->diffInSeconds($mission->started_at);
            $currentPosition = 'traveling';
            $currentLocation = $mission->origin;

            if ($elapsedSeconds < $mission->travel_duration) {
                // Auf dem Hinflug
                $currentLocation = $mission->origin;
            } elseif ($elapsedSeconds < ($mission->travel_duration + $mission->mission_duration)) {
                // Am Zielort
                $currentLocation = $mission->destination;
                $currentPosition = 'in_mission';
            } elseif ($elapsedSeconds < $totalDuration) {
                // Auf dem Rückflug
                $currentLocation = $mission->destination;
            } else {
                // Mission beendet
                $currentLocation = $mission->origin;
                $currentPosition = 'completed';
            }

            return response()->json([
                'status' => $currentPosition,
                'current_location' => $currentLocation,
                'mission' => [
                    'name' => $mission->name,
                    'origin' => $mission->origin,
                    'destination' => $mission->destination,
                    'travel_duration' => $mission->travel_duration,
                    'mission_duration' => $mission->mission_duration,
                    'started_at' => $mission->started_at,
                    'arrival_at' => $mission->arrival_at,
                    'mission_ends_at' => $mission->mission_ends_at,
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('Fehler bei der Status-Abfrage:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Ein interner Fehler ist aufgetreten'], 500);
        }
    }
}
