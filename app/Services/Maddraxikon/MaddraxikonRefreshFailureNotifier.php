<?php

namespace App\Services\Maddraxikon;

use App\Mail\MaddraxikonRefreshFailed;
use App\Services\ErrorReporting\ErrorReportRecipientResolver;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class MaddraxikonRefreshFailureNotifier
{
    public function __construct(
        private readonly ErrorReportRecipientResolver $recipients,
    ) {}

    /**
     * @param  array<string, string>  $failures  Fehlermeldung je Serienname
     * @param  list<string>  $updatedSeries
     */
    public function notify(array $failures, array $updatedSeries): void
    {
        try {
            $emails = $this->recipients->resolve();

            if ($emails === []) {
                Log::error('Fehlgeschlagener Romandaten-Refresh kann nicht gemeldet werden: Kein aktiver Admin gefunden.');
            }

            foreach ($emails as $email) {
                Mail::to($email)->queue(new MaddraxikonRefreshFailed($failures, $updatedSeries));
            }
        } catch (\Throwable $exception) {
            // Die Meldung darf das Ergebnis des Abrufs nicht überdecken.
            report($exception);
        }
    }
}
