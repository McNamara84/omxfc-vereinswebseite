<?php

namespace App\Livewire;

use App\Enums\BaxxPurchaseStatus;
use App\Mail\BaxxKaufGutgeschrieben;
use App\Models\BaxxPurchase;
use App\Services\Baxx\BaxxPurchaseService;
use App\Support\Euro;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class BaxxKaeufeAdmin extends Component
{
    use WithPagination;

    private const string FEE_FORMAT_MESSAGE = 'Bitte gib nur eine Zahl ein, zum Beispiel 0,85.';

    #[Url(except: 'offen')]
    public string $filter = 'offen';

    public bool $showConfirmModal = false;

    public bool $showRefundModal = false;

    public ?int $purchaseId = null;

    // Strings, damit ein geleertes Feld als Eingabefehler endet und nicht als Typfehler.
    public string $paidOn = '';

    public string $gebuehr = '';

    public function boot(): void
    {
        abort_unless(Auth::user()?->can('manage', BaxxPurchase::class) === true, 403);
    }

    /**
     * @return LengthAwarePaginator<int, BaxxPurchase>
     */
    #[Computed]
    public function purchases(): LengthAwarePaginator
    {
        return BaxxPurchase::query()
            ->with(['user', 'confirmer', 'closer'])
            ->when(
                $this->filter === 'alle',
                fn (Builder $query): Builder => $query->latest('id'),
                fn (Builder $query): Builder => $query->pending()
                    ->orderByRaw('case when status = ? then 0 else 1 end', [BaxxPurchaseStatus::Reported->value])
                    ->oldest('id'),
            )
            ->paginate(20);
    }

    #[Computed]
    public function pendingCount(): int
    {
        return BaxxPurchase::query()->pending()->count();
    }

    #[Computed]
    public function selectedPurchase(): ?BaxxPurchase
    {
        return $this->purchaseId === null ? null : BaxxPurchase::query()->find($this->purchaseId);
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function openConfirm(int $purchaseId): void
    {
        $this->select($purchaseId);
        $this->paidOn = today()->toDateString();
        $this->gebuehr = '';
        $this->showConfirmModal = true;
    }

    public function confirm(BaxxPurchaseService $purchases): void
    {
        $purchase = BaxxPurchase::query()->findOrFail($this->purchaseId);
        $this->gebuehr = trim($this->gebuehr);
        $this->validate($this->paymentRules($purchase), $this->paymentMessages());

        $confirmed = $this->attempt(fn (): BaxxPurchase => $purchases->confirm(
            $purchase,
            Auth::user(),
            Carbon::parse($this->paidOn),
            $this->gebuehr === '' ? 0 : Euro::toCents($this->gebuehr),
        ), 'Baxx gutgeschrieben');

        if ($confirmed instanceof BaxxPurchase) {
            Mail::to($confirmed->user)->queue(new BaxxKaufGutgeschrieben($confirmed));
        }
    }

    public function cancel(int $purchaseId, BaxxPurchaseService $purchases): void
    {
        $purchase = BaxxPurchase::query()->findOrFail($purchaseId);
        $this->attempt(fn (): BaxxPurchase => $purchases->cancel($purchase, Auth::user()), 'Kauf storniert');
    }

    public function openRefund(int $purchaseId): void
    {
        $this->select($purchaseId);
        $this->showRefundModal = true;
    }

    public function refund(BaxxPurchaseService $purchases): void
    {
        $purchase = BaxxPurchase::query()->findOrFail($this->purchaseId);
        $this->attempt(
            fn (): BaxxPurchase => $purchases->refund($purchase, Auth::user()),
            'Erstattung gebucht. Sende jetzt '.Euro::format($purchase->price_cents).' in PayPal zurück.',
        );
    }

    public function render(): View
    {
        return view('livewire.baxx-kaeufe-admin')
            ->layout('layouts.member', ['title' => 'Baxx-Käufe']);
    }

    private function select(int $purchaseId): void
    {
        $this->purchaseId = BaxxPurchase::query()->findOrFail($purchaseId)->id;
        $this->resetValidation();
        unset($this->selectedPurchase);
    }

    /**
     * Statuswechsel ausführen und das Ergebnis melden. Der Dialog schließt auch bei
     * einer Ablehnung, weil sich der Kauf dann inzwischen geändert hat.
     *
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

        $this->showConfirmModal = false;
        $this->showRefundModal = false;
        unset($this->purchases, $this->pendingCount, $this->selectedPurchase);

        return $purchase;
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function paymentRules(BaxxPurchase $purchase): array
    {
        return [
            'paidOn' => ['bail', 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'gebuehr' => ['bail', 'max:10', Euro::VALIDATION_RULE, function (string $attribute, string $value, Closure $fail) use ($purchase): void {
                if (Euro::toCents($value) >= $purchase->price_cents) {
                    $fail('Die Gebühr muss kleiner sein als der Betrag.');
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function paymentMessages(): array
    {
        return [
            'paidOn.required' => 'Bitte gib an, wann die Zahlung eingegangen ist.',
            'paidOn.date_format' => 'Bitte gib ein gültiges Datum an.',
            'paidOn.before_or_equal' => 'Das Datum darf nicht in der Zukunft liegen.',
            'gebuehr.max' => self::FEE_FORMAT_MESSAGE,
            'gebuehr.regex' => self::FEE_FORMAT_MESSAGE,
        ];
    }
}
