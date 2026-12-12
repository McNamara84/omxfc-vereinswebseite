@props(['title', 'value', 'icon' => null, 'description' => null, 'descriptionId' => null, 'srText' => null])
@php
    $titleId = 'stat-tile-' . \Illuminate\Support\Str::slug($title, '-');
@endphp
<div {{ $attributes->class(['flex min-w-0 flex-col gap-1 rounded-xl border border-base-content/10 bg-base-100 p-3']) }}
    role="group" aria-labelledby="{{ $titleId }}" @if($descriptionId && $description) aria-describedby="{{ $descriptionId }}" @endif>
    <div class="flex items-center justify-between gap-2">
        <span class="font-display text-2xl font-bold leading-none tracking-tight text-base-content" aria-hidden="true">{{ $value }}</span>
        @if($icon)
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary" aria-hidden="true">
                <x-icon :name="$icon" class="h-4 w-4" />
            </span>
        @endif
    </div>
    <h3 id="{{ $titleId }}" class="text-xs font-semibold leading-snug text-base-content/85">{{ $title }}</h3>
    @if($description)
        <p @if($descriptionId) id="{{ $descriptionId }}" @endif class="text-[0.7rem] leading-snug text-base-content/65">{{ $description }}</p>
    @endif
    @if($srText)
        <span class="sr-only">{{ $srText }}</span>
    @endif
</div>
