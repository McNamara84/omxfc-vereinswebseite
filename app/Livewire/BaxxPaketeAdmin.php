<?php

namespace App\Livewire;

use App\Enums\Role;
use App\Models\BaxxPackage;
use App\Models\BaxxPurchase;
use App\Models\BaxxShopSetting;
use App\Support\Euro;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

class BaxxPaketeAdmin extends Component
{
    private const string AMOUNT_FORMAT_MESSAGE = 'Bitte gib nur eine Zahl ohne Tausenderpunkt ein, zum Beispiel 20 oder 20,00.';

    private const int MIN_PRICE_CENTS = 100;

    private const int MAX_PRICE_CENTS = 100_000;

    public bool $pageActive = false;

    public bool $showActivateModal = false;

    public bool $showModal = false;

    public ?int $editingId = null;

    // Strings, damit ein geleertes Feld als Eingabefehler endet und nicht als Typfehler.
    public string $baxx = '';

    public string $betrag = '';

    public bool $isActive = true;

    public function boot(): void
    {
        abort_unless(Auth::user()?->hasRole(Role::Admin), 403);
    }

    public function mount(): void
    {
        $this->pageActive = BaxxShopSetting::pageIsActive();
    }

    /**
     * @return Collection<int, BaxxPackage>
     */
    #[Computed]
    public function packages(): Collection
    {
        return BaxxPackage::query()->orderBy('baxx')->get();
    }

    #[Computed]
    public function pendingPurchases(): int
    {
        return BaxxPurchase::query()->pending()->count();
    }

    /**
     * Ausschalten wirkt sofort. Beim Einschalten springt der Schalter zurück,
     * bis der Dialog bestätigt ist.
     */
    public function updatedPageActive(bool $active): void
    {
        if ($active) {
            $this->pageActive = false;
            $this->showActivateModal = true;

            return;
        }

        $this->storePageActive(false);
    }

    public function activatePage(): void
    {
        $this->storePageActive(true);
        $this->showActivateModal = false;
    }

    public function openCreate(): void
    {
        $this->resetForm();
        $this->showModal = true;
    }

    public function openEdit(int $packageId): void
    {
        $package = BaxxPackage::query()->findOrFail($packageId);

        $this->resetForm();
        $this->editingId = $package->id;
        $this->baxx = (string) $package->baxx;
        $this->betrag = str_replace('.', ',', Euro::decimal($package->price_cents));
        $this->isActive = $package->is_active;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->betrag = trim($this->betrag);
        $this->validate($this->packageRules(), $this->packageMessages());

        $package = $this->editingId === null
            ? new BaxxPackage
            : BaxxPackage::query()->findOrFail($this->editingId);
        $package->fill([
            'baxx' => (int) $this->baxx,
            'price_cents' => Euro::toCents($this->betrag),
            'is_active' => $this->isActive,
        ])->save();

        if ($package->wasRecentlyCreated) {
            $this->dispatch('baxx-packages-changed');
        }

        $this->dispatch('toast', type: 'success', title: $package->wasRecentlyCreated ? 'Paket angelegt' : 'Paket aktualisiert');
        $this->showModal = false;
        $this->resetForm();
        unset($this->packages);
    }

    public function toggleActive(int $packageId): void
    {
        $package = BaxxPackage::query()->findOrFail($packageId);
        $package->update(['is_active' => ! $package->is_active]);
        $this->dispatch('toast', type: 'success', title: $package->is_active ? 'Paket aktiviert' : 'Paket deaktiviert');
        unset($this->packages);
    }

    public function render(): View
    {
        return view('livewire.baxx-pakete-admin');
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function packageRules(): array
    {
        return [
            'baxx' => ['bail', 'required', 'integer', 'between:1,1000', Rule::unique(BaxxPackage::class, 'baxx')->ignore($this->editingId)],
            'betrag' => ['bail', 'required', 'string', 'max:10', Euro::VALIDATION_RULE, function (string $attribute, string $value, Closure $fail): void {
                $cents = Euro::toCents($value);

                if ($cents < self::MIN_PRICE_CENTS || $cents > self::MAX_PRICE_CENTS) {
                    $fail('Möglich sind '.Euro::format(self::MIN_PRICE_CENTS).' bis '.Euro::format(self::MAX_PRICE_CENTS).'.');
                }
            }],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function packageMessages(): array
    {
        return [
            'baxx.required' => 'Bitte gib die Anzahl der Baxx an.',
            'baxx.integer' => 'Bitte gib eine ganze Zahl ein.',
            'baxx.between' => 'Möglich sind 1 bis 1.000 Baxx.',
            'baxx.unique' => 'Für diese Anzahl gibt es schon ein Paket. Bearbeite es in der Liste.',
            'betrag.required' => 'Bitte gib einen Betrag an.',
            'betrag.max' => self::AMOUNT_FORMAT_MESSAGE,
            'betrag.regex' => self::AMOUNT_FORMAT_MESSAGE,
        ];
    }

    private function storePageActive(bool $active): void
    {
        BaxxShopSetting::setPageActive($active);
        $this->pageActive = $active;
        $this->dispatch('refresh-navigation-menu');
        $this->dispatch('toast', type: 'success', title: $active ? 'Seite aktiviert' : 'Seite deaktiviert');
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'baxx', 'betrag', 'isActive');
        $this->resetValidation();
    }
}
