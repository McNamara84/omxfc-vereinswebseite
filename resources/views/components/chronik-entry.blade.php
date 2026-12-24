@props(['date', 'avif' => null, 'webp' => null, 'alt' => null])
<article class="mx-milestone">
    <div>
        <time class="mx-label">{{ $date }}</time>
        {{ $slot }}
    </div>
    @if ($webp && $alt)
        <button type="button" aria-label="Bild {{ $alt }} öffnen" aria-haspopup="dialog"
            data-lightbox-avif="{{ $avif }}" data-lightbox-webp="{{ $webp }}" data-lightbox-alt="{{ $alt }}"
            x-on:click="showPhoto($el)">
            <img loading="lazy" src="{{ asset('images/einschlag/'.(basename($webp) === 'regionalstammtischbbb1.webp' ? 'stammtisch.webp' : basename($webp))) }}"
                width="1600" height="900" alt="{{ $alt }}">
            <span>{{ $alt }} <img alt="" src="{{ asset('images/einschlag/icons/expand.svg') }}"></span>
        </button>
    @endif
</article>
