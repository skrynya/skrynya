<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Laravel\Sanctum\NewAccessToken;

final readonly class MobileTokenIssuer
{
    public function __construct(private TwoFactorAuthenticationProvider $twoFactor) {}

    /**
     * Return null only when valid credentials require a second factor.
     *
     * @param  array{email: string, password: string, device_name: string, code?: string|null, recovery_code?: string|null}  $data
     *
     * @throws AuthenticationException
     * @throws AuthorizationException
     */
    public function issue(#[\SensitiveParameter] array $data): ?NewAccessToken
    {
        $credentials = ['email' => Str::lower($data['email']), 'password' => $data['password']];
        $provider = Auth::createUserProvider('users');
        $user = (new Timebox)->call(function () use ($provider, $credentials): ?User {
            $candidate = $provider?->retrieveByCredentials($credentials);

            return $candidate instanceof User && $provider->validateCredentials($candidate, $credentials) ? $candidate : null;
        }, 200000);
        if (! $user instanceof User || $provider === null) {
            throw new AuthenticationException(__('api.invalid_credentials'));
        }

        return DB::transaction(function () use ($user, $provider, $credentials, $data): ?NewAccessToken {
            $locked = User::query()->lockForUpdate()->find($user->id);
            if ($locked === null || Str::lower($locked->email) !== $credentials['email'] || ! $provider->validateCredentials($locked, $credentials)) {
                throw new AuthenticationException(__('api.invalid_credentials'));
            }
            if (! $locked->hasVerifiedEmail()) {
                throw new AuthorizationException(__('api.unverified'));
            }
            if ($locked->hasEnabledTwoFactorAuthentication()) {
                if (empty($data['code']) && empty($data['recovery_code'])) {
                    return null;
                }
                $this->verifySecondFactor($locked, $data['code'] ?? null, $data['recovery_code'] ?? null);
            }

            return $locked->createToken($data['device_name'], ['mobile'], now()->addMinutes((int) config('sanctum.expiration')));
        });
    }

    private function verifySecondFactor(User $user, #[\SensitiveParameter] ?string $code, #[\SensitiveParameter] ?string $recoveryCode): void
    {
        if (! empty($recoveryCode)) {
            $recovery = collect($user->recoveryCodes())->first(fn ($stored) => is_string($stored) && hash_equals($stored, $recoveryCode));
            if (! is_string($recovery)) {
                throw new AuthenticationException(__('api.invalid_credentials'));
            }
            $user->replaceRecoveryCode($recovery);

            return;
        }

        if (! $this->twoFactor->verify(Fortify::currentEncrypter()->decrypt($user->two_factor_secret), $code)) {
            throw new AuthenticationException(__('api.invalid_credentials'));
        }
    }
}
