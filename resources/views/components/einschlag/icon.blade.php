@props(['name'])
<picture aria-hidden="true">
    <source media="(max-width: 700px)" srcset="{{ asset("images/einschlag/icons/{$name}-small.svg") }}">
    <img alt="" src="{{ asset("images/einschlag/icons/{$name}.svg") }}">
</picture>
