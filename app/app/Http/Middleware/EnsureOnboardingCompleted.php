<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Skrynya\Laravel\Onboarding\Http\Middleware\RedirectIfOnboardingRequired;
use Symfony\Component\HttpFoundation\Response;

final class EnsureOnboardingCompleted
{
    public function __construct(private readonly RedirectIfOnboardingRequired $redirect) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('onboarding.enabled') || $request->routeIs('onboarding.*')) {
            return $next($request);
        }

        return $this->redirect->handle($request, $next);
    }
}
