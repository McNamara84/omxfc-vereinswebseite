@props([
    'label',
    'value',
    'percent',
    'hue',
    'description',
])

{{-- The bar runs from red to green, so text on top of it cannot be readable at every percentage. --}}
<div {{ $attributes->class('min-w-0') }}>
    <div class="flex items-baseline justify-between gap-3">
        <span class="min-w-0 break-words">{{ $label }}</span>
        <span class="shrink-0 whitespace-nowrap font-semibold tabular-nums">{{ $value }}</span>
    </div>
    <div
        class="mt-1 h-2 w-full overflow-hidden rounded-full bg-base-300"
        role="progressbar"
        aria-valuenow="{{ $percent }}"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-label="{{ $description }}"
    >
        <div class="h-full rounded-full" style="width: {{ $percent }}%; background-color: hsl({{ $hue }}, 100%, 40%);"></div>
    </div>
</div>
