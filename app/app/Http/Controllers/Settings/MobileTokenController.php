<?php

namespace App\Http\Controllers\Settings;

use App\Forms\Attributes\DeleteConfirmation;
use App\Models\PersonalAccessToken;
use App\Models\User;
use App\Services\Auth\MobileTokenDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final readonly class MobileTokenController
{
    public function __construct(private MobileTokenDirectory $tokens) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return Inertia::render('settings/MobileTokens', [
            'tokens' => $this->tokens->page($user),
            'deleteDialog' => DeleteConfirmation::forModel(PersonalAccessToken::class)?->toArray(),
        ]);
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $this->tokens->revoke($user, $token);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('mobile_tokens.revoked')]);

        return to_route('mobile-tokens.index');
    }
}
