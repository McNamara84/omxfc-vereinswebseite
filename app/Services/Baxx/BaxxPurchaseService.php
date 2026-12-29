<?php

namespace App\Services\Baxx;

use App\Enums\BaxxPurchaseStatus;
use App\Models\BaxxPackage;
use App\Models\BaxxPurchase;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Alle Statuswechsel eines Baxx-Kaufs.
 *
 * Jede Methode sperrt zuerst das Mitglied und danach den Kauf, in derselben
 * Reihenfolge wie das Ausgeben von Baxx im RewardService.
 */
class BaxxPurchaseService
{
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

    private function lockMember(int $userId): User
    {
        return User::query()->lockForUpdate()->findOrFail($userId);
    }

    /**
     * @throws ValidationException
     */
    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['purchase' => $message]);
    }
}
