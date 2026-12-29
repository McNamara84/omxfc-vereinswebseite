<?php

namespace App\Livewire;

use App\Mail\BaxxKaufGemeldet;
use App\Models\BaxxPackage;
use App\Models\BaxxPurchase;
use App\Models\BaxxShopSetting;
use App\Services\Baxx\BaxxPurchaseService;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class BaxxKaufen extends Component
{
    // Läuft bei jeder Anfrage: Nach dem Ausschalten endet auch eine offene Seite mit 404.
    public function boot(): void
    {
        abort_unless(BaxxShopSetting::pageIsActive(), 404);
    }

    /**
     * @return Collection<int, BaxxPackage>
     */
    #[Computed]
    public function packages(): Collection
    {
        return BaxxPackage::query()->active()->orderBy('baxx')->get();
    }

    #[Computed]
    public function pendingPurchase(): ?BaxxPurchase
    {
        return BaxxPurchase::query()->where('user_id', Auth::id())->pending()->first();
    }

    /**
     * @return Collection<int, BaxxPurchase>
     */
    #[Computed]
    public function recentPurchases(): Collection
    {
        return BaxxPurchase::query()->where('user_id', Auth::id())->latest('id')->limit(5)->get();
    }

    public function buy(int $packageId, BaxxPurchaseService $purchases): void
    {
        $this->attempt(fn (): BaxxPurchase => $purchases->start(Auth::user(), $packageId), 'Kauf angelegt');
    }

    public function report(BaxxPurchaseService $purchases): void
    {
        $purchase = $this->attempt(fn (): BaxxPurchase => $purchases->report(Auth::user()), 'Zahlung gemeldet');

        if ($purchase instanceof BaxxPurchase) {
            Mail::to(config('services.paypal.baxx_email'))->queue(new BaxxKaufGemeldet($purchase));
        }
    }

    public function cancel(BaxxPurchaseService $purchases): void
    {
        $this->attempt(fn (): BaxxPurchase => $purchases->cancelOwn(Auth::user()), 'Kauf storniert');
    }

    public function render(): View
    {
        return view('livewire.baxx-kaufen')
            ->layout('layouts.member', ['title' => 'Baxx kaufen']);
    }

    /**
     * @param  Closure(): BaxxPurchase  $action
     */
    private function attempt(Closure $action, string $success): ?BaxxPurchase
    {
        $purchase = null;

        try {
            $purchase = $action();
            $this->dispatch('toast', type: 'success', title: $success);
        } catch (ValidationException $exception) {
            $this->dispatch('toast', type: 'error', title: $exception->getMessage());
        }

        unset($this->packages, $this->pendingPurchase, $this->recentPurchases);

        return $purchase;
    }
}
