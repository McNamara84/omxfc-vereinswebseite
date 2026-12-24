<x-einschlag.access title="Passwort bestätigen" heading="Dein Passwort" intro="Bestätige dein aktuelles Passwort, bevor du einen geschützten Bereich der Anwendung öffnest.">
    <x-ui.panel data-testid="confirm-password-card">

        <x-alert icon="o-information-circle" class="alert-info mb-4">
            Dies ist ein geschützter Bereich der Anwendung. Bitte bestätige dein Passwort, bevor du fortfährst.
        </x-alert>

        @if ($errors->any())
            <x-alert icon="o-exclamation-triangle" class="alert-error mb-4">
                <div class="font-medium">{{ __('Es gibt ein Problem.') }}</div>
                <ul class="mt-2 list-disc list-inside text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form method="POST" action="{{ route('password.confirm') }}">
            @csrf

            <x-password
                label="Passwort"
                id="password"
                name="password"
                required
                autocomplete="current-password"
                autofocus
                data-testid="confirm-password-input"
            />

            <div class="flex justify-end mt-6">
                <x-button label="Bestätigen" type="submit" class="btn-primary" data-testid="confirm-password-submit" />
            </div>
        </form>
    </x-ui.panel>
</x-einschlag.access>
