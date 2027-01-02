<x-rewards.dialog name="help" kicker="Mein Baxx-Konto" title="So funktionieren Baxx">
    <div class="rewards-guide">
        <section>
            <img src="{{ asset('images/belohnungen/verdienen.svg') }}" alt="">
            <h3>Baxx verdienen</h3>
            <p>Schließe Challenges ab oder biete Romane zum Tausch an.
                @if ($this->reviewRewardConfiguration['effective_rule']['is_active'])
                    Für Rezensionen gilt aktuell die Regel „{{ $this->reviewRewardConfiguration['effective_rule']['rule_label'] }}“.
                @else
                    Aktuell gibt es keine Baxx für neue Rezensionen.
                @endif
            </p>
        </section>
        <section>
            <img src="{{ asset('images/belohnungen/einloesen.svg') }}" alt="">
            <h3>Baxx einlösen</h3>
            <p>Du siehst vor jedem Kauf den Preis und dein Restguthaben. Erst mit deiner Bestätigung werden Baxx abgebucht.</p>
        </section>
        <section>
            <img src="{{ asset('images/belohnungen/zugang.svg') }}" alt="">
            <h3>Inhalte wiederfinden</h3>
            <p>Deine Freischaltungen bleiben dauerhaft aktiv.
                @if (\App\Services\Maddraxikon\MaddraxikonAccess::enabled())
                    Nur die Maddraxikon-Monatskarte gilt jeweils einen Monat.
                @endif
                Unter „Freigeschaltet“ findest du auch deine AG-Zugänge.</p>
        </section>
    </div>
    <button class="rewards-button" type="button" x-on:click="$refs.help.close()">Verstanden</button>
</x-rewards.dialog>
