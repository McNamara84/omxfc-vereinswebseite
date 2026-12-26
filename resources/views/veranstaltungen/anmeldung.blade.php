<form method="POST" action="{{ route('veranstaltungen.anmeldung.store', $veranstaltung) }}" id="fantreffen-form"
    x-data="{
        reviewing: false,
        person: '', email: '', mobile: '', items: [], total: '',
        review(form) {
            const data = new FormData(form);
            this.person = [data.get('vorname'), data.get('nachname')].join(' ');
            this.email = data.get('email');
            this.mobile = data.get('mobile');
            this.items = [];
            let cents = Number(form.dataset.fee);
            const euro = new Intl.NumberFormat('de-DE', { style: 'currency', currency: 'EUR' });
            for (const row of form.querySelectorAll('[data-item]')) {
                if (!row.querySelector('input').checked) continue;
                const variant = row.querySelector('select')?.selectedOptions[0]?.textContent;
                const price = Number(row.dataset.price);
                this.items.push({ name: row.dataset.item + (variant ? ' · ' + variant : ''), amount: euro.format(price / 100) });
                cents += price;
            }
            this.total = euro.format(cents / 100);
            this.reviewing = true;
            this.$nextTick(() => this.$refs.summaryHeading.focus());
        }
    }"
    data-fee="{{ (int) round($teilnahmegebuehr * 100) }}"
    x-on:submit="if (!reviewing) { $event.preventDefault(); review($el) }">
    @csrf

    <div aria-hidden="true" style="position:absolute;left:-9999px;top:-9999px;">
        <label for="website">Website</label>
        <input type="text" name="website" id="website" value="" tabindex="-1" autocomplete="off" />
    </div>

    <input type="hidden" name="_form_token" value="{{ old('_form_token', $formLoadedAt) }}" />

    <div class="space-y-4" x-bind:hidden="reviewing">
        <h3 x-ref="edit" tabindex="-1">{{ $user ? 'Mit Vereinsprofil anmelden' : 'Als Gast anmelden' }}</h3>
        @guest
            <x-alert icon="o-information-circle" class="alert-info mb-4">
                Wenn du Mitglied bist, kannst du dich nach dem Login direkt mit deinen Profildaten anmelden.
            </x-alert>
        @else
            <x-alert icon="o-user-circle" class="alert-success mb-4">
                Angemeldet als {{ $user->vorname }} {{ $user->nachname }}.
            </x-alert>
        @endguest
        @guest
            <label class="form-control w-full">
                <span class="label-text mb-1 block text-sm font-medium">Vorname</span>
                <input name="vorname" value="{{ old('vorname') }}" required class="input input-bordered w-full" data-testid="fantreffen-vorname" />
            </label>

            <label class="form-control w-full">
                <span class="label-text mb-1 block text-sm font-medium">Nachname</span>
                <input name="nachname" value="{{ old('nachname') }}" required class="input input-bordered w-full" data-testid="fantreffen-nachname" />
            </label>

            <label class="form-control w-full">
                <span class="label-text mb-1 block text-sm font-medium">E-Mail</span>
                <input type="email" name="email" value="{{ old('email') }}" required class="input input-bordered w-full" data-testid="fantreffen-email" />
            </label>
        @endguest

        <label class="form-control w-full">
            <span class="label-text mb-1 block text-sm font-medium">Mobilnummer</span>
            <input name="mobile" value="{{ old('mobile') }}" class="input input-bordered w-full" />
        </label>

        @if ($merchArtikel->isNotEmpty())
            @php($submittedMerch = old('merch', []))

            <div class="space-y-3">
                @if ($tshirtDeadlineFormatted && $merchBestellbar)
                    <x-fantreffen-tshirt-deadline-notice
                        :tshirtDeadlinePassed="$tshirtDeadlinePassed"
                        :tshirtDeadlineFormatted="$tshirtDeadlineFormatted"
                        :daysUntilDeadline="$daysUntilDeadline"
                        variant="prominent"
                    />
                @elseif (! $merchBestellbar)
                    <x-alert icon="o-clock" class="alert-warning">
                        Die Bestellfrist für zusätzliches Merchandise ist abgelaufen.
                    </x-alert>
                @endif

                @if ($merchBestellbar)
                    <div class="space-y-3">
                        <p class="text-sm font-semibold text-base-content">Zusätzliches Merchandise</p>

                        @foreach ($merchArtikel as $artikel)
                            @php($isLegacyTshirt = mb_strtolower($artikel->bezeichnung) === 't-shirt')
                            @php($isSelected = (bool) data_get($submittedMerch, $artikel->id.'.selected', $isLegacyTshirt ? old('tshirt_bestellt', false) : false))
                            @php($selectedVariant = data_get($submittedMerch, $artikel->id.'.variant_id', $isLegacyTshirt ? old('tshirt_groesse') : null))
                            @php($selectedVariantValue = is_scalar($selectedVariant) ? (string) $selectedVariant : null)
                            @php($displayName = $isLegacyTshirt ? 'Event-T-Shirt' : $artikel->bezeichnung)

                            <div x-data="{ selected: @js($isSelected) }" data-item="{{ $displayName }}" data-price="{{ (int) round($artikel->preis * 100) }}" class="border border-base-300 p-3 space-y-3">
                                <label class="flex items-start gap-3">
                                    <input
                                        type="checkbox"
                                        name="merch[{{ $artikel->id }}][selected]"
                                        value="1"
                                        x-model="selected"
                                        class="checkbox mt-1"
                                        @if ($isLegacyTshirt) data-testid="fantreffen-tshirt-checkbox" @endif
                                    />
                                    <span class="flex-1">
                                        <span class="block font-medium">{{ $displayName }} bestellen</span>
                                        <span class="block text-sm text-base-content/70">{{ number_format((float) $artikel->preis, 2, ',', '.') }} €</span>
                                        @if ($artikel->beschreibung)
                                            <span class="mt-1 block text-sm text-base-content/75">{{ $artikel->beschreibung }}</span>
                                        @endif
                                    </span>
                                </label>

                                @if ($artikel->requiresVariant())
                                    <div x-show="selected" x-cloak @if ($isLegacyTshirt) data-testid="fantreffen-tshirt-container" @endif>
                                        <label class="form-control w-full">
                                            <span class="label-text mb-1 block text-sm font-medium">Variante</span>
                                            <select
                                                name="merch[{{ $artikel->id }}][variant_id]"
                                                class="select select-bordered w-full"
                                                :required="selected"
                                                @if ($isLegacyTshirt) data-testid="fantreffen-tshirt-groesse" @endif
                                            >
                                                <option value="">Bitte wählen</option>
                                                @foreach ($artikel->varianten as $variante)
                                                    <option value="{{ $variante->id }}" @selected($selectedVariantValue !== null && ($selectedVariantValue === (string) $variante->id || $selectedVariantValue === (string) $variante->bezeichnung))>{{ $variante->bezeichnung }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        @if ($veranstaltung->zahlung_aktiv || $merchArtikel->isNotEmpty())
            <div class="bg-base-200/80 p-4 text-sm text-base-content/75">
                @if ($veranstaltung->zahlung_aktiv)
                    <p>Mitglieder: kostenlose Teilnahme</p>
                    <p>Gäste: {{ number_format((float) $veranstaltung->gastgebuehr, 2, ',', '.') }} € Teilnahmegebühr</p>
                @endif
                @if ($merchArtikel->isNotEmpty())
                    <p>Merchandise wird zusätzlich gemäß Auswahl berechnet.</p>
                @endif
            </div>
        @endif
    </div>
    <div x-cloak x-bind:hidden="!reviewing" data-testid="fantreffen-review">
        <h3 x-ref="summaryHeading" tabindex="-1">Anmeldung prüfen</h3>
        <dl class="mx-order">
            @auth
                <div><dt>Name</dt><dd>{{ $user->vorname }} {{ $user->nachname }}</dd></div>
                <div><dt>E-Mail</dt><dd>{{ $user->email }}</dd></div>
            @else
                <div><dt>Name</dt><dd x-text="person"></dd></div>
                <div><dt>E-Mail</dt><dd x-text="email"></dd></div>
            @endauth
            <div x-show="mobile"><dt>Mobilnummer</dt><dd x-text="mobile"></dd></div>
            <div><dt>Teilnahme</dt><dd>{{ number_format($teilnahmegebuehr, 2, ',', '.') }} €</dd></div>
            <template x-for="(item, index) in items" x-bind:key="index">
                <div><dt x-text="item.name"></dt><dd x-text="item.amount"></dd></div>
            </template>
            <div><dt>Gesamt</dt><dd x-text="total"></dd></div>
        </dl>
        <button type="button" class="mx-inline" x-on:click="reviewing = false; $nextTick(() => $refs.edit.focus())">Angaben ändern</button>
    </div>
    <p class="mt-4 text-sm leading-relaxed">
        Wie wir deine Anmeldung und eventuelle Bestellungen bearbeiten, erfährst du in der
        <a class="link link-primary" href="{{ route('datenschutz') }}#veranstaltungen" target="_blank" rel="noopener">Datenschutzerklärung (neuer Tab)</a>.
    </p>
    <button type="submit" class="mx-cta mt-6 w-full" data-testid="fantreffen-submit"
        x-text="reviewing ? 'Verbindlich anmelden' : 'Anmeldung prüfen'">Jetzt anmelden</button>
</form>
