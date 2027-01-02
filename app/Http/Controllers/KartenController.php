<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Reward;
use App\Services\MaddraxiversumAccess;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class KartenController extends Controller
{
    public function index(Request $request): View
    {
        $unlocked = MaddraxiversumAccess::forUser($request->user())->hasAccess;

        return view('karten.index', [
            'unlocked' => $unlocked,
            'price' => $unlocked ? null : Reward::active()->where('slug', MaddraxiversumAccess::BASE)->value('cost_baxx'),
        ]);
    }

    /** Status 308 behält die Methode bei, falls ein Kauf noch aus einem alten Tab kommt. */
    public function formerEarth(Request $request): RedirectResponse
    {
        // Unterpfad und Parameter unverändert übernehmen, damit Prüflinks ihre Kodierung behalten.
        $rest = Str::after($request->getRequestUri(), '/maddraxiversum');

        return redirect()->to(route('karten.erde.index').$rest, 308);
    }
}
