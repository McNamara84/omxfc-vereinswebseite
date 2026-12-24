@props(['stat', 'values'])
@php($value = $stat['value'] ?? $values[$stat['value_key']] ?? 0)
<div class="mx-stat" role="group" aria-labelledby="{{ $stat['description_id'] }}-title" aria-describedby="{{ $stat['description_id'] }}">
    <h3 id="{{ $stat['description_id'] }}-title">{{ $stat['title'] }}</h3>
    <strong aria-hidden="true">{{ number_format($value, 0, ',', '.') }}</strong>
    <span class="sr-only">{{ sprintf($stat['sr_text_template'], $value) }}</span>
    <span class="sr-only" id="{{ $stat['description_id'] }}">{{ $stat['description'] }}</span>
</div>
