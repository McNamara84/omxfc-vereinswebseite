<x-member-page class="space-y-6">
    <x-ui.page-header
        title="Baxx-Käufe"
        description="Prüfe in PayPal, ob das Geld eingegangen ist, und bestätige danach den Kauf. Erst dann kommen die Baxx aufs Guthaben und die Einnahme ins Kassenbuch."
        data-testid="page-header"
    />

    <div class="mx-tabs" role="group" aria-label="Käufe filtern">
        @foreach(['offen' => "Offen ({$this->pendingCount})", 'alle' => 'Alle'] as $value => $label)
            <button type="button" wire:click="$set('filter', '{{ $value }}')" aria-pressed="{{ ($filter === 'alle') === ($value === 'alle') ? 'true' : 'false' }}">{{ $label }}</button>
        @endforeach
    </div>

    @if($this->purchases->isEmpty())
        <x-ui.empty-state description="{{ $filter === 'alle' ? 'Noch hat niemand Baxx gekauft.' : 'Es gibt keine offenen Käufe.' }}" />
    @else
        <ul class="space-y-3">
            @foreach($this->purchases as $purchase)
                <li wire:key="purchase-{{ $purchase->id }}">
                    <x-ui.panel data-testid="baxx-purchase">
                        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <h2 class="font-semibold">{{ $purchase->number }}</h2>
                                    <x-baxx-purchase-status :status="$purchase->status" />
                                </div>
                                <p class="wrap-anywhere">
                                    @if($purchase->user)
                                        <a class="link link-primary" href="{{ route('profile.view', $purchase->user) }}" wire:navigate>{{ $purchase->user->name }}</a>
                                        <span class="text-sm text-base-content/75">{{ $purchase->user->vorname }} {{ $purchase->user->nachname }}</span>
                                    @else
                                        Gelöschtes Konto
                                    @endif
                                </p>
                                <p>{{ $purchase->label }}</p>
                                <ul class="text-sm text-base-content/75">
                                    <li>Gekauft am {{ $purchase->created_at->format('d.m.Y') }}</li>
                                    @if($purchase->reported_at)
                                        <li>Zahlung gemeldet am {{ $purchase->reported_at->format('d.m.Y') }}</li>
                                    @endif
                                    @if($purchase->confirmed_at)
                                        <li>
                                            Bestätigt{{ $purchase->confirmer ? ' von '.$purchase->confirmer->name : '' }} am {{ $purchase->confirmed_at->format('d.m.Y') }},
                                            Geldeingang {{ $purchase->paid_on?->format('d.m.Y') }}@if($purchase->fee_cents > 0), Gebühr {{ \App\Support\Euro::format($purchase->fee_cents) }}@endif
                                        </li>
                                    @endif
                                    @if($purchase->closed_at)
                                        <li>{{ $purchase->status->label() }}{{ $purchase->closer ? ' von '.$purchase->closer->name : '' }} am {{ $purchase->closed_at->format('d.m.Y') }}</li>
                                    @endif
                                </ul>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                @if(in_array($purchase->status, [\App\Enums\BaxxPurchaseStatus::Open, \App\Enums\BaxxPurchaseStatus::Reported], true))
                                    <x-button label="Bestätigen" aria-label="{{ $purchase->number }} bestätigen" icon="o-check" class="btn-primary btn-sm" wire:click="openConfirm({{ $purchase->id }})" data-testid="baxx-confirm" />
                                    <x-button
                                        label="Stornieren"
                                        aria-label="{{ $purchase->number }} stornieren"
                                        class="btn-ghost btn-sm"
                                        wire:click="cancel({{ $purchase->id }})"
                                        wire:confirm="Kauf wirklich stornieren? Prüfe vorher, ob dazu Geld eingegangen ist."
                                        data-testid="baxx-admin-cancel"
                                    />
                                @elseif($purchase->status === \App\Enums\BaxxPurchaseStatus::Confirmed)
                                    <x-button label="Erstatten" aria-label="{{ $purchase->number }} erstatten" class="btn-ghost btn-sm" wire:click="openRefund({{ $purchase->id }})" data-testid="baxx-refund" />
                                @endif
                            </div>
                        </div>
                    </x-ui.panel>
                </li>
            @endforeach
        </ul>

        {{ $this->purchases->links() }}
    @endif

    <x-modal wire:model="showConfirmModal" title="Zahlung bestätigen">
        @if($this->selectedPurchase)
            <p class="mb-4">{{ $this->selectedPurchase->number }}: {{ $this->selectedPurchase->label }}</p>
        @endif
        <div class="space-y-4">
            <x-input wire:model="paidOn" label="Zahlung eingegangen am" type="date" max="{{ today()->toDateString() }}" />
            <x-input wire:model="gebuehr" label="PayPal-Gebühr in Euro" inputmode="decimal" placeholder="0,85" suffix="€" hint="Leer lassen, wenn PayPal keine Gebühr abgezogen hat." />
        </div>

        <x-slot:actions>
            <x-button label="Abbrechen" wire:click="$set('showConfirmModal', false)" />
            <x-button label="Baxx gutschreiben" class="btn-primary" wire:click="confirm" wire:loading.attr="disabled" spinner="confirm" data-testid="baxx-confirm-save" />
        </x-slot:actions>
    </x-modal>

    <x-modal wire:model="showRefundModal" title="Kauf erstatten">
        @if($this->selectedPurchase)
            <p>{{ $this->selectedPurchase->number }}: {{ $this->selectedPurchase->label }}</p>
            <p class="mt-3">Sende zuerst die {{ \App\Support\Euro::format($this->selectedPurchase->price_cents) }} in PayPal zurück. Danach ziehen wir die {{ $this->selectedPurchase->baxx }} Baxx ab und buchen die Erstattung ins Kassenbuch.</p>
        @endif

        <x-slot:actions>
            <x-button label="Abbrechen" wire:click="$set('showRefundModal', false)" />
            <x-button label="Erstatten" class="btn-primary" wire:click="refund" wire:loading.attr="disabled" spinner="refund" data-testid="baxx-refund-save" />
        </x-slot:actions>
    </x-modal>
</x-member-page>
