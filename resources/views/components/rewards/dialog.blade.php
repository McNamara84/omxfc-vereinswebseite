@props(['name', 'kicker', 'title' => null])
<dialog wire:ignore.self x-ref="{{ $name }}" aria-labelledby="rewards-{{ $name }}-title"
    class="rewards-dialog" x-on:click.self="$el.close()">
    <div>
        <div class="rewards-dialog-head">
            <span class="rewards-kicker">{{ $kicker }}</span>
            <button type="button" aria-label="Schließen" x-on:click="$el.closest('dialog').close()">
                <img alt="" src="{{ asset('images/belohnungen/schliessen.svg') }}">
            </button>
        </div>
        @if ($title)
            <h2 id="rewards-{{ $name }}-title">{{ $title }}</h2>
        @endif
        {{ $slot }}
    </div>
</dialog>
