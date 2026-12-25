<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ApiError
{
    public static function normalize(Response $response, Request $request): Response
    {
        if (! $request->is('api/v1', 'api/v1/*') && strcasecmp($request->getHost(), (string) config('api.domain')) !== 0) {
            return $response;
        }
        $response->headers->set('Cache-Control', 'no-store');
        $status = $response->getStatusCode();
        if ($status < 400) {
            return $response;
        }
        $body = $response instanceof JsonResponse ? $response->getData(true) : [];
        $body = is_array($body) ? $body : [];
        $code = match ($status) {
            400 => 'bad_request', 401 => $request->routeIs('api.v1.auth.token') ? 'invalid_credentials' : 'unauthenticated',
            403 => $request->routeIs('api.v1.auth.token') ? 'unverified' : 'forbidden', 404 => 'not_found', 405 => 'method_not_allowed', 409 => 'conflict',
            422 => 'validation_failed', 429 => 'rate_limited', 503 => 'unavailable', default => 'failed',
        };
        $known = ['two_factor_required', 'onboarding_required', 'validation_failed', 'not_found', 'conflict', 'unavailable'];
        if (in_array($body['code'] ?? null, $known, true)) {
            $code = $body['code'];
        }
        $error = ['code' => $code, 'message' => __('api.'.$code, [], $request->attributes->get('resolved_locale'))];
        if ($status === 422) {
            $errors = [];
            foreach (($body['errors'] ?? []) as $key => $messages) {
                $key = str_starts_with((string) $key, 'values.') ? substr($key, 7) : $key;
                $errors[$key] = $messages;
            }
            $error['errors'] = (object) $errors;
        }
        $headers = array_intersect_key($response->headers->all(), array_flip(['retry-after', 'www-authenticate', 'allow', 'x-ratelimit-limit', 'x-ratelimit-remaining']));

        return response()->json($error, $status, [...$headers, 'Cache-Control' => 'no-store']);
    }
}
