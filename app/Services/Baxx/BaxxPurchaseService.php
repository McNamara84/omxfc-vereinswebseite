<?php

namespace App\Services\Baxx;

use App\Enums\BaxxPurchaseStatus;
use App\Enums\KassenbuchEntryType;
use App\Models\BaxxPackage;
use App\Models\BaxxPurchase;
use App\Models\User;
use App\Services\KassenbuchService;
use App\Services\MembersTeamProvider;
use App\Services\RewardService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alle Statuswechsel eines Baxx-Kaufs.
 *
 * Jede Methode sperrt zuerst das Mitglied, dann den Kauf und zuletzt den
 * Kassenstand. Auch das Ausgeben von Baxx im RewardService beginnt mit dem Mitglied.
 */
class BaxxPurchaseService
{
    public function __construct(
        private readonly RewardService $rewardService,
        private readonly KassenbuchService $kassenbuchService,
        private readonly MembersTeamProvider $membersTeamProvider,
    ) {}

    /**
     * @throws ValidationException
     */
    public function start(User $user, int $packageId): BaxxPurchase
    {
        return DB::transaction(function () use ($user, $packageId): BaxxPurchase {
            $this->lockMember($user->id);

            if (BaxxPurchase::query()->whereBelongsTo($user)->pending()->exists()) {
                $this->reject('Du hast schon einen offenen Kauf.');
            }

            $package = BaxxPackage::query()->active()->find($packageId)
                ?? $this->reject('Dieses Paket gibt es nicht mehr. Bitte wähle ein anderes.');

            return BaxxPurchase::create([
                'user_id' => $user->id,
                'baxx' => $package->baxx,
                'price_cents' => $package->price_cents,
                'status' => BaxxPurchaseStatus::Open,
            ]);
        });
    }

    /**
     * Das Mitglied meldet, dass es den offenen Kauf bezahlt hat.
     *
     * @throws ValidationException
     */
    public function report(User $user): BaxxPurchase
    {
        return DB::transaction(function () use ($user): BaxxPurchase {
            $purchase = $this->lockOwnPending($user);

            if ($purchase?->status !== BaxxPurchaseStatus::Open) {
                $this->reject('Zu dieser Zahlung gibt es keinen offenen Kauf.');
            }

            $purchase->update(['status' => BaxxPurchaseStatus::Reported, 'reported_at' => now()]);

            return $purchase;
        });
    }

    /**
     * Das Mitglied storniert den eigenen Kauf, solange es keine Zahlung gemeldet hat.
     *
     * @throws ValidationException
     */
    public function cancelOwn(User $user): BaxxPurchase
    {
        return DB::transaction(function () use ($user): BaxxPurchase {
            $purchase = $this->lockOwnPending($user) ?? $this->reject('Du hast keinen offenen Kauf.');

            if ($purchase->status === BaxxPurchaseStatus::Reported) {
                $this->reject('Du hast die Zahlung schon gemeldet. Bitte wende dich an den Kassenwart.');
            }

            return $this->close($purchase, BaxxPurchaseStatus::Cancelled, $user);
        });
    }

    /**
     * Zahlung bestätigen: Baxx gutschreiben und Einnahme samt Gebühr buchen.
     *
     * @throws ValidationException
     */
    public function confirm(BaxxPurchase $purchase, User $actor, CarbonInterface $paidOn, int $feeCents = 0): BaxxPurchase
    {
        return DB::transaction(function () use ($purchase, $actor, $paidOn, $feeCents): BaxxPurchase {
            $purchase = $this->lockPending($purchase);

            if ($purchase->user_id === null) {
                $this->reject('Das Mitgliedskonto gibt es nicht mehr. Bitte storniere den Kauf.');
            }

            $purchase->update([
                'status' => BaxxPurchaseStatus::Confirmed,
                'fee_cents' => $feeCents,
                'paid_on' => $paidOn,
                'confirmed_at' => now(),
                'confirmed_by' => $actor->id,
            ]);

            $this->book($actor, KassenbuchEntryType::Einnahme, $purchase->price_cents, "Baxx-Kauf {$purchase->number} ({$purchase->baxx} Baxx)", $paidOn);

            if ($feeCents > 0) {
                $this->book($actor, KassenbuchEntryType::Ausgabe, $feeCents, "PayPal-Gebühr zu Baxx-Kauf {$purchase->number}", $paidOn);
            }

            return $purchase;
        });
    }

