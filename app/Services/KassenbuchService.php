<?php

namespace App\Services;

use App\Enums\KassenbuchEntryType;
use App\Models\KassenbuchEntry;
use App\Models\Kassenstand;
use App\Models\Team;
use App\Models\User;
use App\Support\Euro;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class KassenbuchService
{
    public function getOrCreateKassenstand(Team $team): Kassenstand
    {
        try {
            return Kassenstand::firstOrCreate(
                ['team_id' => $team->id],
                ['betrag' => 0.00, 'letzte_aktualisierung' => now()]
            );
        } catch (UniqueConstraintViolationException) {
            return Kassenstand::where('team_id', $team->id)->firstOrFail();
        }
    }

    /**
     * Eintrag anlegen und den Kassenstand in derselben Transaktion fortschreiben.
     *
     * Der Betrag kommt immer positiv herein, Ausgaben werden negativ gespeichert.
     */
    public function book(Team $team, User $actor, KassenbuchEntryType $type, int $amountCents, string $description, CarbonInterface $date): KassenbuchEntry
    {
        $amount = Euro::decimal($type === KassenbuchEntryType::Ausgabe ? -$amountCents : $amountCents);

        return DB::transaction(function () use ($team, $actor, $type, $amount, $description, $date): KassenbuchEntry {
            $entry = KassenbuchEntry::create([
                'team_id' => $team->id,
                'created_by' => $actor->id,
                'buchungsdatum' => $date,
                'betrag' => $amount,
                'beschreibung' => $description,
                'typ' => $type,
            ]);

            $kassenstand = Kassenstand::where('team_id', $team->id)->lockForUpdate()->first()
                ?? $this->getOrCreateKassenstand($team);
            $kassenstand->increment('betrag', $amount);
            $kassenstand->update(['letzte_aktualisierung' => now()]);

            return $entry;
        });
    }

    public function checkRenewalWarning(User $user): bool
    {
        if (! $user->bezahlt_bis) {
            return false;
        }

        $today = Carbon::now();
        $expiryDate = $user->bezahlt_bis instanceof Carbon
            ? $user->bezahlt_bis
            : Carbon::parse((string) $user->bezahlt_bis);
        $daysUntilExpiry = $today->diffInDays($expiryDate, false);

        return $daysUntilExpiry > 0 && $daysUntilExpiry <= 30;
    }
}
