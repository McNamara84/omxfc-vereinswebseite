<footer class="mx-footer">
    <div class="mx-frame">
        <span><img src="{{ asset('images/einschlag/omxfc-logo.png') }}" alt="" width="48" height="44">
            Offizieller MADDRAX Fanclub e. V.</span>
        <div class="mx-legal">
            <a href="{{ route('kontakt') }}" wire:navigate>Kontakt</a>
            <a href="{{ route('satzung') }}" wire:navigate>Satzung</a>
            <a href="{{ route('impressum') }}" wire:navigate>Impressum</a>
            <a href="{{ route('datenschutz') }}" wire:navigate>Datenschutz</a>
        </div>
        <small>© {{ date('Y') }} OMXFC e. V. · <a href="{{ route('changelog') }}" wire:navigate aria-label="Version {{ $appVersion }} – Changelog">Version {{ $appVersion }}</a></small>
    </div>
</footer>
