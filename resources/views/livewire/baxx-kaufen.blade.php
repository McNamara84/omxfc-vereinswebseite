<x-member-page class="space-y-6">
    <x-ui.page-header
        title="Baxx kaufen"
        description="Dir fehlen Baxx für eine Belohnung? Du kannst sie selbst verdienen oder hier dazukaufen. Mit deinem Kauf unterstützt du den Verein."
        data-testid="page-header"
    />

    <div class="grid items-start gap-6 @min-[900px]/workspace:grid-cols-[minmax(0,2fr)_minmax(0,1fr)] @min-[900px]/workspace:grid-rows-[auto_1fr]">
        <div class="min-w-0 space-y-6">
            @if($this->pendingPurchase)
                @php($purchase = $this->pendingPurchase)
                <x-ui.panel title="Dein Kauf {{ $purchase->number }}: {{ $purchase->label }}" wire:key="pending-{{ $purchase->id }}" data-testid="baxx-pending">
                    @if($purchase->status === \App\Enums\BaxxPurchaseStatus::Open)
                        <ol class="list-decimal space-y-5 pl-5">
                            <li>
                                Zahle {{ \App\Support\Euro::format($purchase->price_cents) }} über PayPal.
                                <div class="mt-2">
                                    <a href="{{ \App\Support\PayPalMe::url($purchase->price_cents) }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary" data-testid="baxx-paypal">
                                        Mit PayPal bezahlen
                                        <x-icon name="o-arrow-top-right-on-square" class="h-4 w-4" />
                                        <span class="sr-only">(öffnet in neuem Tab)</span>
                                    </a>
                                </div>
                            </li>
                            <li>Gib dabei „<strong>{{ $purchase->number }}</strong>“ als Mitteilung an.</li>
                            <li>
                                Melde uns danach die Zahlung.
                                <div class="mt-2">
                                    <x-button label="Ich habe bezahlt" icon="o-check" class="btn-primary" wire:click="report" wire:loading.attr="disabled" spinner="report" data-testid="baxx-report" />
                                </div>
                            </li>
                        </ol>
                        <div class="mt-6 border-t border-base-content/10 pt-4">
                            <x-button
                                label="Kauf stornieren"
                                class="btn-ghost btn-sm"
                                wire:click="cancel"
                                wire:confirm="Kauf wirklich stornieren? Falls du schon bezahlt hast, klicke stattdessen auf „Ich habe bezahlt“."
                                spinner="cancel"
                                data-testid="baxx-cancel"
                            />
                        </div>
                    @else
                        <p role="status">
                            Danke! Wir prüfen die Zahlung für {{ $purchase->number }}. Du bekommst eine Mail, sobald
                            {{ $purchase->baxx === 1 ? 'dein Baxx gutgeschrieben ist' : "deine {$purchase->baxx} Baxx gutgeschrieben sind" }}.
                        </p>
                    @endif
                </x-ui.panel>
            @elseif($this->packages->isEmpty())
                <x-ui.empty-state description="Zurzeit gibt es keine Pakete." />
            @else
                @php($singlePriceCents = $this->packages->firstWhere('baxx', 1)?->price_cents)
                <ul class="grid gap-4 sm:grid-cols-2" aria-label="Pakete">
                    @foreach($this->packages as $package)
                        @php($savings = $package->savingsPercent($singlePriceCents))
                        <li wire:key="package-{{ $package->id }}">
                            <x-ui.panel class="flex h-full flex-col items-start" data-testid="baxx-package">
                                <div class="flex min-h-[1.8125rem] w-full flex-wrap items-center justify-between gap-2">
                                    <h2 class="font-display text-2xl font-semibold text-primary">{{ $package->baxx }} Baxx</h2>
                                    @if($savings > 0)
                                        <span class="mx-baxx-saving">
                                            <span class="sr-only">Gegenüber dem Einzelkauf </span>{{ $savings }} % gespart!
                                        </span>
                                    @endif
                                </div>
                                <p class="mb-4 mt-1 flex flex-wrap items-baseline gap-x-2 text-lg tabular-nums">
                                    <span>{{ \App\Support\Euro::format($package->price_cents) }}</span>
                                    @if($package->baxx > 1)
                                        <span class="text-sm text-(color:--omxfc-muted)">
                                            <span aria-hidden="true" class="mr-2">·</span>{{ $package->formattedUnitPrice() }} pro Baxx
                                        </span>
                                    @endif
                                </p>
                                <x-button
                                    label="Kaufen"
                                    class="btn-primary mt-auto"
                                    aria-label="{{ $package->label }} kaufen"
                                    wire:click="buy({{ $package->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="buy"
                                />
                            </x-ui.panel>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if($this->recentPurchases->isNotEmpty())
                <x-ui.panel title="Deine letzten Käufe" data-testid="baxx-recent">
                    <ul class="divide-y divide-base-300">
                        @foreach($this->recentPurchases as $recent)
                            <li wire:key="recent-{{ $recent->id }}" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-3 text-sm">
                                <span>
                                    <strong>{{ $recent->number }}</strong> · {{ $recent->label }}
                                    <span class="block text-base-content/75">{{ $recent->created_at->format('d.m.Y') }}</span>
                                </span>
                                <x-baxx-purchase-status :status="$recent->status" />
                            </li>
                        @endforeach
                    </ul>
                </x-ui.panel>
            @endif
        </div>

        <aside class="min-w-0 @min-[900px]/workspace:row-span-2">
            <x-ui.panel data-testid="baxx-earn">
                <h2>Baxx selbst verdienen</h2>
                @foreach($this->earningExamples as $example)
                    <a class="mx-row-link" href="{{ $example['href'] }}" wire:navigate>
                        <span>
                            {{ $example['title'] }}
                            <span class="block text-sm font-normal text-(color:--omxfc-muted)">{{ $example['detail'] }}</span>
                        </span>
                    </a>
                @endforeach
                <p class="pt-3 text-sm text-(color:--omxfc-muted)">u. v. m.</p>
            </x-ui.panel>
        </aside>

        <x-ui.panel title="Gut zu wissen">
            <ul class="list-disc space-y-3 pl-5 text-sm">
                <li>Gekaufte Baxx gibst du aus wie verdiente. Für Rangliste und Meilensteine zählen sie nicht.</li>
                <li>Für den Kauf gibt es keine Zuwendungsbestätigung.</li>
                <li>Fragen? <a class="link wrap-anywhere" href="mailto:{{ config('services.paypal.baxx_email') }}">{{ config('services.paypal.baxx_email') }}</a></li>
            </ul>
        </x-ui.panel>
    </div>
</x-member-page>
