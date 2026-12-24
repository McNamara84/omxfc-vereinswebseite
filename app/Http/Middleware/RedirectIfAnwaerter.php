<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAnwaerter
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $team = $user->currentTeam;

        if ($team && $team->hasUserWithRole($user, Role::Anwaerter->value)) {
            auth()->logout();

            return (new RedirectResponse(route('login')))
                ->setSession($request->session())
                ->with('application_pending', true)
                ->withErrors('Dein Mitgliedschaftsantrag wird derzeit noch bearbeitet. Wir benachrichtigen dich per E-Mail, sobald du freigeschaltet wurdest.');
        }

        return $next($request);
    }
}
