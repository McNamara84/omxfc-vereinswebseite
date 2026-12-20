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
use App\Support\MaddraxiversumFog;
use App\Support\MaddraxiversumPlaces;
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

    public function index(Request $request): Response
    {
        $user = $request->user();
        $review = $this->feedbackLink->position($request);
        $access = MaddraxiversumAccess::forUser($user);
        $showMap = $review !== null || $access->hasAccess;
        $canRevealWorld = $review === null ? $user->hasRole(Role::Admin) : ! $review['fog'];

        return response()->view('maddraxiversum.index', [
            'showMap' => $showMap,
            'review' => $review,
            'reviewQuery' => $review === null ? '' : '?'.http_build_query(['review' => $request->query('review')]),
            'places' => $showMap ? (new MaddraxiversumPlaces($access->fog()))->catalog($canRevealWorld) : [],
            'offers' => $review === null && $showMap ? $access->offers() : [],
            'baseReward' => $showMap ? null : Reward::active()->where('slug', MaddraxiversumAccess::BASE)->first(),
            'wallet' => $review === null ? $this->rewards->getWalletState($user) : null,
            'maxZoom' => self::MAX_ZOOM,
            'worldZoom' => self::WORLD_ZOOM,
            'seaZoom' => self::SEA_ZOOM,
            'canRevealWorld' => $canRevealWorld,
            'rewardConfiguration' => $this->maddraxiversumBaxxService->getMemberConfiguration(),
        ], 200, ['Cache-Control' => 'private, no-store']);
    }

    public function purchaseCountry(Request $request, string $country): JsonResponse
    {
        abort_if($request->has('review'), 403);
        $data = $request->validate(['cost' => ['required', 'integer', 'min:1']]);
        $reward = Reward::where('slug', MaddraxiversumAccess::slug($country))->firstOrFail();
        $user = $request->user();
        try {
            $purchase = $this->rewards->purchaseReward($user, $reward, (int) $data['cost']);
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => collect($exception->errors())->flatten()->first(),
                'offers' => MaddraxiversumAccess::forUser($user)->offers(),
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
        abort_unless(MaddraxiversumAccess::forUser($user)->hasAccess, 403);

        $data = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'zoom' => ['required', 'integer', 'between:0,'.self::MAX_ZOOM],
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
            pageUrl: $this->feedbackLink->url($position),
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

    private function authorizeLayer(Request $request, string $layer): MaddraxiversumFog
    {
        $review = $this->feedbackLink->position($request);
        $user = $request->user();
        $access = MaddraxiversumAccess::forUser($user);
        if ($review !== null) {
            abort_unless($layer === ($review['fog'] ? 'ittalya' : 'welt'), 403);
        } else {
            abort_unless($access->hasAccess, 403);
            abort_if($layer === 'welt' && ! $user->hasRole(Role::Admin), 403);
        }

        return $access->fog();
    }

    public function labels(Request $request, string $layer): JsonResponse
    {
        $fog = $this->authorizeLayer($request, $layer);
        $catalog = File::get(resource_path('maps/maddraxiversum/labels.json'));
        if ($layer === 'welt') {
            $levels = $this->labelLevels($catalog);
        } else {
            // Nur die gefilterten Daten teilen. Bei Regeländerungen die Schlüsselversion erhöhen.
            $digest = hash('sha256', $catalog.$fog->fingerprint());
            $levels = Cache::remember(
                'maddraxiversum.labels.fog.v4.'.MaddraxiversumFog::LABEL_MARGIN.'.'.$digest,
                now()->addWeek(),
                fn (): array => $this->labelLevels($catalog, $fog),
            );
        }

        return response()->json([
            'margin' => MaddraxiversumFog::LABEL_MARGIN,
            'levels' => $levels,
        ], 200, ['Cache-Control' => 'private, no-store']);
    }

    private function labelLevels(string $catalog, ?MaddraxiversumFog $fog = null): array
    {
        $levels = [];
        foreach (json_decode($catalog, true, flags: JSON_THROW_ON_ERROR) as $zoom => $labels) {
            foreach ($labels as $label) {
                if ($fog && isset($label['region']) && ! $fog->allows($label['region'])) {
                    continue;
                }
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
                    $candidate = $this->labelLayout(array_replace($label, $position));
                    if ($fog === null || $this->labelVisible($fog, $zoom, $candidate)) {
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
            $label['diameter'] = 12;
            $label['height'] += isset($label['elevation']) ? 16 : 0;
            [$label['anchorX'], $label['anchorY']] = match ($label['side'] ?? 'right') {
                'left' => [$width + 10, intdiv($label['height'], 2)],
                'below' => [intdiv($width, 2), -27],
                default => [-10, intdiv($label['height'], 2)],
            };
        }

        return $label;
    }

    public function journeys(Request $request, string $layer): JsonResponse
    {
        $fog = $this->authorizeLayer($request, $layer);
        $catalog = File::get(resource_path('maps/maddraxiversum/journeys.json'));
        if ($layer === 'welt') {
            $data = json_decode($catalog, true, flags: JSON_THROW_ON_ERROR);
            unset($data['fogDescriptions']);
            foreach ($data['books'] as &$book) {
                unset($book['region']);
            }
            unset($book);
        } else {
            $digest = hash('sha256', $catalog.$fog->fingerprint());
            $data = Cache::remember(
                'maddraxiversum.journeys.fog.v4.'.$digest,
                now()->addWeek(),
                fn (): array => $this->visibleJourneys($catalog, $fog),
            );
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

            // Ein sichtbarer Romanpunkt kann von Zielen in anderen Ländern erzählen.
            $replacement = $data['fogDescriptions'][$book['number']] ?? [];
            $requires = $replacement['requires'] ?? [];
            unset($book['region'], $replacement['requires']);
            $books[] = $requires && array_all($requires, $fog->allows(...))
                ? $book : array_replace($book, $replacement);
        }
        $visible = array_column($books, 'number');
        $legs = [];
        foreach ($data['legs'] as $leg) {
            foreach ($fog->visiblePaths($leg['path']) as $path) {
                if ($path === $leg['path'] && in_array($leg['book'], $visible, true)) {
                    $legs[] = $leg;
                } else {
                    // Auch Titel und Reiseberichte können das verdeckte Ziel verraten.
                    $legs[] = ['path' => $path, 'cycle' => $leg['cycle'], 'who' => $leg['who'], 'mode' => $leg['mode']];
                }
            }
        }

        return ['cycles' => $data['cycles'], 'books' => $books, 'legs' => $legs];
    }

    public function tile(Request $request, string $layer, int $z, int $x, int $y): Response
    {
        $fog = $this->authorizeLayer($request, $layer);
        abort_if($z > self::MAX_ZOOM || $x >= (1 << $z) || $y >= (1 << $z), 404);

        $headers = ['Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store'];
        if ($z <= self::WORLD_ZOOM) {
            $path = resource_path("maps/maddraxiversum/{$z}/{$x}/{$y}.png");
            abort_unless(is_file($path), 404);

            if ($layer === 'welt') {
                return response()->file($path, $headers)->setPrivate();
            }

            $tile = imagecreatefrompng($path) ?: abort(500);
        } else {
            $tile = $this->detailTile($z, $x, $y);
        }

        if ($layer === 'ittalya') {
            $fog->apply($tile, $z, $x, $y);
        }

        return response()->stream(static fn () => imagepng($tile), 200, $headers);
    }

    private function detailTile(int $z, int $x, int $y): GdImage
    {
        $tile = null;
        // Auf offener See gibt es nur die Tiefenkarte. Feinere Ebenen blenden
        // sich an ihren Rändern ein. Die vorhandenen Landkarten behalten Vorrang.
        for ($level = min($z, self::SEA_ZOOM); $level <= $z; $level++) {
            $tile = $this->overlayBlock($tile, 'alanta', $level, $x, $y, 1 << ($z - $level));
        }
        foreach (['sveedi', 'britana', 'fraace', 'beljeq', 'doyzland', 'suizza', 'ittalya'] as $region) {
            $tile = $this->overlayBlock($tile, $region, $z, $x, $y);
        }

        return $tile ?? abort(404);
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
        $user = $request->user();
        $review = $this->feedbackLink->position($request);
        $access = MaddraxiversumAccess::forUser($user);
        abort_unless($review !== null || $access->hasAccess, 403);
        $fog = $access->fog();
        $places = new MaddraxiversumPlaces($fog);
        $canRevealWorld = $review === null ? $user->hasRole(Role::Admin) : ! $review['fog'];

        $cities = [];
        foreach ($wiki->mapCities() as $name => $city) {
            $point = $city['printouts']['Koordinaten'][0] ?? null;
            if (! is_numeric($point['lat'] ?? null) || ! is_numeric($point['lon'] ?? null)) {
                continue;
            }

            $city['visibleWithFog'] = $places->revealsCity($name, (float) $point['lat'], (float) $point['lon']);
            if ($city['visibleWithFog'] || $canRevealWorld) {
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
