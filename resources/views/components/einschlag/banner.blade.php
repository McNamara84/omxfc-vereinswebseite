@props(['title', 'art' => 'archiv', 'back' => null, 'trail' => null, 'label' => 'Startseite'])
<header class="mx-story-head mx-art-{{ $art }}">
    <div class="mx-frame">
        <nav class="flex flex-wrap items-center gap-3" aria-label="Brotkrumen">
            <a class="mx-back" href="{{ $back ? route($back) : app(\App\Support\Navigation\NavigationContext::class)->publicHome(auth()->user()) }}" wire:navigate>
                {{ $label }}
            </a>
            @if ($trail)
                <span aria-hidden="true">/</span>
                <span class="mx-label" aria-current="page">{{ $trail }}</span>
            @endif
        </nav>
        <h1 {{ $attributes }}>{{ $title }}</h1>
        @if ($slot->isNotEmpty())
            <div class="mx-story-lead">{{ $slot }}</div>
        @endif
        @if ($art === 'autoren')
            <div class="mx-stack" aria-hidden="true">
                @foreach ([699, 700, 701] as $number)
                    <img alt="" src="{{ asset('images/einschlag/mx-'.$number.'.webp') }}">
                @endforeach
            </div>
        @elseif ($art === 'chronik')
            <div class="mx-photographs" aria-hidden="true">
                <img alt="" src="{{ asset('images/einschlag/jahreshauptversammlung2025.webp') }}">
                <img alt="" src="{{ asset('images/einschlag/gruendungsversammlung.webp') }}">
            </div>
        @endif
    </div>
</header>
