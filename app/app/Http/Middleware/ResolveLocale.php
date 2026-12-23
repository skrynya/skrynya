<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\LocaleService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class ResolveLocale
{
    public function __construct(private LocaleService $locales) {}

    public function handle(Request $request, Closure $next): Response
    {
        $previous = app()->getLocale();
        $user = $request->user();
        $preferred = $user instanceof User ? $user->getExtraKey('locale') : null;

        app()->setLocale($this->locales->resolve($preferred ?? $previous));
        try {
            return $next($request);
        } finally {
            app()->setLocale($previous);
        }
    }
}
