<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Onboarding\InstallationAccount;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final readonly class AuthenticateAfterInstallation
{
    public function __construct(private InstallationAccount $account) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->routeIs('onboarding.complete')) {
            return $next($request);
        }

        $this->account->userId = null;
        try {
            $response = $next($request);

            // The package returns success only after its installation transaction commits.
            // Never authenticate during preview, a rollback, or a rejected/replayed request.
            if ($response instanceof JsonResponse
                && $response->getStatusCode() === Response::HTTP_OK
                && ($response->getData(true)['status'] ?? null) === 'completed'
                && $this->account->userId !== null) {
                $user = User::query()->useWritePdo()->find($this->account->userId);
                if ($user !== null) {
                    // SessionGuard rotates the session ID and CSRF token on login.
                    Auth::guard('web')->login($user);
                }
            }

            return $response;
        } finally {
            $this->account->userId = null;
        }
    }
}
