<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Settings\PasswordUpdateRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\User;
use App\Services\LocaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class ProfileController
{
    public function show(Request $request, LocaleService $locales): JsonResponse
    {
        return response()->json($this->present($this->user($request), $locales));
    }

    public function update(ProfileUpdateRequest $request, LocaleService $locales): JsonResponse
    {
        $user = $this->user($request);
        $user->fill($request->validated());
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return response()->json($this->present($user, $locales));
    }

    public function locale(Request $request, LocaleService $locales): JsonResponse
    {
        $data = $request->validate(['locale' => ['required', 'string', Rule::in($locales->codes())]]);
        $user = $this->user($request);
        $user->setExtraKey('locale', $data['locale'])->save();

        return response()->json($this->present($user, $locales));
    }

    public function password(PasswordUpdateRequest $request): Response
    {
        $user = $this->user($request);
        DB::transaction(function () use ($request, $user): void {
            $user->update(['password' => $request->validated('password')]);
            $user->tokens()->delete();
        });

        return response()->noContent();
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    /** @return array<string, mixed> */
    private function present(User $user, LocaleService $locales): array
    {
        return ['id' => $user->id, 'name' => $user->name, 'email' => $user->email,
            'email_verified' => $user->hasVerifiedEmail(), 'locale' => $locales->resolve($user->getExtraKey('locale')),
            'available_locales' => $locales->available(), 'two_factor_enabled' => $user->hasEnabledTwoFactorAuthentication()];
    }
}
