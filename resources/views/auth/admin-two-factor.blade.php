<x-einschlag.access title="Zwei-Faktor-Authentifizierung" heading="Admin-Konto sichern" intro="Für Admin-Konten ist die Anmeldung mit einem zweiten Faktor erforderlich.">
    <x-ui.panel>
        @if (auth()->user()->hasEnabledTwoFactorAuthentication())
            <h2 class="font-semibold">Wiederherstellungscodes sichern</h2>
            <p class="my-4">Bewahre diese Einmalcodes in deinem Passwortmanager auf. Damit kannst du dich auch bei Verlust deines Geräts anmelden.</p>
            <ul class="mb-4 font-mono">
                @foreach (auth()->user()->recoveryCodes() as $code)
                    <li>{{ $code }}</li>
                @endforeach
            </ul>
            <a class="btn btn-primary" href="{{ route('dashboard') }}">Zur Kommandozentrale</a>
        @elseif (auth()->user()->two_factor_secret)
            <p>Scanne den QR-Code mit deiner Authenticator-App und gib den angezeigten Code ein.</p>
            <div class="my-4 inline-block bg-white p-3">{!! auth()->user()->twoFactorQrCodeSvg() !!}</div>
            <form method="POST" action="{{ route('two-factor.confirm') }}">
                @csrf
                <label for="code">Sechsstelliger Code</label>
                <input class="input w-full" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" required>
                @error('code', 'confirmTwoFactorAuthentication')
                    <p role="alert" class="text-error">{{ $message }}</p>
                @enderror
                <button class="btn btn-primary mt-4" type="submit">Code bestätigen</button>
            </form>
        @else
            <form method="POST" action="{{ route('two-factor.enable') }}">
                @csrf
                <button class="btn btn-primary" type="submit">Authenticator-App einrichten</button>
            </form>
        @endif
        <form class="mt-4" method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-ghost">Abmelden</button>
        </form>
    </x-ui.panel>
</x-einschlag.access>
