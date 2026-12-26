<form wire:submit="{{ $reviewing ? 'submit' : 'review' }}" class="mx-form"
    data-testid="mitglied-werden-form" data-ux-form
    x-data x-on:membership-step="$nextTick(() => $el.querySelector('h3[tabindex]').focus())">
    <x-ui.error-summary :ids="[
        'vorname' => 'membership-vorname',
        'nachname' => 'membership-nachname',
        'strasse' => 'membership-strasse',
        'hausnummer' => 'membership-hausnummer',
        'plz' => 'membership-plz',
        'stadt' => 'membership-stadt',
        'land' => 'membership-land',
        'mail' => 'membership-mail',
        'passwort' => 'membership-passwort',
        'passwort_confirmation' => 'membership-passwort_confirmation',
        'telefon' => 'membership-telefon',
        'verein_gefunden' => 'membership-verein_gefunden',
        'satzung_check' => 'satzung_check',
        'mitgliedsbeitrag' => 'mitgliedsbeitrag',
    ]" />

    <p class="mb-5 text-sm leading-relaxed">
        Der Offizielle MADDRAX Fanclub e. V. prüft deine Eingaben bereits beim Ausfüllen und verwendet sie für Antrag und Mitgliedschaft.
        Nach deiner E-Mail-Bestätigung erhalten Vorstand, Kassenwart und Administration die Antragsdaten ohne Passwort.
        Mehr zu deinen Rechten und zur Mitgliederkarte in der
        <a class="link link-primary" href="{{ route('datenschutz') }}#mitgliedsantrag" target="_blank" rel="noopener">Datenschutzerklärung (neuer Tab)</a>.
        Kontakt unter <a class="link link-primary" href="mailto:{{ config('content.kontakt.email') }}">{{ config('content.kontakt.email') }}</a>.
    </p>
    @if($reviewing)
        <div wire:key="check" class="mx-summary">
            <h3 tabindex="-1" class="mx-title">Antrag abschicken</h3>
            <dl>
                @foreach([
                    'Name' => $vorname.' '.$nachname,
                    'Anschrift' => $strasse.' '.$hausnummer,
                    'Ort' => $plz.' '.$stadt,
                    'Land' => $land,
                    'E-Mail' => $mail,
                    'Jahresbeitrag' => $mitgliedsbeitrag.' €',
                    'Telefon' => $telefon,
                    'Aufmerksam geworden durch' => $verein_gefunden,
                ] as $label => $value)
                    @if(filled($value))
                        <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                    @endif
                @endforeach
            </dl>
            <button type="button" class="mx-inline" wire:click="edit" wire:loading.attr="disabled">Angaben ändern</button>
            <p>Bei einer Änderung gibst du dein Passwort zur Sicherheit erneut ein.</p>
        </div>
    @else
        <div wire:key="fields">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-x-6">
                <h3 class="col-span-full mx-form-heading" tabindex="-1">Persönliche Angaben</h3>
                <x-input id="membership-vorname" wire:model.live.blur="vorname" name="vorname" label="Vorname" required class="w-full" autocomplete="given-name" />

                <x-input id="membership-nachname" wire:model.live.blur="nachname" name="nachname" label="Nachname" required class="w-full" autocomplete="family-name" />

                <div class="col-span-full mx-street">
                    <x-input id="membership-strasse" wire:model.live.blur="strasse" name="strasse" label="Straße" required class="w-full" autocomplete="address-line1" title="Die Straße benötigen wir für den Postversand." />
                    <x-input id="membership-hausnummer" wire:model.live.blur="hausnummer" name="hausnummer" label="Hausnummer" required class="w-full" autocomplete="address-line2" />
                </div>

                <div class="col-span-full mx-city">
                    <x-input id="membership-plz" wire:model.live.blur="plz" name="plz" label="Postleitzahl" required class="w-full" autocomplete="postal-code" />
                    <x-input id="membership-stadt" wire:model.live.blur="stadt" name="stadt" label="Stadt" required class="w-full" autocomplete="address-level2" />
                </div>

                @php
                    $landOptions = [
                        ['id' => 'Deutschland', 'name' => 'Deutschland'],
                        ['id' => 'Österreich', 'name' => 'Österreich'],
                        ['id' => 'Schweiz', 'name' => 'Schweiz'],
                    ];
                @endphp
                <div class="col-span-full mx-country">
                    <x-form-select
                        wire:model.live.blur="land"
                        id="membership-land" name="land"
                        label="Land"
                        aria-label="Land"
                        class="w-full"
                        placeholder="Bitte wählen"
                        :options="$landOptions"
                        required
                    />
                </div>
                <p class="col-span-full">Deine Anschrift nutzen wir für Vereinspost. Für die <a href="{{ route('datenschutz') }}#mitgliederkarte" class="link link-primary" target="_blank" rel="noopener">Mitgliederkarte</a> fragen wir mit Postleitzahl und Land den ungefähren Standort bei OpenStreetMap ab.</p>

                <h3 class="col-span-full mx-form-heading">Dein Zugang</h3>
                <div class="col-span-full mx-email">
                    <x-input id="membership-mail" wire:model.live.blur="mail" name="mail" label="E-Mail-Adresse" type="email" required class="w-full" autocomplete="username" title="Wird als Anmeldename für den Mitgliederbereich verwendet." />
                </div>

                <x-password id="membership-passwort" wire:model="passwort" name="passwort" label="Passwort" required class="w-full" autocomplete="new-password" hint="Mindestens 8 Zeichen." popover="Verwende mindestens 8 Zeichen und ein nur hier genutztes Passwort." />

                <x-password id="membership-passwort_confirmation" wire:model="passwort_confirmation" name="passwort_confirmation" label="Passwort wiederholen" required class="w-full" autocomplete="new-password" hint="Bitte wiederhole dein Passwort." />

                <h3 class="col-span-full mx-form-heading">Dein Jahresbeitrag</h3>
                <div class="col-span-1 md:col-span-2 w-full space-y-2" x-data="{ beitrag: @entangle('mitgliedsbeitrag') }">
                    <label for="mitgliedsbeitrag" class="pt-0 label label-text font-semibold">
                        Jahresbeitrag: <span id="beitrag-output" class="font-semibold text-primary" aria-live="polite" x-text="beitrag + '€'">{{ $mitgliedsbeitrag }}€</span>
                    </label>
                    <input
                        type="range"
                        id="mitgliedsbeitrag"
                        x-model.number="beitrag"
                        wire:model.live.blur="mitgliedsbeitrag"
                        name="mitgliedsbeitrag"
                        min="12"
                        max="120"
                        step="1"
                        class="range range-primary w-full"
                    >
                    <div class="flex justify-between"><span>12 €</span><span>120 €</span></div>
                    <p>Für das nächste Jahr kannst du deinen Beitrag im Mitgliederbereich anpassen.</p>
                </div>

                <h3 class="col-span-full mx-form-heading">Freiwillige Angaben</h3>
                <x-input id="membership-telefon" wire:model.live.blur="telefon" name="telefon" label="Handynummer (optional)" type="tel" class="w-full" autocomplete="tel" placeholder="+49 170 1234567" hint="Optional. Bitte im internationalen Format eingeben." />

                @php
                    $vereinGefundenOptions = [
                        ['id' => 'Facebook', 'name' => 'Facebook'],
                        ['id' => 'Instagram', 'name' => 'Instagram'],
                        ['id' => 'Leserkontaktseite', 'name' => 'Leserkontaktseite'],
                        ['id' => 'Befreundete Person', 'name' => 'Befreundete Person'],
                        ['id' => 'Fantreffen/MaddraxCon', 'name' => 'Fantreffen/MaddraxCon'],
                        ['id' => 'Google', 'name' => 'Google'],
                        ['id' => 'Sonstiges', 'name' => 'Sonstiges'],
                    ];
                @endphp
                <x-form-select
                    wire:model.live.blur="verein_gefunden"
                    id="membership-verein_gefunden" name="verein_gefunden"
                    label="Wie hast du von uns erfahren? (optional)"
                    aria-label="Wie hast du von uns erfahren?"
                    class="w-full"
                    placeholder="Bitte auswählen"
                    :options="$vereinGefundenOptions"
                />
            </div>
        </div>
    @endif
    <label class="mx-consent">
        <input type="checkbox" wire:model="satzung_check" id="satzung_check" name="satzung_check"
            data-testid="mitglied-satzung-check" class="checkbox" required>
        <span>Ich habe die <a href="{{ route('satzung') }}" target="_blank" rel="noopener">Satzung</a> gelesen und bin mit ihr einverstanden.</span>
    </label>
    @error('satzung_check') <p class="text-error">{{ $message }}</p> @enderror
    <button type="submit" data-testid="mitglied-submit" class="mx-cta" x-bind:disabled="!$wire.satzung_check" @disabled(!$satzung_check)
        wire:loading.attr="disabled" wire:target="review,submit" aria-describedby="membership-consent-help">
        {{ $reviewing ? 'Antrag absenden' : 'Antrag prüfen' }}
    </button>
    <p id="membership-consent-help" aria-live="polite">
        <span x-show="!$wire.satzung_check">Bestätige die Satzung, um fortzufahren.</span>
        <span x-show="$wire.satzung_check" x-cloak>{{ $reviewing ? 'Nach dem Absenden erhältst du eine E-Mail zur Bestätigung deiner Adresse.' : 'Im nächsten Schritt kannst du deine Angaben prüfen und korrigieren.' }}</span>
    </p>
</form>
