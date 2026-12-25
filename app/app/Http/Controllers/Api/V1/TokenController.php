<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\IssueTokenRequest;
use App\Http\Responses\ApiPagination;
use App\Models\PersonalAccessToken;
use App\Models\User;
use App\Services\Auth\MobileTokenIssuer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class TokenController
{
    public function store(IssueTokenRequest $request, MobileTokenIssuer $issuer): JsonResponse
    {
        $token = $issuer->issue($request->credentials());
        if ($token === null) {
            return response()->json(['code' => 'two_factor_required', 'message' => __('api.two_factor_required')], 409);
        }

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toISOString(),
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $current = $user->currentAccessToken();

        return response()->json(ApiPagination::format($user->tokens()->latest()->orderByDesc('id')->paginate(ApiPagination::perPage())->withQueryString()->through(fn (PersonalAccessToken $token) => [
            'id' => $token->getKey(), 'name' => $token->name, 'last_used_at' => $token->last_used_at?->toISOString(),
            'expires_at' => $token->expires_at?->toISOString(), 'current' => $token->getKey() === $current->getKey(),
        ])));
    }

    public function destroyCurrent(Request $request): Response
    {
        $token = $this->user($request)->currentAccessToken();
        $token->delete();

        return response()->noContent();
    }

    public function destroy(Request $request, int $token): Response
    {
        $this->user($request)->tokens()->findOrFail($token)->delete();

        return response()->noContent();
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
