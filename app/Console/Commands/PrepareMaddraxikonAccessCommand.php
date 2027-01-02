<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\SyncMaddraxikonAccess;
use App\Models\MaddraxikonAccountLink;
use App\Models\User;
use App\Services\Maddraxikon\AccountEligibility;
use App\Services\Maddraxikon\MaddraxikonAccess;
use Illuminate\Console\Command;

final class PrepareMaddraxikonAccessCommand extends Command
{
    #[\Override]
    protected $signature = 'maddraxikon:prepare-access
        {--dry-run : Nur anzeigen, wie viele Mitglieder den Startmonat bekämen}';

    #[\Override]
    protected $description = 'Gibt allen bereits verknüpften aktiven Mitgliedern einmalig den kostenlosen Startmonat.';

    public function handle(MaddraxikonAccess $access, AccountEligibility $eligibility): int
    {
        $members = MaddraxikonAccountLink::query()
            ->active()
            ->where('wiki_key', (string) config('maddraxikon.wiki_key'))
            ->whereHas('user', fn ($query) => $query->whereNull('maddraxikon_start_month_at'))
            ->with('user')
            ->get()
            ->pluck('user')
            ->filter(fn (User $user): bool => $eligibility->isEligible($user));

        if ((bool) $this->option('dry-run')) {
            $this->info('Mitglieder ohne Startmonat: '.$members->count());

            return self::SUCCESS;
        }

        $granted = $members->filter(fn (User $user): bool => $access->grantStartMonth($user))->count();
        $this->info('Vergebene Startmonate: '.$granted);
        SyncMaddraxikonAccess::request();

        return self::SUCCESS;
    }
}
