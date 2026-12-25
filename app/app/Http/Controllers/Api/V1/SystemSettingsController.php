<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use App\Models\Values\Theme;
use App\Settings\AppearanceSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SystemSettingsController
{
    public function theme(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasGlobalPermission('settings.view'), 403);
        $theme = AppearanceSettings::globalTheme();

        return response()->json(['data' => ['theme' => $theme->toExtra(), 'effective' => Theme::defaults()->overlay($theme)->toExtra()]]);
    }

    public function updateTheme(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasGlobalPermission('settings.view') && $user->hasGlobalPermission('settings.edit'), 403);
        $data = $request->validate(Theme::rules(required: true));
        $theme = AppearanceSettings::setGlobalTheme($data['theme']);

        return response()->json(['data' => ['theme' => $theme->toExtra(), 'effective' => Theme::defaults()->overlay($theme)->toExtra()]]);
    }

    public function accent(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasGlobalPermission('settings.view'), 403);

        return response()->json(['data' => ['accent_color' => AppearanceSettings::globalTheme()->light->accent]]);
    }

    public function updateAccent(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasGlobalPermission('settings.view') && $user->hasGlobalPermission('settings.edit'), 403);
        $data = $request->validate(['accent_color' => ['present', ...AppearanceSettings::ACCENT_RULES]]);
        $color = AppearanceSettings::accent($data['accent_color']);
        AppearanceSettings::setGlobalAccent($color);

        return response()->json(['data' => ['accent_color' => $color]]);
    }
}
