<?php

namespace App\Services\Maddraxikon;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Throwable;

final class MaddraxikonMonitoring
{
    public const string SCHEDULER_HEARTBEAT_CACHE_KEY = 'maddraxikon:monitoring:scheduler-heartbeat';

    private const string ACCESS_SYNC_CACHE_KEY = 'maddraxikon:monitoring:access-sync';

    public function recordSchedulerHeartbeat(): CarbonImmutable
    {
        $recordedAt = CarbonImmutable::now('UTC');

        Cache::forever(
            self::SCHEDULER_HEARTBEAT_CACHE_KEY,
            $recordedAt->toIso8601String(),
        );

        return $recordedAt;
    }

    public function schedulerHeartbeat(): ?CarbonImmutable
    {
        return $this->recordedAt(self::SCHEDULER_HEARTBEAT_CACHE_KEY);
    }

    /** Ein Lauf gilt als erfolgreich, wenn er alle Konten erreicht hat. Einzelne Fehler stehen am Konto. */
    public function recordAccessSync(): void
    {
        Cache::forever(self::ACCESS_SYNC_CACHE_KEY, CarbonImmutable::now('UTC')->toIso8601String());
    }

    public function lastAccessSync(): ?CarbonImmutable
    {
        return $this->recordedAt(self::ACCESS_SYNC_CACHE_KEY);
    }

    private function recordedAt(string $cacheKey): ?CarbonImmutable
    {
        $value = Cache::get($cacheKey);

        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value)->utc();
        } catch (Throwable) {
            return null;
        }
    }
}