    /**
     * Die Verwaltung storniert einen Kauf, zu dem kein Geld eingegangen ist.
     *
     * @throws ValidationException
     */
    public function cancel(BaxxPurchase $purchase, User $actor): BaxxPurchase
    {
        return DB::transaction(fn (): BaxxPurchase => $this->close($this->lockPending($purchase), BaxxPurchaseStatus::Cancelled, $actor));
    }

    /**
     * Gutgeschriebene Baxx vollständig zurücknehmen und die Erstattung buchen.
     *
     * @throws ValidationException
     */
    public function refund(BaxxPurchase $purchase, User $actor): BaxxPurchase
    {
        return DB::transaction(function () use ($purchase, $actor): BaxxPurchase {
            $purchase = $this->lock($purchase);

            match ($purchase->status) {
                BaxxPurchaseStatus::Confirmed => null,
                BaxxPurchaseStatus::Open, BaxxPurchaseStatus::Reported => $this->reject('Dieser Kauf ist noch nicht gutgeschrieben.'),
                BaxxPurchaseStatus::Cancelled, BaxxPurchaseStatus::Refunded => $this->rejectClosed(),
            };

            if ($purchase->user instanceof User) {
                $this->assertStillAvailable($purchase->user, $purchase->baxx);
            }

            $this->close($purchase, BaxxPurchaseStatus::Refunded, $actor);
            $this->book($actor, KassenbuchEntryType::Ausgabe, $purchase->price_cents, "Erstattung Baxx-Kauf {$purchase->number} ({$purchase->baxx} Baxx)", today());

            return $purchase;
        });
    }

    private function assertStillAvailable(User $member, int $baxx): void
    {
        $wallet = $this->rewardService->getWalletState($member);
        $available = $wallet['availableBaxx'];

        if ($available === null) {
            $this->reject($wallet['warning'] ?? 'Das Baxx-Guthaben ist aktuell nicht verfügbar.');
        }

        if ($available < $baxx) {
            $this->reject("Von den {$baxx} Baxx sind nur noch {$available} verfügbar. Ein Admin muss zuerst eine Freischaltung zurücknehmen.");
        }
    }

    private function book(User $actor, KassenbuchEntryType $type, int $amountCents, string $description, CarbonInterface $date): void
    {
        $this->kassenbuchService->book($this->membersTeamProvider->getMembersTeamOrAbort(), $actor, $type, $amountCents, $description, $date);
    }

    private function close(BaxxPurchase $purchase, BaxxPurchaseStatus $status, User $actor): BaxxPurchase
    {
        $purchase->update(['status' => $status, 'closed_at' => now(), 'closed_by' => $actor->id]);

        return $purchase;
    }

    private function lockOwnPending(User $user): ?BaxxPurchase
    {
        $this->lockMember($user->id);

        return BaxxPurchase::query()->whereBelongsTo($user)->pending()->lockForUpdate()->first();
    }

    private function lockPending(BaxxPurchase $purchase): BaxxPurchase
    {
        $purchase = $this->lock($purchase);

        if (! in_array($purchase->status, [BaxxPurchaseStatus::Open, BaxxPurchaseStatus::Reported], true)) {
            $this->rejectClosed();
        }

        return $purchase;
    }

    private function lock(BaxxPurchase $purchase): BaxxPurchase
    {
        // Das Konto kann inzwischen gelöscht sein, der Kauf bleibt trotzdem bearbeitbar.
        User::query()->whereKey($purchase->user_id)->lockForUpdate()->first();

        return BaxxPurchase::query()->lockForUpdate()->findOrFail($purchase->id);
    }

    private function lockMember(int $userId): User
    {
        return User::query()->lockForUpdate()->findOrFail($userId);
    }

    /**
     * @throws ValidationException
     */
    private function rejectClosed(): never
    {
        $this->reject('Dieser Kauf ist schon abgeschlossen.');
    }

    /**
     * @throws ValidationException
     */
    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['purchase' => $message]);
    }
}
