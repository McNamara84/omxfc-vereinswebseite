@props([
    'label' => null,
    'hint' => null,
])

{{-- Zeigt Fehler wie die echte maryUI-Komponente, damit Tests doppelte Meldungen bemerken. --}}
@php($errorField = $attributes->wire('model')->value())

<label class="block space-y-1">
    @if($label)
        <span class="block text-sm font-medium text-base-content">{{ $label }}</span>
    @endif

    <input type="file" {{ $attributes->merge(['class' => 'file-input file-input-bordered w-full']) }}>

    @error($errorField)
        <span class="block text-error">{{ $message }}</span>
    @enderror

    @error($errorField.'.*')
        <span class="block text-error">{{ $message }}</span>
    @enderror

    @if($hint)
        <span class="block text-xs text-base-content/60">{{ $hint }}</span>
    @endif
</label>
