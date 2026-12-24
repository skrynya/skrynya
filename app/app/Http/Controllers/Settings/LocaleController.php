<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LocaleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class LocaleController extends Controller
{
    public function __invoke(Request $request, LocaleService $locales): RedirectResponse
    {
        $data = $request->validate(['locale' => ['required', 'string', Rule::in($locales->codes())]]);
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $user->setExtraKey('locale', $data['locale'])->save();

        return back();
    }
}
