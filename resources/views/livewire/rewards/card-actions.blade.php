@php($card = $offer['card'])
@if ($offer['purchased'])
    <span class="rewards-state is-open">
        <img src="{{ asset('images/belohnungen/haken.svg') }}" alt="">
        @if ($offer['ag_access'])
            <span title="Zugang durch AG-Mitgliedschaft">Über deine AG</span>
        @elseif ($offer['honorary'])
            Als Ehrenmitglied
        @elseif ($card['free'])
            Freier Zugang als aktiver Autor
        @else
            Gültig bis {{ $card['valid_until']->format('d.m.Y') }}
        @endif
    </span>
@endif
@unless ($card['free'] && $offer['purchased'])
    <div class="rewards-cost">
        <span class="rewards-price">
            <img src="{{ asset('images/belohnungen/baxx.svg') }}" alt="">
            {{ $offer['cost_baxx'] }} Baxx
        </span>
        @if ($card['needs_link'])
            <span class="rewards-state is-warning">Verknüpfe zuerst dein Maddraxikon-Konto</span>
        @elseif ($offer['wallet_unavailable'])
            <span class="rewards-state is-warning">Guthaben wird geprüft</span>
        @elseif ($offer['missing_baxx'])
            <span class="rewards-state is-warning">{{ trans_choice(':count Baxx fehlt|:count Baxx fehlen', $offer['missing_baxx']) }}</span>
        @endif
    </div>
@endunless
@if ($card['needs_link'])
    <a class="rewards-button is-secondary" href="{{ route('profile.show') }}#maddraxikon-account">Konto verknüpfen</a>
@elseif ($offer['redeemable'])
    <button type="button" class="rewards-button" aria-haspopup="dialog"
        wire:click="reviewPurchase({{ $offer['id'] }}, {{ $offer['cost_baxx'] }})"
        wire:loading.attr="disabled" wire:target="reviewPurchase, purchase">
        {{ $offer['purchased'] ? 'Um einen Monat verlängern' : 'Freischalten' }}<span class="sr-only"> für {{ $offer['label'] }}</span>
    </button>
@elseif ($offer['missing_baxx'] && ! $offer['purchased'])
    <a class="rewards-button is-secondary" href="{{ route('todos.index') }}" wire:navigate>Baxx verdienen</a>
@endif
@if ($offer['feature_url'])
    <a class="rewards-button is-secondary" href="{{ $offer['feature_url'] }}">Zum Maddraxikon</a>
@endif
