<nav class="mx-frame mx-more" aria-label="Mehr vom Verein">
    @foreach(['ehrenmitglieder' => 'Ehrenmitglieder', 'arbeitsgruppen' => 'Arbeitsgruppen', 'spenden' => 'Spenden', 'changelog' => 'Changelog'] as $route => $label)
        <a href="{{ route($route) }}" wire:navigate>{{ $label }}</a>
    @endforeach
</nav>
