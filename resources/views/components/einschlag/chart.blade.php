@props(['id', 'type', 'labels', 'values', 'heading'])
<div data-chart-wrapper class="mt-4">
    <canvas id="{{ $id }}" data-statistik-chart="{{ $type }}" data-labels='@json($labels)' data-values='@json($values)'
            height="140" role="img" aria-labelledby="{{ $heading }}" aria-describedby="{{ $id }}-data-label"></canvas>
</div>
<details class="mx-chart-data">
    <summary id="{{ $id }}-data-label">
        {{ $type === 'author' ? 'Anzahl der Romane je Autor:in' : 'Durchschnittliche Bewertung je Roman' }} als Liste
    </summary>
    <ol tabindex="0" aria-labelledby="{{ $heading }}">
        @forelse ($labels as $index => $label)
            <li>
                <span>{{ $label }}</span>
                <strong>{{ is_numeric($values[$index] ?? null) ? number_format($values[$index], $type === 'author' ? 0 : 2, ',', '.') : 'Keine Bewertung' }}</strong>
            </li>
        @empty
            <li>Noch keine Daten vorhanden.</li>
        @endforelse
    </ol>
</details>
