@php($destination = $navigation[$direction])
@php($label = $direction === 'prev' ? 'Zurück' : 'Weiter')
@if($destination && !$query)
    <a class="zt-btn zt-arrow zt-{{ $direction }}" data-step="{{ $direction }}" href="{{ route('zeitleiste.index', $destination['params']) }}" wire:navigate
        title="{{ $destination['name'] }}" aria-label="{{ $label }} zu {{ $destination['name'] }}">
        <x-mary-icon :name="$direction === 'prev' ? 'o-chevron-left' : 'o-chevron-right'" />
    </a>
@else
    <button class="zt-btn zt-arrow zt-{{ $direction }}" disabled aria-label="{{ $label }}">
        <x-mary-icon :name="$direction === 'prev' ? 'o-chevron-left' : 'o-chevron-right'" />
    </button>
@endif
