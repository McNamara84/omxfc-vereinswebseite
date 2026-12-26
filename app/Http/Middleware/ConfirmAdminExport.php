<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class ConfirmAdminExport
{
    public function handle(Request $request, Closure $next): Response
    {
        $context = [
            'user_id' => $request->user()->id,
            'route' => $request->route()->getName(),
            'ip' => $request->ip(),
        ];

        try {
            // Für jeden Export erneut prüfen, auch bei kürzlich bestätigter Sitzung.
            $request->validate(['password' => ['bail', 'required', 'string', 'current_password:web']], [
                'password.required' => 'Bitte gib dein aktuelles Passwort ein.',
                'password.current_password' => 'Das eingegebene Passwort ist falsch.',
            ]);

            $response = $next($request);
        } finally {
            if (($response ?? null) instanceof BinaryFileResponse) {
                $response->headers->set('Cache-Control', 'private, no-store');
                Log::notice('Admin-Export zum Download bereitgestellt.', $context);
            } else {
                Log::warning('Admin-Export abgelehnt oder fehlgeschlagen.', $context);
            }
        }

        return $response;
    }
}
