@props(['id', 'label', 'value' => null, 'wireField', 'searchMethod'])

{{-- Nur dieses Bauteil verwaltet Text und Trefferliste, Livewire lässt es beim Neuzeichnen in Ruhe. --}}
<div class="fieldset py-0" wire:ignore x-data="searchSelect({ field: @js($id), model: @js($wireField), method: @js($searchMethod) })">
    <label for="{{ $id }}" class="fieldset-legend mb-0.5">{{ $label }}</label>
    <div class="relative">
        <input id="{{ $id }}" type="text" role="combobox" class="input w-full" value="{{ $value }}" placeholder="Zum Suchen tippen"
            autocomplete="off" spellcheck="false" aria-autocomplete="list" aria-expanded="false" aria-controls="{{ $id }}-options"
            aria-describedby="{{ $id }}-status" x-ref="input" x-bind="input">
        <ul id="{{ $id }}-options" role="listbox" aria-label="{{ $label }}" hidden x-bind="list"
            class="absolute inset-x-0 top-full z-20 mt-1 max-h-64 overflow-y-auto rounded-box border border-base-300 bg-base-100 p-1 text-sm text-base-content shadow-lg">
            <template x-for="(option, index) in options" x-bind:key="index">
                <li role="option" class="cursor-pointer rounded-field px-3 py-2 hover:bg-base-200 aria-selected:bg-base-300" x-bind="entry" x-text="option"></li>
            </template>
        </ul>
    </div>
    <p id="{{ $id }}-status" role="status" class="min-h-4 text-xs" x-text="status"></p>
</div>
