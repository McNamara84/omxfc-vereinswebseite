<?php

namespace App\Services\WebsiteFeedback;

use App\Data\WebsiteFeedback\WebsiteFeedbackData;
use App\Mail\WebsiteFeedbackReceived;
use Illuminate\Support\Facades\Mail;
use Throwable;

class FeedbackDeliveryService
{
    /**
     * @param  array<int, string>  $recipientEmails
     * @return bool True if at least one mail was queued and retrying could send duplicates.
     */
    public function queue(WebsiteFeedbackData $feedback, array $recipientEmails): bool
    {
        $queued = false;
        foreach ($recipientEmails as $email) {
            try {
                Mail::to($email)->queue(new WebsiteFeedbackReceived($feedback));
                $queued = true;
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $queued;
    }
}
