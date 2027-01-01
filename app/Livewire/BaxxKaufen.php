<?php

namespace App\Livewire;

use App\Mail\BaxxKaufGemeldet;
use App\Models\BaxxEarningRule;
use App\Models\BaxxPackage;
use App\Models\BaxxPurchase;
use App\Models\BaxxShopSetting;
use App\Services\Baxx\BaxxPurchaseService;
use App\Services\Baxx\BaxxRulePresenter;
use App\Services\Baxx\BaxxRuleResolver;
use App\Services\CoverRatings\CoverRatingAccessService;
use App\Services\CoverRatings\CoverRatingBaxxService;
use App\Support\Navigation\NavigationContext;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class BaxxKaufen extends Component
{
    // Läuft bei jeder Anfrage: Nach dem Ausschalten endet auch eine offene Seite mit 404.
    public function boot(): void
    {
        abort_unless(BaxxShopSetting::pageIsActive(), 404);
    }

    /**
     * @return Collection<int, BaxxPackage>
     */
    #[Computed]
    public function packages(): Collection
    {
        return BaxxPackage::query()->active()->orderBy('baxx')->get();
    }

    /**
     * @return list<array{href: string, title: string, detail: string}>
     */
    #[Computed]
    public function earningExamples(): array
    {
        $examples = [[
            'href' => route('todos.index', ['filter' => 'open']),
            'title' => 'Challenge übernehmen',
            'detail' => 'Wie viele Baxx du nach der Bestätigung bekommst, steht bei der Aufgabe.',
        ]];

        $activities = [
            'rezension' => ['reviews.index', 'Rezensionen schreiben', 'Rezension', 'Rezensionen'],
            'romantausch_swap_complete' => ['romantausch.index', 'Romane tauschen', 'abgeschlossenem Tausch', 'abgeschlossene Tauschvorgänge'],
        ];
        if (config('cover-ratings.enabled') && app(CoverRatingAccessService::class)->hasMemberRole(Auth::user())) {
            $activities[CoverRatingBaxxService::ACTION_KEY] = [
                'cover-ratings.index', 'Cover bewerten', 'erstmals bewertetem Cover', 'erstmals bewertete Cover',
            ];
        }

        $rules = app(BaxxRuleResolver::class);
        $presenter = app(BaxxRulePresenter::class);
        foreach ($activities as $action => [$route, $title, $singular, $plural]) {
            $rule = $rules->resolve($action);
            if ($rule->isActive && $rule->points > 0) {
                $examples[] = [
                    'href' => route($route),
                    'title' => $title,
                    'detail' => $presenter->present($rule, $singular, $plural)['rule_label'],
                ];
            }
        }

        $examples[] = [
            'href' => route('profile.show').'#maddraxikon-account',
            'title' => 'Maddraxikon-Artikel bearbeiten',
            'detail' => config('maddraxikon.features.awards_enabled') && config('maddraxikon.features.sync_enabled')
                ? 'Im Profil siehst du, welche Beiträge deines verknüpften Wiki-Kontos zählen.'
                : 'Die Baxx-Vergabe für Wiki-Beiträge pausiert derzeit.',
        ];

        $points = BaxxEarningRule::getPointsFor('fanfiction_publish');
        if ($points > 0) {
            $examples[] = [
                'href' => route('fanfiction.index'),
                'title' => 'Fanstory zur Veröffentlichung einreichen',
                'detail' => $points.' Baxx bei der ersten Veröffentlichung.',
            ];
        }

        $examples[] = [
            'href' => route(app(NavigationContext::class)->hasCurrentEvent() ? 'veranstaltungen.aktuell' : 'termine'),
            'title' => 'An Fantreffen teilnehmen',
            'detail' => 'Vereinsmitglieder erhalten nach dem Treffen Baxx für ihre bestätigte Teilnahme.',
        ];

        return $examples;
    }

    #[Computed]
    public function pendingPurchase(): ?BaxxPurchase
    {
        return BaxxPurchase::query()->where('user_id', Auth::id())->pending()->first();
    }

    /**
     * @return Collection<int, BaxxPurchase>
     */
    #[Computed]
    public function recentPurchases(): Collection
    {
        return BaxxPurchase::query()->where('user_id', Auth::id())->latest('id')->limit(5)->get();
    }

    public function buy(int $packageId, BaxxPurchaseService $purchases): void
    {
        $this->attempt(fn (): BaxxPurchase => $purchases->start(Auth::user(), $packageId), 'Kauf angelegt');
    }

    public function report(BaxxPurchaseService $purchases): void
    {
        $purchase = $this->attempt(fn (): BaxxPurchase => $purchases->report(Auth::user()), 'Zahlung gemeldet');

        if ($purchase instanceof BaxxPurchase) {
            Mail::to(config('services.paypal.baxx_email'))->queue(new BaxxKaufGemeldet($purchase));
        }
    }

    public function cancel(BaxxPurchaseService $purchases): void
    {
        $this->attempt(fn (): BaxxPurchase => $purchases->cancelOwn(Auth::user()), 'Kauf storniert');
    }

    public function render(): View
    {
        return view('livewire.baxx-kaufen')
            ->layout('layouts.member', ['title' => 'Baxx kaufen']);
    }

    /**
     * @param  Closure(): BaxxPurchase  $action
     */
    private function attempt(Closure $action, string $success): ?BaxxPurchase
    {
        $purchase = null;

        try {
            $purchase = $action();
            $this->dispatch('toast', type: 'success', title: $success);
        } catch (ValidationException $exception) {
            $this->dispatch('toast', type: 'error', title: $exception->getMessage());
        }

        unset($this->packages, $this->pendingPurchase, $this->recentPurchases);

        return $purchase;
    }
}
