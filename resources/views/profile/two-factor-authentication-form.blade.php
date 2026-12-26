<div>
        <h3 class="text-lg font-medium text-base-content">
            @if ($this->enabled)
                @if ($showingConfirmation)
                    {{ __('Zwei-Faktor-Authentifizierung abschließen') }}
                @else
                    {{ __('Du hast die Zwei-Faktor-Authentifizierung aktiviert.') }}
                @endif
            @else
                {{ __('Du hast die Zwei-Faktor-Authentifizierung nicht aktiviert.') }}
            @endif
        </h3>

        <div class="mt-3 max-w-xl text-sm text-base-content">
            <p>
                {{ __('Wenn die Zwei-Faktor-Authentifizierung aktiviert ist, wirst du während des Logins zur Eingabe eines sicheren, zufälligen Codes aufgefordert. Du kannst diesen Code über die Google Authenticator App deines Telefons abrufen.') }}
            </p>
        </div>

        @if ($this->enabled)
            @if ($showingQrCode)
                <div class="mt-4 max-w-xl text-sm text-base-content">
                    <p class="font-semibold">
                        @if ($showingConfirmation)
                            {{ __('Um die Aktivierung der Zwei-Faktor-Authentifizierung abzuschließen, scanne den folgenden QR-Code mit der Authenticator App deines Telefons oder gebe den Einrichtungsschlüssel und den generierten OTP-Code ein.') }}
                        @else
                            {{ __('Die Zwei-Faktor-Authentifizierung ist jetzt aktiviert. Scanne den folgenden QR-Code mit der Authenticator App deines Telefons oder gebe den Einrichtungsschlüssel manuell ein.') }}
                        @endif
                    </p>
                </div>

                <div class="mt-4 p-2 inline-block bg-white">
                    {!! $this->user->twoFactorQrCodeSvg() !!}
                </div>

                <div class="mt-4 max-w-xl text-sm text-base-content">
                    <p class="font-semibold">
                        {{ __('Einrichtungsschlüssel') }}: {{ decrypt($this->user->two_factor_secret) }}
                    </p>
                </div>

                @if ($showingConfirmation)
                    <div class="mt-4 space-y-2">
                        <span id="two-factor-confirmation-code-label" class="fieldset-label text-sm font-medium text-base-content">{{ __('Code') }}</span>
                        <label class="otp otp-joined otp-primary otp-sm sm:otp-md" aria-label="{{ __('Sechsstelligen OTP-Code eingeben') }}" data-testid="two-factor-confirmation-code-otp">
                            <span aria-hidden="true"></span>
                            <span aria-hidden="true"></span>
                            <span aria-hidden="true"></span>
                            <span aria-hidden="true"></span>
                            <span aria-hidden="true"></span>
                            <span aria-hidden="true"></span>
                            <input
                                id="code"
                                type="text"
                                name="code"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                minlength="6"
                                maxlength="6"
                                autofocus
                                autocomplete="one-time-code"
                                enterkeyhint="done"
                                aria-labelledby="two-factor-confirmation-code-label"
                                data-testid="two-factor-confirmation-code"
                                wire:model="code"
                                wire:keydown.enter="confirmTwoFactorAuthentication"
                            />
                        </label>
                        @error('code', 'confirmTwoFactorAuthentication')
                            <p class="text-sm text-error mt-2">{{ $message }}</p>
                        @enderror
                    </div>
                @endif
            @endif

            @if ($showingRecoveryCodes)
                <div class="mt-4 max-w-xl text-sm text-base-content">
                    <p class="font-semibold">
                        {{ __('Speichere diese Wiederherstellungscodes in einem sicheren Passwort-Manager. Sie können verwendet werden, um den Zugang zu deinem Konto wiederherzustellen, falls dein Zwei-Faktor-Authentifizierungsgerät verloren geht.') }}
                    </p>
                </div>

                <div class="grid gap-1 max-w-xl mt-4 px-4 py-4 font-mono text-sm bg-base-200 text-base-content rounded-lg">
                    @foreach (json_decode(decrypt($this->user->two_factor_recovery_codes), true) as $code)
                        <div>{{ $code }}</div>
                    @endforeach
                </div>
            @endif
        @endif

        <div class="mt-5">
            @if (! $this->enabled)
                <x-confirms-password wire:then="enableTwoFactorAuthentication">
                    <x-button type="button" class="btn-primary" wire:loading.attr="disabled">
                        {{ __('Einschalten') }}
                    </x-button>
                </x-confirms-password>
            @else
                @if ($showingRecoveryCodes)
                    <x-confirms-password wire:then="regenerateRecoveryCodes">
                        <x-button class="btn-ghost me-3">
                            {{ __('Wiederherstellungscodes neu erstellen') }}
                        </x-button>
                    </x-confirms-password>
                @elseif ($showingConfirmation)
                    <x-confirms-password wire:then="confirmTwoFactorAuthentication">
                        <x-button type="button" class="btn-primary me-3" wire:loading.attr="disabled">
                            {{ __('Bestätigen') }}
                        </x-button>
                    </x-confirms-password>
                @else
                    <x-confirms-password wire:then="showRecoveryCodes">
                        <x-button class="btn-ghost me-3">
                            {{ __('Wiederherstellungscodes anzeigen') }}
                        </x-button>
                    </x-confirms-password>
                @endif

                @if ($showingConfirmation)
                    <x-confirms-password wire:then="disableTwoFactorAuthentication">
                        <x-button class="btn-ghost" wire:loading.attr="disabled">
                            {{ __('Abbrechen') }}
                        </x-button>
                    </x-confirms-password>
                @elseif ($this->user->requiresTwoFactorAuthentication())
                    <p class="mt-3 text-sm">Die Zwei-Faktor-Authentifizierung ist für Admin-Konten verpflichtend.</p>
                @else
                    <x-confirms-password wire:then="disableTwoFactorAuthentication">
                        <x-button class="btn-error" wire:loading.attr="disabled">
                            {{ __('Deaktivieren') }}
                        </x-button>
                    </x-confirms-password>
                @endif

            @endif
        </div>
</div>
