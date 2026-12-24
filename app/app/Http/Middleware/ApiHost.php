<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ApiHost
{
    public function handle(Request $request, Closure $next): Response
    {
        $domain = config('api.domain');
        $apiPath = $request->is('api/v1', 'api/v1/*');
        $apiHost = is_string($domain) && $domain !== '' && strcasecmp($request->getHost(), $domain) === 0;
        if ($apiPath || $apiHost) {
            $request->headers->set('Accept', 'application/json');
            if (! $apiHost || (! $apiPath && ! $request->is('up'))) {
                return response()->json(['message' => __('api.not_found')], 404, ['Cache-Control' => 'no-store']);
            }
        }

        $response = $next($request);
        if ($apiPath) {
            $response->headers->set('Cache-Control', 'no-store');
        }

        return $response;
    }
}
