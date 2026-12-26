<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAdminTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        if ($user->hasEnabledTwoFactorAuthentication()) {
            // Ein erzwungener Schlüsseltausch würde die bisherige Bestätigung beibehalten.
            abort_if($request->routeIs('two-factor.enable') && $request->boolean('force')
                && $user->requiresTwoFactorAuthentication(), 403);

            return $next($request);
        }

        if (! $user->requiresTwoFactorAuthentication()) {
            return $next($request);
        }

        if ($request->routeIs('admin.two-factor.setup', 'two-factor.enable', 'two-factor.confirm',
            'password.confirm', 'password.confirm.store', 'logout')) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(403, 'Bitte richte zuerst die Zwei-Faktor-Authentifizierung ein.');
        }

        return redirect()->route('admin.two-factor.setup');
    }
}
