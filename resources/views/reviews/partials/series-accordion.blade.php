@php
    $reviewCount = $books->sum('reviews_count');
@endphp
<div wire:key="abschnitt-{{ $id }}" data-testid="rezensionen-abschnitt" class="collapse collapse-arrow mb-4 border border-base-content/10 rounded-lg bg-base-100">
    <input type="checkbox" aria-label="{{ $title }} ein-/ausklappen" autocomplete="off" @checked($open)
           @unless ($loaded) x-on:change="$el.checked && $wire.loadSection(@js($id))" @endunless />
    <div class="collapse-title font-semibold bg-base-200 rounded-t-lg">
        {{ $title }} ({{ $reviewCount }} {{ $reviewCount === 1 ? 'Rezension' : 'Rezensionen' }})
    </div>
    <div class="collapse-content">
        @if ($loaded)
            <x-book-list :books="$books" />
        @else
            <p class="pt-4" role="status">Wird geladen …</p>
        @endif
    </div>
</div>
