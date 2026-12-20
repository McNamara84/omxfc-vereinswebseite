<?php

namespace App\Services\WebsiteFeedback;

use App\Models\User;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;

class FeedbackSubmissionThrottle
{
    // Jede erfolgreiche Reservierung belegt einen Platz für eine Stunde.
    // Bei Fehlern kann nur der Besitzer genau diesen Platz wieder freigeben.
    public function reserve(User $user): ?Lock
    {
        $limit = max(1, (int) config('feedback.rate_limit_per_hour', 5));
        for ($slot = 0; $slot < $limit; $slot++) {
            $reservation = Cache::lock($this->key($user).':'.$slot, 3600);
            if ($reservation->get()) {
                return $reservation;
            }
        }

        return null;
    }

    public function key(User $user): string
    {
        return 'website-feedback:user:'.$user->getKey();
    }
}
