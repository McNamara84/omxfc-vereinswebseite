<div id="bilanz" class="rewards-wallet">
    <div>
        <section class="rewards-box">
            <h2 class="rewards-heading">Meine Bilanz</h2>
            <dl class="rewards-totals">
                <div><dt>Verdient</dt><dd>{{ $this->earnedBaxx }} Baxx</dd></div>
                @if ($this->purchasedBaxx > 0)
                    <div><dt>Gekauft</dt><dd>{{ $this->purchasedBaxx }} Baxx</dd></div>
                @endif
                @if ($this->hasAvailableWallet)
                    <div><dt>Ausgegeben</dt><dd>{{ $this->spentBaxx }} Baxx</dd></div>
                    <div><dt>Verfügbar</dt><dd>{{ $this->availableBaxx }} Baxx</dd></div>
                @endif
            </dl>
            <div class="rewards-wallet-actions">
                <a class="rewards-button" href="{{ route('todos.index') }}" wire:navigate>Baxx verdienen</a>
                @if ($this->shopIsActive)
                    <a class="rewards-button is-secondary" href="{{ route('baxx-kaufen') }}" wire:navigate>Baxx kaufen</a>
                @endif
            </div>
        </section>
        @if ($this->reviewRewardConfiguration['prominent_special_offer'])
            <x-review-baxx-special-offer :offer="$this->reviewRewardConfiguration['prominent_special_offer']" />
        @endif
    </div>

    <section class="rewards-box">
        <h2 class="rewards-heading">Kontobewegungen</h2>
        <p>Die letzten 20 Buchungen im Vereinskonto</p>
        <ol class="rewards-movements">
            @forelse ($this->movements as $movement)
                <li>
                    <div>
                        <time datetime="{{ $movement['at']?->format('Y-m-d') }}">{{ $movement['at']?->format('d.m.Y') }}</time>
                        {{ $movement['label'] }}
                    </div>
                    <strong @class(['is-open' => $movement['amount'] > 0])>{{ sprintf('%+d', $movement['amount']) }} Baxx</strong>
                </li>
            @empty
                <li>Noch keine Buchungen.</li>
            @endforelse
        </ol>
    </section>
</div>
