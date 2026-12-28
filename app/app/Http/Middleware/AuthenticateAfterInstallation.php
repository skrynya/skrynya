<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Onboarding\InstallationAccount;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Skrynya\Laravel\Userstamps\Actors\ActorContext;
use Symfony\Component\HttpFoundation\Response;

final readonly class AuthenticateAfterInstallation
{
    public function __construct(private InstallationAccount $account, private ActorContext $actors) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->routeIs('onboarding.complete')) {
            return $next($request);
        }

        $this->account->clear();
        try {
            // A previous browser session can contain an ID from a deleted database.
            // Until the trusted installation account exists, do not attribute writes to it.
            $response = $this->actors->runAs(null, fn () => $next($request));

            $userId = $this->account->id();

            // The package returns success only after its installation transaction commits.
            // Never authenticate during preview, a rollback, or a rejected/replayed request.
            if ($response instanceof JsonResponse
                && $response->getStatusCode() === Response::HTTP_OK
                && ($response->getData(true)['status'] ?? null) === 'completed'
                && $userId !== null) {
                $user = User::query()->useWritePdo()->find($userId);
                if ($user !== null) {
                    // SessionGuard rotates the session ID and CSRF token on login.
                    Auth::guard('web')->login($user);
                }
            }

            return $response;
        } finally {
            $this->account->clear();
        }
    }
}
