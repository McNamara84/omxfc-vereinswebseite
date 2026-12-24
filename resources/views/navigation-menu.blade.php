@if (($variant ?? 'public-navbar') === 'member-sidebar')
    @include('navigation.member-sidebar')
@elseif (($variant ?? 'public-navbar') === 'member-profile')
    @include('navigation.profile-menu')
@else
    @include('navigation.public-navbar')
@endif
