{{-- Livewire muss die Attribute beim Aktualisieren am Wurzelelement der jeweiligen Navigation setzen. --}}
@include(match ($variant ?? 'public-navbar') {
    'member-sidebar' => 'navigation.member-sidebar',
    'member-profile' => 'navigation.profile-menu',
    default => 'navigation.public-navbar',
})
