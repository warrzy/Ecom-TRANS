<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Modules\Companies\Http\Middleware\EnsureActiveCompany;
use App\Modules\Companies\Http\Middleware\EnsurePlatformAccess;
use App\Modules\Companies\Http\Middleware\ResolveActiveCompany;
use App\Modules\Core\Http\Api\ApiExceptionRenderer;
use App\Modules\Core\Http\Middleware\ContentSecurityPolicy;
use App\Modules\Core\Http\Middleware\SecurityHeaders;
use App\Modules\Identity\Http\Middleware\EnsureAccountIsActive;
use App\Modules\Identity\Http\Middleware\EnsureAccountType;
use App\Modules\Identity\Http\Middleware\RequireTwoFactorEnrollment;
use App\Modules\Identity\Http\Middleware\TrackUserSession;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            ContentSecurityPolicy::class,
            TrackUserSession::class,
            EnsureAccountIsActive::class,
            ResolveActiveCompany::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'two-factor.enrolled' => RequireTwoFactorEnrollment::class,
            'account.type' => EnsureAccountType::class,
            'account.active' => EnsureAccountIsActive::class,
            'company' => EnsureActiveCompany::class,
            'platform' => EnsurePlatformAccess::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('space'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Jamais de secret réaffiché ni conservé en session après une erreur de validation.
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'code', 'recovery_code', 'token']);

        // API v1 : format d'erreur standard ({message, code, errors?}).
        $exceptions->render(fn (Throwable $e, Request $request) => ApiExceptionRenderer::render($e, $request));

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api', 'api/*') || $request->expectsJson(),
        );
    })->create();
