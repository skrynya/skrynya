<?php

use App\Http\Middleware\ApiHost;
use App\Http\Middleware\EnsureOnboardingCompleted;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\InvalidateRestoredSessions;
use App\Http\Middleware\ResolveLocale;
use App\Http\Responses\ApiError;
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
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(ApiHost::class);
        $middleware->encryptCookies(except: ['appearance']);

        $middleware->web(append: [
            ResolveLocale::class,
            EnsureOnboardingCompleted::class,
            InvalidateRestoredSessions::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['encryption_key', 'password']);
        $exceptions->respond(fn ($response, Throwable $exception, Request $request) => ApiError::normalize($response, $request));
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
