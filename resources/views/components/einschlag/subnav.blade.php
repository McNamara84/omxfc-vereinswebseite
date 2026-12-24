@props(['href', 'label'])
<nav class="mx-subnav mx-frame" aria-label="Schnellnavigation">
    <a class="mx-back" href="{{ app(\App\Support\Navigation\NavigationContext::class)->publicHome(auth()->user()) }}" wire:navigate>Startseite</a>
    <a class="mx-inline" href="{{ $href }}">{{ $label }}</a>
</nav>
