<x-app-layout title="Login – Offizieller MADDRAX Fanclub e. V." description="Melde dich mit deinem Konto beim Offiziellen MADDRAX Fanclub an.">
    <div class="mx-login-page">
        <div class="mx-waashton">
            <a href="{{ route('home') }}" wire:navigate aria-label="Zur Startseite" class="mx-access-brand">
                <img alt="OMXFC" src="{{ asset('images/einschlag/omxfc-logo.png') }}" width="66" height="66">
                <img alt="Maddrax" src="{{ asset('images/einschlag/logo-mx14.webp') }}" width="158" height="63">
            </a>
            <div class="mx-welcome">
                <span class="mx-label">Waashton &nbsp; / &nbsp; {{ \App\Support\StoryYear::current() }}</span>
                <strong>Wudan zum Gruße!</strong>
                <p>Schön, dass du wieder da bist.</p>
            </div>
        </div>
        <section class="mx-login-form" data-testid="login-card">
            <p class="mx-label">Mitgliederbereich</p>
            @if (session('application_pending'))
                <h1>Antrag in Prüfung</h1>
                <p role="status">{{ $errors->first() ?: 'Dein Mitgliedschaftsantrag wird derzeit noch bearbeitet. Wir benachrichtigen dich per E-Mail, sobald du freigeschaltet wurdest.' }}</p>
                <a class="mx-cta" href="{{ route('home') }}" wire:navigate>Zur Startseite</a>
            @else
                <h1>Anmelden</h1>
                <p>Melde dich mit der E-Mail-Adresse deines Vereinskontos an.</p>
                @if ($errors->any())
                    <x-alert icon="o-exclamation-triangle" class="alert-error mb-4">
                        <div class="font-medium">{{ __('Es gibt ein Problem bei der Anmeldung.') }}</div>
                        <ul class="mt-2 list-disc list-inside text-sm">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </x-alert>
                @endif

                @session('status')
                    <x-alert icon="o-check-circle" class="alert-success mb-4">
                        {{ $value }}
                    </x-alert>
                @endsession

                <form method="POST" action="{{ route('login') }}">
                    @csrf

                    <x-input
                        label="E-Mail"
                        id="email"
                        name="email"
                        type="email"
                        :value="old('email')"
                        required
                        autofocus
                        autocomplete="username"
                        data-testid="login-email"
                    />

                    <div class="mt-4">
                        <x-password
                            label="Passwort"
                            id="password"
                            name="password"
                            required
                            autocomplete="current-password"
                            data-testid="login-password"
                        />
                    </div>

                    <div class="mt-4">
                        <x-checkbox label="Angemeldet bleiben" id="remember_me" name="remember" error-field="remember" data-testid="login-remember" />
                    </div>
                    <button class="mx-cta" type="submit" data-testid="login-submit">Anmelden</button>
                </form>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" wire:navigate data-testid="login-forgot-password">Passwort vergessen?</a>
                @endif
                <a href="{{ route('mitglied.werden') }}" wire:navigate>Noch kein Mitglied? Zum Antrag</a>
            @endif
            <a href="{{ route('kontakt') }}" wire:navigate>Probleme beim Anmelden</a>
            @if (Route::has('register') && ! session('application_pending'))
                <a href="{{ route('register') }}" wire:navigate>Konto registrieren</a>
            @endif
        </section>
    </div>
</x-app-layout>
