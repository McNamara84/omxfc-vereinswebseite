<?php

namespace App\Http\Controllers;

use App\Data\WebsiteFeedback\WebsiteFeedbackData;
use App\Enums\Role;
use App\Enums\WebsiteFeedbackCategory;
use App\Models\Mission;
use App\Models\User;
use App\Services\Maddraxikon\MaddraxikonApiClient;
use App\Services\MaddraxiversumBaxxService;
use App\Services\MissionCompletionService;
use App\Services\TeamPointService;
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
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class MaddraxiversumController extends Controller
{
    private const int MAX_ZOOM = 12;

    private const int WORLD_ZOOM = 6;

    public function __construct(
        private readonly TeamPointService $teamPointService,
        private readonly MaddraxiversumBaxxService $maddraxiversumBaxxService,
        private readonly MapFeedbackLink $feedbackLink,
    ) {}

    private function canViewMap(User $user): bool
    {
        return $user->hasRole(Role::Ehrenmitglied) || $user->hasUnlockedReward('maddraxiversum');
    }

    public function index(Request $request, MaddraxiversumPlaces $places): View
    {
        /** @var User $user */
        $user = $request->user();
        $review = $this->feedbackLink->position($request);
        $showMap = $review !== null || $this->canViewMap($user);
        $canRevealWorld = $review === null ? $user->hasRole(Role::Admin) : ! $review['fog'];

        return view('maddraxiversum.index', [
            'showMap' => $showMap,
            'review' => $review,
            'reviewQuery' => $review === null ? '' : '?'.http_build_query(['review' => $request->query('review')]),
            'places' => $showMap ? $places->catalog($canRevealWorld) : [],
            'maxZoom' => self::MAX_ZOOM,
            'worldZoom' => self::WORLD_ZOOM,
            'canRevealWorld' => $canRevealWorld,
            'userPoints' => $this->teamPointService->getUserPoints($user),
            'rewardConfiguration' => $this->maddraxiversumBaxxService->getMemberConfiguration(),
        ]);
    }

    public function feedback(
        Request $request,
        FeedbackRecipientResolver $recipients,
        FeedbackSubmissionThrottle $throttle,
        FeedbackDeliveryService $delivery,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();
        abort_unless($this->canViewMap($user), 403);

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

        $failure = ['message' => 'Dein Vorschlag konnte nicht gesendet werden. Bitte versuche es später erneut.'];
        try {
            $emails = $recipients->resolve();
            if ($emails === []) {
                $reservation->release();

                return response()->json($failure, 503);
            }
            $delivery->queue($feedback, $emails);
        } catch (Throwable $exception) {
            $reservation->release();
            report($exception);

            return response()->json($failure, 503);
        }

        return response()->json(['sent' => true]);
    }

    private function authorizeLayer(Request $request, string $layer): void
    {
        $review = $this->feedbackLink->position($request);
        if ($review !== null) {
            abort_unless($layer === ($review['fog'] ? 'ittalya' : 'welt'), 403);

            return;
        }

        $user = $request->user();
        abort_unless($this->canViewMap($user), 403);
        abort_if($layer === 'welt' && ! $user->hasRole(Role::Admin), 403);
    }

    public function labels(Request $request, MaddraxiversumFog $fog, string $layer): JsonResponse
    {
        $this->authorizeLayer($request, $layer);

        $catalog = File::get(resource_path('maps/maddraxiversum/labels.json'));
        if ($layer === 'welt') {
            $levels = $this->labelLevels($catalog);
        } else {
            // Nur die gefilterten Daten teilen. Bei Regeländerungen die Schlüsselversion erhöhen.
            $digest = hash('sha256', $catalog.$fog->fingerprint());
            $levels = Cache::remember(
                'maddraxiversum.labels.fog.v3.'.MaddraxiversumFog::LABEL_MARGIN.'.'.$digest,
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

    public function journeys(Request $request, MaddraxiversumFog $fog, string $layer): JsonResponse
    {
        $this->authorizeLayer($request, $layer);
        $catalog = File::get(resource_path('maps/maddraxiversum/journeys.json'));
        if ($layer === 'welt') {
            $data = json_decode($catalog, true, flags: JSON_THROW_ON_ERROR);
            unset($data['fogDescriptions']);
        } else {
            $digest = hash('sha256', $catalog.$fog->fingerprint());
            $data = Cache::remember(
                'maddraxiversum.journeys.fog.v3.'.$digest,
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
            if (isset($book['point']) && $fog->contains(...$book['point'])) {
                // Auch am sichtbaren Schauplatz kann der Bericht verdeckte Reiseziele nennen.
                $books[] = array_replace($book, $data['fogDescriptions'][$book['number']] ?? []);
            }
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

    public function tile(Request $request, MaddraxiversumFog $fog, string $layer, int $z, int $x, int $y): Response
    {
        $this->authorizeLayer($request, $layer);
        abort_if($z > self::MAX_ZOOM || $x >= (1 << $z) || $y >= (1 << $z), 404);

        $headers = ['Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store'];
        if ($z <= self::WORLD_ZOOM) {
            $path = resource_path("maps/maddraxiversum/{$z}/{$x}/{$y}.png");
            abort_unless(is_file($path), 404);

            if ($layer === 'welt') {
                return response()->file($path, $headers)->setPrivate();
            }

            $tile = imagecreatefrompng($path);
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
        // Je 4 × 4 Kacheln teilen sich eine Datei. Die transparenten Ränder
        // blenden benachbarte Regionen ineinander über.
        $column = intdiv($x, 4);
        $row = intdiv($y, 4);
        $tile = null;
        foreach (['britana', 'fraace', 'beljeq', 'doyzland', 'suizza', 'ittalya'] as $region) {
            $path = resource_path("maps/maddraxiversum/{$region}/{$z}/{$column}/{$row}.webp");
            if (! is_file($path)) {
                continue;
            }

            if ($tile === null) {
                $tile = imagecreatetruecolor(256, 256);
                imagesavealpha($tile, true);
                imagealphablending($tile, false);
            }
            $block = imagecreatefromwebp($path);
            imagecopy($tile, $block, 0, 0, ($x % 4) * 256, ($y % 4) * 256, 256, 256);
            imagealphablending($tile, true);
        }

        abort_if($tile === null, 404);

        return $tile;
    }

    public function getCities(Request $request, MaddraxiversumFog $fog, MaddraxikonApiClient $wiki): JsonResponse
    {
        $user = $request->user();
        $review = $this->feedbackLink->position($request);
        abort_unless($review !== null || $this->canViewMap($user), 403);
        $canRevealWorld = $review === null ? $user->hasRole(Role::Admin) : ! $review['fog'];

        $cities = [];
        foreach ($wiki->mapCities() as $name => $city) {
            $point = $city['printouts']['Koordinaten'][0] ?? null;
            if (! is_numeric($point['lat'] ?? null) || ! is_numeric($point['lon'] ?? null)) {
                continue;
            }

            $city['visibleWithFog'] = $fog->contains((float) $point['lat'], (float) $point['lon']);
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
