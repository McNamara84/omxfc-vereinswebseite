<?php

use App\Http\Middleware\AssignLogCorrelationId;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureAdminOrVorstand;
use App\Http\Middleware\EnsureHoerbuchAccess;
use App\Http\Middleware\EnsureHoerbuchManage;
use App\Http\Middleware\EnsureMaddraxikonAdmin;
use App\Http\Middleware\EnsureMaddraxikonEligible;
use App\Http\Middleware\EnsureVorstand;
use App\Http\Middleware\EnsureVorstandOrKassenwart;
use App\Http\Middleware\LogPageVisit;
use App\Http\Middleware\RedirectIfAnwaerter;
use App\Http\Middleware\RequireAdminTwoFactor;
use App\Http\Middleware\ResetMembershipContext;
use App\Http\Middleware\SecureMaddraxikonOAuthCallbackResponse;
use App\Http\Middleware\TrackWebsiteFeedbackSession;
use App\Http\Middleware\UpdateLastActivity;
use App\Services\ErrorReporting\ErrorIncidentReporter;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\ThrottleRequests;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->prepend(ResetMembershipContext::class);
        $middleware->prepend(AssignLogCorrelationId::class);

        // Trusted Proxies konfigurierbar via ENV (Default: '*' für Docker-Setup)
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '*'));

        // Globale Middleware hier registrieren (für alle Requests)
        $middleware->alias([
            'redirect.if.anwaerter' => RedirectIfAnwaerter::class,
            'admin' => EnsureAdmin::class,
            'vorstand' => EnsureVorstand::class,
            'admin-or-vorstand' => EnsureAdminOrVorstand::class,
            'vorstand-or-kassenwart' => EnsureVorstandOrKassenwart::class,
            'hoerbuch-access' => EnsureHoerbuchAccess::class,
            'hoerbuch-manage' => EnsureHoerbuchManage::class,
            'maddraxikon.admin' => EnsureMaddraxikonAdmin::class,
            'maddraxikon.eligible' => EnsureMaddraxikonEligible::class,
        ]);
        $middleware->prependToPriorityList(
            ThrottleRequests::class,
            SecureMaddraxikonOAuthCallbackResponse::class,
        );
        $middleware->prependToPriorityList(ThrottleRequests::class, RequireAdminTwoFactor::class);
        $middleware->appendToGroup('web', RequireAdminTwoFactor::class);
        $middleware->appendToGroup('web', UpdateLastActivity::class);
        $middleware->appendToGroup('web', LogPageVisit::class);
        $middleware->appendToGroup('web', TrackWebsiteFeedbackSession::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->reportable(function (Throwable $exception): void {
            app(ErrorIncidentReporter::class)->report($exception);
        });
    })->create();
