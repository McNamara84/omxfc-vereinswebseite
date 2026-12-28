<div class="space-y-6">
    <x-ui.panel title="Seite „Baxx kaufen“">
        <x-toggle
            wire:model.live="pageActive"
            label="Seite /baxx-kaufen aktiv"
            aria-describedby="baxx-shop-hint"
            data-testid="baxx-shop-toggle"
        />
        <p id="baxx-shop-hint" class="mt-2 text-sm text-base-content/75">
            Die Seite folgt mit einem späteren Update. Bleibt der Schalter an, ist sie danach sofort für die Mitglieder sichtbar.
        </p>

        @if($pageActive && ! $this->packages->contains('is_active', true))
            <x-alert icon="o-exclamation-triangle" class="alert-warning mt-4">
                Kein Paket ist aktiv. Auf der Seite gäbe es nichts zu kaufen.
            </x-alert>
        @endif
    </x-ui.panel>

    <div class="flex justify-end">
        <x-button label="Neues Paket" icon="o-plus" class="btn-primary" wire:click="openCreate" data-testid="baxx-package-add" />
    </div>

    <x-table :headers="[
        ['key' => 'label', 'label' => 'Paket', 'class' => 'whitespace-nowrap'],
        ['key' => 'baxx', 'label' => 'Baxx'],
        ['key' => 'price_cents', 'label' => 'Betrag'],
        ['key' => 'is_active', 'label' => 'Status'],
        ['key' => 'actions', 'label' => 'Aktionen'],
    ]" :rows="$this->packages" striped>

        @scope('cell_price_cents', $package)
            {{ \App\Support\Euro::format($package->price_cents) }}
        @endscope

        @scope('cell_is_active', $package)
            @if($package->is_active)
                <x-badge value="Aktiv" class="badge-success" icon="o-check" />
            @else
                <x-badge value="Inaktiv" class="badge-ghost" icon="o-x-mark" />
            @endif
        @endscope

        @scope('cell_actions', $package)
            <div class="flex gap-2">
                <x-ui.icon-action icon="o-pencil" class="btn-ghost btn-xs" wire:click="openEdit({{ $package->id }})" tooltip="Bearbeiten" tooltip-align="end" />
                <x-ui.icon-action
                    icon="{{ $package->is_active ? 'o-eye-slash' : 'o-eye' }}"
                    class="btn-ghost btn-xs"
                    wire:click="toggleActive({{ $package->id }})"
                    tooltip="{{ $package->is_active ? 'Deaktivieren' : 'Aktivieren' }}"
                    tooltip-align="end"
                />
            </div>
        @endscope
    </x-table>

    <x-modal wire:model="showModal" title="{{ $editingId ? 'Paket bearbeiten' : 'Neues Paket' }}">
        <div class="space-y-4">
            <x-input wire:model="baxx" label="Anzahl Baxx" type="number" min="1" max="1000" />
            <x-input wire:model="betrag" label="Betrag in Euro" inputmode="decimal" placeholder="20,00" suffix="€" />
            <x-toggle wire:model="isActive" label="Aktiv" />
        </div>

        <x-slot:actions>
            <x-button label="Abbrechen" wire:click="$set('showModal', false)" />
            <x-button label="Speichern" class="btn-primary" wire:click="save" spinner="save" data-testid="baxx-package-save" />
        </x-slot:actions>
    </x-modal>
</div>
