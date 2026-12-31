@props(['name', 'title', 'kicker'])
<dialog x-ref="{{ $name }}" aria-labelledby="preview-{{ $name }}" class="mx-preview-dialog mx-preview-dialog--{{ $name }}"
    x-on:click.self="$el.close()" @if ($name === 'world') x-on:close="$refs.routes.reset()" @endif>
    <div>
        <header>
            <div>
                <p class="mx-kicker">{{ $kicker }}</p>
                <button type="button" aria-label="Schließen" x-on:click="$refs.{{ $name }}.close()">
                    <img alt="" src="{{ asset('images/einschlag/icons/close.svg') }}">
                </button>
            </div>
            <h2 id="preview-{{ $name }}">{{ $title }}</h2>
        </header>
        {{ $slot }}
        <footer>
            @if ($name === 'baxx')
                <button type="button" class="mx-inline" x-on:click="$refs.baxx.close()">Zur Übersicht</button>
                <a href="{{ route('baxx') }}">Mehr zu Baxx</a>
            @else
                <button type="button" class="mx-inline"
                    x-on:click="$refs.{{ $name }}.close(); $refs.baxx.showModal()">So funktionieren Baxx</button>
                @if ($name === 'timeline')
                    <a href="{{ route('zeitleiste.preview') }}">Zur Zeitleiste</a>
                @endif
            @endif
        </footer>
    </div>
</dialog>
