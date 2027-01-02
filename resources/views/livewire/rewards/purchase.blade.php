<x-rewards.dialog name="purchase" :kicker="$paid === null ? 'Kauf bestätigen' : 'Mein Baxx-Konto'">
    @if ($reviewId !== null)
        @php($selected = $this->offers->get($reviewId))
        @if (! $selected)
            <h2 id="rewards-purchase-title">Nicht verfügbar</h2>
            <p role="alert">Diese Belohnung ist derzeit nicht verfügbar.</p>
            <button type="button" class="rewards-button" x-on:click="$refs.purchase.close()">Zurück zur Auswahl</button>
        @elseif ($paid !== null)
            <div class="rewards-success" wire:key="purchased-{{ $reviewId }}">
                <h2 id="rewards-purchase-title" x-ref="successHeading" tabindex="-1">
                    <span><img src="{{ asset('images/belohnungen/erfolg.svg') }}" alt=""></span>
                    Freigeschaltet
                </h2>
                <h3>{{ $selected['label'] }}</h3>
                @if ($selected['card'])
                    <p>Dein Zugang gilt bis {{ $selected['card']['valid_until']?->format('d.m.Y') }}. Die Freischaltung im Maddraxikon dauert höchstens fünf Minuten.</p>
                @else
                    <p>Du findest den Inhalt jederzeit unter „Freigeschaltet“.</p>
                @endif
                <dl class="rewards-totals">
                    <div><dt>Ausgegeben</dt><dd>{{ $paid }} Baxx</dd></div>
                    <div><dt>Neues Guthaben</dt><dd>{{ $this->hasAvailableWallet ? $this->availableBaxx.' Baxx' : 'Wird geprüft' }}</dd></div>
                </dl>
                @if ($selected['feature_url'])
                    <a class="rewards-button" href="{{ $selected['feature_url'] }}">{{ $selected['download'] ? 'Herunterladen' : ($selected['card'] ? 'Zum Maddraxikon' : 'Inhalt öffnen') }}</a>
                @endif
                <button class="rewards-button is-secondary" type="button" x-on:click="$refs.purchase.close()">Weiterstöbern</button>
            </div>
        @else
            <div class="rewards-review" wire:key="review-{{ $reviewId }}">
                <img class="rewards-preview" src="{{ asset('images/'.$selected['image'].'.webp') }}" alt="">
                <h2 id="rewards-purchase-title">{{ $selected['label'] }}</h2>
                <p>{{ $selected['description'] ?: 'Einmal freischalten und dauerhaft nutzen.' }}</p>
                @if ($selected['card'] && $selected['redeemable'])
                    <p>
                        {{ $selected['card']['valid_until'] ? 'Verlängert deinen Zugang' : 'Du bekommst Zugang' }} bis {{ $selected['card']['extended_until']->format('d.m.Y') }}.
                        Dein Zugang und sein Enddatum werden an das Maddraxikon übertragen.
                    </p>
                @endif
                @if ($purchaseError)
                    <p class="rewards-note" role="alert">{{ $purchaseError }}</p>
                @endif
                @if ($selected['redeemable'])
                    <dl class="rewards-totals">
                        <div><dt>Verfügbar</dt><dd>{{ $this->availableBaxx }} Baxx</dd></div>
                        <div><dt>Preis</dt><dd>{{ $selected['cost_baxx'] }} Baxx</dd></div>
                        <div><dt>Danach verfügbar</dt><dd>{{ $this->availableBaxx - $selected['cost_baxx'] }} Baxx</dd></div>
                    </dl>
                @else
                    <p class="is-warning" role="status">
                        @if ($selected['purchased'])
                            Bereits freigeschaltet
                        @elseif ($selected['wallet_unavailable'])
                            Dein Guthaben wird geprüft.
                        @elseif ($selected['missing_baxx'])
                            {{ trans_choice(':count Baxx fehlt|:count Baxx fehlen', $selected['missing_baxx']) }}.
                        @else
                            Diese Belohnung kannst du derzeit nicht freischalten.
                        @endif
                    </p>
                @endif
                <div class="rewards-review-actions">
                    @if ($selected['redeemable'])
                        <button class="rewards-button" type="button" wire:loading.attr="disabled"
                            wire:click="purchase({{ $reviewId }}, {{ $selected['cost_baxx'] }})">{{ ($selected['card']['valid_until'] ?? null) ? 'Jetzt verlängern' : 'Jetzt freischalten' }}</button>
                    @endif
                    <button class="rewards-button is-secondary" type="button" wire:loading.attr="disabled"
                        x-on:click="$refs.purchase.close()">Abbrechen</button>
                </div>
            </div>
        @endif
    @endif
</x-rewards.dialog>
