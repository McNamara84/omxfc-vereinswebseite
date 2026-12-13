<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Mission;
use App\Models\User;
use App\Services\MaddraxiversumBaxxService;
use App\Services\MissionCompletionService;
use App\Services\TeamPointService;
use App\Support\MaddraxiversumFog;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class MaddraxiversumController extends Controller
{
    private const int MAX_ZOOM = 6;

    public function __construct(
        private readonly TeamPointService $teamPointService,
        private readonly MaddraxiversumBaxxService $maddraxiversumBaxxService,
    ) {}

    private function canViewMap(User $user): bool
    {
        return $user->hasRole(Role::Ehrenmitglied) || $user->hasUnlockedReward('maddraxiversum');
    }

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        return view('maddraxiversum.index', [
            'showMap' => $this->canViewMap($user),
            'maxZoom' => self::MAX_ZOOM,
            'canRevealWorld' => $user->hasRole(Role::Admin),
            'userPoints' => $this->teamPointService->getUserPoints($user),
            'rewardConfiguration' => $this->maddraxiversumBaxxService->getMemberConfiguration(),
        ]);
    }

    public function tile(Request $request, MaddraxiversumFog $fog, string $layer, int $z, int $x, int $y): Response
    {
        $user = $request->user();
        abort_unless($this->canViewMap($user), 403);
        abort_if($layer === 'welt' && ! $user->hasRole(Role::Admin), 403);
        abort_if($z > self::MAX_ZOOM || $x >= (1 << $z) || $y >= (1 << $z), 404);

        $path = resource_path("maps/maddraxiversum/{$z}/{$x}/{$y}.png");
        abort_unless(is_file($path), 404);
        $headers = ['Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store'];

        if ($layer === 'welt') {
            return response()->file($path, $headers)->setPrivate();
        }

        $tile = imagecreatefrompng($path);
        $fog->apply($tile, $z, $x, $y);

        return response()->stream(static fn () => imagepng($tile), 200, $headers);
    }

    public function getCities(Request $request, MaddraxiversumFog $fog): JsonResponse
    {
        $user = $request->user();
        abort_unless($this->canViewMap($user), 403);
        $canRevealWorld = $user->hasRole(Role::Admin);

        $apiUrl = 'https://de.maddraxikon.com/api.php?action=ask&query=[[Kategorie:St%C3%A4dte%20in%20Amraka]]||[[Kategorie:St%C3%A4dte%20in%20Ausala]]||[[Kategorie:St%C3%A4dte%20in%20Euree]]||[[Kategorie:St%C3%A4dte%20in%20Meeraka]]||[[Kategorie:St%C3%A4dte%20in%20Aiaa]]||[[Kategorie:St%C3%A4dte%20in%20Afra]]||[[Kategorie:St%C3%A4dte%20in%20der%20Antakis]]|?Koordinaten|limit%3D400&format=json';

        $data = Http::get($apiUrl)->json();
        $cities = [];
        foreach ($data['query']['results'] ?? [] as $name => $city) {
            $point = $city['printouts']['Koordinaten'][0] ?? null;
            if (! is_numeric($point['lat'] ?? null) || ! is_numeric($point['lon'] ?? null)) {
                continue;
            }

            $city['inIttalya'] = $fog->contains((float) $point['lat'], (float) $point['lon']);
            if ($city['inIttalya'] || $canRevealWorld) {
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
