@php
    $hero = data_get($donationPage, 'hero', []);
    $impactSection = data_get($donationPage, 'impact', []);
    $transparencySection = data_get($donationPage, 'transparency', []);
    $paypalSection = data_get($donationPage, 'paypal', []);
@endphp

<x-app-layout title="Spenden – Offizieller MADDRAX Fanclub e. V." description="Unterstütze unseren Fanclub finanziell für Fantreffen, Projekte und Serverkosten.">
    <x-einschlag.banner title="Spenden" art="spenden">
        {{ data_get($hero, 'description') }}
    </x-einschlag.banner>

    <div class="mx-frame mx-story mx-spenden">

        <section class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(20rem,0.82fr)] xl:items-start">
            <div class="space-y-6">
                <x-ui.panel :title="data_get($impactSection, 'title')" :description="data_get($impactSection, 'description')">
                    <div class="mx-impacts">
                        @foreach(data_get($impactSection, 'items', []) as $punkt)
                            <article class="rounded-3xl border border-base-content/10 bg-base-100/72 p-5">
                        <img alt="" src="{{ asset('images/einschlag/icons/'.(['heart','server','books'][$loop->index] ?? 'heart').'.svg') }}">
                                <p class="text-[0.68rem] font-semibold uppercase tracking-[0.24em] text-base-content/75">{{ $punkt['eyebrow'] }}</p>
                                <h2 class="mt-2 font-display text-xl font-semibold tracking-tight text-base-content">{{ $punkt['title'] }}</h2>
                                <p class="mt-2 text-sm leading-relaxed text-base-content/72">{{ $punkt['description'] }}</p>
                            </article>
                        @endforeach
                    </div>
                </x-ui.panel>

                <x-ui.panel :title="data_get($transparencySection, 'title')" :description="data_get($transparencySection, 'description')">
                    <ul class="grid gap-3">
                        @foreach(data_get($transparencySection, 'items', []) as $hinweis)
                            <li class="flex items-start gap-3 rounded-xl border border-base-content/10 bg-base-100/72 px-4 py-3 text-sm leading-relaxed text-base-content/78">
                                <span class="mt-0.5 inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary/12 text-primary">{{ $loop->iteration }}</span>
                                <span>
                                    @if(isset($hinweis['email']))
                                        {{ $hinweis['prefix'] }}<a href="mailto:{{ $hinweis['email'] }}" class="link link-primary font-semibold">{{ $hinweis['email'] }}</a>{{ $hinweis['suffix'] }}
                                    @else
                                        {{ $hinweis['text'] }}
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </x-ui.panel>
            </div>

            <div class="xl:sticky xl:top-6">
                <x-ui.panel :title="data_get($paypalSection, 'title')" :description="data_get($paypalSection, 'description')">
                    <form action="https://www.paypal.com/donate" method="post" target="_top" class="flex flex-col items-center gap-4 text-center">
                        <input type="hidden" name="business" value="{{ data_get($paypalSection, 'business') }}" />
                        <input type="hidden" name="no_recurring" value="0" />
                        <input type="hidden" name="currency_code" value="EUR" />
                        <button class="mx-cta" name="submit" type="submit">Mit PayPal spenden</button>
                        <p class="max-w-sm text-sm leading-relaxed text-base-content/72">
                            {{ data_get($paypalSection, 'footer') }}
                        </p>
                    </form>
                </x-ui.panel>
            </div>
        </section>
    </div>
    <x-einschlag.more />
</x-app-layout>
