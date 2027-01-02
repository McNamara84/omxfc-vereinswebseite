<x-member-layout>
    <x-member-page class="karten">
        <header data-testid="page-header">
            <h1>Karten</h1>
            <p>Die Welt von MADDRAX im Jahr 2557.</p>
        </header>
        <ul role="list" data-testid="karten">
            <li class="karten-erde">
                <img src="{{ asset('images/einschlag/mapdrax.webp') }}" alt="" width="2048" height="2048">
                <div>
                    <h2><a href="{{ route('karten.erde.index') }}">Die Erde im Jahr 2557</a></h2>
                    <p>Erkunde die Weltkarte und folge Matt und Aruula auf ihren Reisen.</p>
                    <p class="karten-stand">
                        @if ($unlocked)
                            Freigeschaltet
                        @elseif ($price !== null)
                            Grundzugang für {{ $price }} Baxx
                        @else
                            Zurzeit nicht erhältlich
                        @endif
                    </p>
                </div>
            </li>
            @foreach (['mond' => 'Der Mond im Jahr 2557', 'mars' => 'Der Mars im Jahr 2557', 'novis' => 'Novis im Jahr 2557'] as $key => $title)
                <li class="karten-folgt">
                    <span class="karten-kugel" data-kugel="{{ $key }}" aria-hidden="true"></span>
                    <div>
                        <h2>{{ $title }}</h2>
                        <p class="karten-stand">Folgt</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </x-member-page>
</x-member-layout>
