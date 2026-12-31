<?php

namespace App\Services\Auth;

use App\Models\PersonalAccessToken;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Relations\MorphMany;

final class MobileTokenDirectory
{
    /** @return MorphMany<PersonalAccessToken, User> */
    private function query(User $user): MorphMany
    {
        return $user->tokens()->whereJsonContains('abilities', 'mobile');
    }

    /** @return LengthAwarePaginator<int, covariant array<string,mixed>> */
    public function page(User $user): LengthAwarePaginator
    {
        return $this->query($user)->latest()->orderByDesc('id')
            ->paginate(12, ['id', 'name', 'created_at', 'last_used_at', 'expires_at'])
            ->through(function (PersonalAccessToken $token): array {
                $expires = $token->expires_at;
                $expiration = (int) config('sanctum.expiration');
                if ($expiration > 0 && $token->created_at !== null) {
                    $globalExpires = $token->created_at->copy()->addMinutes($expiration);
                    if ($expires === null || $globalExpires->lt($expires)) {
                        $expires = $globalExpires;
                    }
                }

                return [
                    'id' => $token->getKey(),
                    'name' => $token->name,
                    'created_at' => $token->created_at?->toISOString(),
                    'last_used_at' => $token->last_used_at?->toISOString(),
                    'expires_at' => $expires?->toISOString(),
                    'expired' => $expires !== null && $expires->isPast(),
                ];
            });
    }

    public function revoke(User $user, int $id): void
    {
        $this->query($user)->findOrFail($id)->delete();
    }
}
