<?php

namespace App\Services;

use App\Jobs\GeocodeUser;
use App\Models\Team;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class MemberMapCacheService
{
    private const string CACHE_VERSION = 'v2';

    public function getMemberMapData(Team $team): array
    {
        $cacheKey = $this->cacheKey($team);
        $cachedData = Cache::get($cacheKey);

        if ($cachedData !== null) {
            return $cachedData;
        }

        $members = $team->activeUsers()
            ->as('pivot')
            ->select('users.id', 'users.name', 'users.alias', 'users.vorname', 'users.nachname', 'users.plz', 'users.land', 'users.stadt', 'users.lat', 'users.lon')
            ->withPivot('role')
            ->get();

        $memberData = [];
        $totalLat = 0;
        $totalLon = 0;
        $memberCount = 0;
        $geocodingAvailable = true;

        foreach ($members as $member) {
            if (! empty($member->plz)) {
                if ($geocodingAvailable && (is_null($member->lat) || is_null($member->lon))) {
                    try {
                        GeocodeUser::dispatchSync($member);
                        $member->refresh();
                    } catch (ConnectionException) {
                        $geocodingAvailable = false;
                        Log::notice('Geokodierung nicht erreichbar. Die Mitgliederkarte zeigt nur bekannte Koordinaten.');
                    }
                }

                if (! is_null($member->lat) && ! is_null($member->lon)) {
                    $totalLat += $member->lat;
                    $totalLon += $member->lon;
                    $memberCount++;

                    $jitter = $this->addJitter($member->lat, $member->lon);

                    $memberData[] = [
                        'name' => $member->nicknameOrName(),
                        'city' => $member->stadt,
                        'role' => $member->pivot->role,
                        'lat' => $jitter['lat'],
                        'lon' => $jitter['lon'],
                        'profile_url' => route('profile.view', $member->id),
                    ];
                }
            }
        }

        $centerLat = $memberCount > 0 ? $totalLat / $memberCount : 51.1657;
        $centerLon = $memberCount > 0 ? $totalLon / $memberCount : 10.4515;

        $data = [
            'memberData' => $memberData,
            'centerLat' => $centerLat,
            'centerLon' => $centerLon,
        ];

        Cache::put($cacheKey, $data, $geocodingAvailable ? now()->addDay() : now()->addMinutes(2));

        return $data;
    }

    public function refresh(Team $team): array
    {
        $this->invalidate($team);

        return $this->getMemberMapData($team);
    }

    public function invalidate(Team $team): void
    {
        Cache::forget($this->cacheKey($team));
    }

    private function cacheKey(Team $team): string
    {
        return 'member_map_data_'.self::CACHE_VERSION."_team_{$team->id}";
    }

    private function addJitter($lat, $lon): array
    {
        $latJitter = (mt_rand(-50, 50) / 10000);
        $lonJitter = (mt_rand(-50, 50) / 10000);

        return [
            'lat' => $lat + $latJitter,
            'lon' => $lon + $lonJitter,
        ];
    }
}
