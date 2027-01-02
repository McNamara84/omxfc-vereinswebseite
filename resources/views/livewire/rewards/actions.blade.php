@if ($offer['purchased'] && ! $offer['requires_map'])
    <span class="rewards-state is-open">
        <img src="{{ asset('images/belohnungen/haken.svg') }}" alt="">
        @if ($offer['own_story'])
            Deine Geschichte
        @elseif ($offer['ag_access'])
            <span title="Zugang durch AG-Mitgliedschaft">Über deine AG</span>
        @elseif ($offer['honorary'])
            {{ $offer['map_order'] === 0 ? 'Grundzugang als Ehrenmitglied' : 'Als Ehrenmitglied' }}
        @else
            Freigeschaltet
        @endif
    </span>
    @if ($offer['feature_url'])
        <a class="rewards-button is-secondary" href="{{ $offer['feature_url'] }}"
            @if (in_array($offer['slug'], ['zeitleiste', 'bildersuche'], true)) aria-label="Öffnen · Zur {{ $offer['category'] }}" @endif>
            {{ $offer['download'] ? 'Herunterladen' : ($offer['section'] === 'maddraxiversum' ? 'Zur Karte' : 'Öffnen') }}
        </a>
    @endif
@else
    <div class="rewards-cost">
        @unless ($offer['purchased'])
            <span class="rewards-price">
                <img src="{{ asset('images/belohnungen/baxx.svg') }}" alt="">
                {{ $offer['cost_baxx'] }} Baxx
            </span>
        @endunless
        @if ($offer['upcoming'])
            <span class="rewards-state">{{ \App\Services\MaddraxiversumAccess::COMING_SOON }}</span>
        @elseif ($offer['requires_map'])
            <span class="rewards-state is-warning">{{ $offer['purchased'] ? 'Gekauft · Grundzugang fehlt' : 'Zuerst „Karte der Erde“ freischalten' }}</span>
        @elseif ($offer['wallet_unavailable'])
            <span class="rewards-state is-warning">Guthaben wird geprüft</span>
        @elseif ($offer['missing_baxx'])
            <span class="rewards-state is-warning">{{ trans_choice(':count Baxx fehlt|:count Baxx fehlen', $offer['missing_baxx']) }}</span>
        @endif
    </div>
    @if ($offer['redeemable'])
        <button type="button" class="rewards-button" aria-haspopup="dialog"
            wire:click="reviewPurchase({{ $offer['id'] }}, {{ $offer['cost_baxx'] }})"
            wire:loading.attr="disabled" wire:target="reviewPurchase, purchase">
            Freischalten<span class="sr-only"> für {{ $offer['label'] }}</span>
        </button>
    @elseif (! $offer['upcoming'] && $offer['requires_map'] && $this->mapBase)
        <a class="rewards-button is-secondary" href="{{ $section === 'maddraxiversum' ? '#grundzugang' : route('rewards.index', ['bereich' => 'maddraxiversum']).'#grundzugang' }}">Grundzugang</a>
    @elseif (! $offer['upcoming'] && ! $offer['requires_map'] && $offer['missing_baxx'])
        <a class="rewards-button is-secondary" href="{{ route('todos.index') }}" wire:navigate>Baxx verdienen</a>
    @endif
@endif
