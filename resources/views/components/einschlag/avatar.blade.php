@props(['user'])
@php($initials = Str::of($user->nicknameOrName())->squish()->explode(' ')->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode(''))
<span {{ $attributes->class('mx-avatar') }} aria-hidden="true" data-initials="{{ mb_strtoupper($initials) }}">
    @if ($user->profile_photo_path)
        <img src="{{ $user->profilePhotoVariantUrl(App\Enums\ImageVariant::Small) }}" alt="" x-data x-on:error="$el.hidden = true">
    @endif
</span>
