<?php

namespace App\Console\Commands;

use App\Enums\UploadImageType;
use App\Exceptions\UploadImageException;
use App\Models\BookOffer;
use App\Models\Fanfiction;
use App\Models\Team;
use App\Models\User;
use App\Services\Images\UploadImageVariants;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Ergänzt fehlende Fassungen bereits hochgeladener Bilder.
 *
 * Läuft bei jedem Deployment. Vollständige Bilder bleiben unberührt, und ein
 * defektes Bild hält die übrigen nicht auf.
 */
class CreateUploadImageVariants extends Command
{
    #[\Override]
    protected $signature = 'images:create-variants {--dry-run : Nur zählen, nichts schreiben}';

    #[\Override]
    protected $description = 'Erzeugt fehlende verkleinerte Fassungen hochgeladener Bilder';

    private int $created;

    private int $complete;

    private int $skipped;

    private int $failed;

    public function handle(UploadImageVariants $variants): int
    {
        $this->created = $this->complete = $this->skipped = $this->failed = 0;

        User::query()->whereNotNull('profile_photo_path')->lazyById(100)->each(
            fn (User $user) => $this->process($variants, "Profilfoto {$user->id}", $user->profilePhotoStorageDisk(), (string) $user->profile_photo_path, UploadImageType::ProfilePhoto),
        );
        Team::query()->whereNotNull('logo_path')->lazyById(100)->each(
            fn (Team $team) => $this->process($variants, "AG-Logo {$team->id}", 'public', (string) $team->logo_path, UploadImageType::TeamLogo),
        );
        Fanfiction::query()->whereNotNull('photos')->lazyById(100)->each(function (Fanfiction $fanfiction) use ($variants): void {
            foreach ($fanfiction->photos as $path) {
                $this->process($variants, "Fanfiction {$fanfiction->id}", 'public', $path, UploadImageType::Fanfiction);
            }

            // Der gespeicherte Text zeigt sonst weiter auf das Original, auch wenn
            // ein früherer Lauf nach dem Erzeugen der Fassungen abgebrochen ist.
            if (! $this->option('dry-run')) {
                $fanfiction->forgetFormattedContent();
            }
        });

        // Alle Angebote eines Stapels teilen sich dieselben Fotos.
        $offerPhotos = [];
        BookOffer::query()->whereNotNull('photos')->lazyById(100)->each(function (BookOffer $offer) use ($variants, &$offerPhotos): void {
            foreach ($offer->photos as $path) {
                if (! isset($offerPhotos[$path])) {
                    $offerPhotos[$path] = true;
                    $this->process($variants, "Tauschangebot {$offer->id}", 'public', $path, UploadImageType::BookOffer);
                }
            }
        });

        $this->table(['Ergebnis', 'Anzahl'], [
            [$this->option('dry-run') ? 'zu erstellen' : 'erstellt', $this->created],
            ['vollständig', $this->complete],
            ['übersprungen', $this->skipped],
            ['fehlgeschlagen', $this->failed],
        ]);

        return $this->failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /** Die Ausgabe landet im Deployment-Protokoll und nennt deshalb keine Namen. */
    private function process(UploadImageVariants $variants, string $label, string $disk, string $path, UploadImageType $type): void
    {
        if ($path === '' || strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'svg' || ! Storage::disk($disk)->exists($path)) {
            $this->skipped++;
            $this->line("Übersprungen: {$label}: {$path}");

            return;
        }

        if ($variants->isComplete($disk, $path, $type)) {
            $this->complete++;

            return;
        }

        if ($this->option('dry-run')) {
            $this->created++;

            return;
        }

        try {
            $variants->create($disk, $path, $type);
            $this->created++;
        } catch (UploadImageException $exception) {
            $this->failed++;
            $cause = $exception->getPrevious()?->getMessage() ?? $exception->getMessage();
            $this->warn("Fehlgeschlagen: {$label}: {$path} ({$cause})");
        }
    }
}
