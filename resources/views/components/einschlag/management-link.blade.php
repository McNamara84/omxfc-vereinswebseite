@props(['href', 'title', 'description', 'icon' => null, 'image' => null])
<a class="mx-duty" href="{{ $href }}" wire:navigate>
    @if ($image)
        <img src="{{ asset('images/einschlag/'.$image.'.png') }}" alt="">
    @else
        <span class="mx-duty-icon"><x-icon :name="$icon" aria-hidden="true" /></span>
    @endif
    <span>
        <strong>{{ $title }}</strong>
        <span>{{ $description }}</span>
    </span>
    <x-icon name="o-chevron-right" aria-hidden="true" />
</a>
