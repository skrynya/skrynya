<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use App\Settings\AppearanceSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Skrynya\Laravel\Settings\Facades\Settings;

final class SystemSettingsController
{
    public function accent(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasGlobalPermission('settings.view'), 403);

        return response()->json(['data' => ['accent_color' => AppearanceSettings::accent(Settings::get(AppearanceSettings::ACCENT))]]);
    }

    public function updateAccent(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasGlobalPermission('settings.view') && $user->hasGlobalPermission('settings.edit'), 403);
        $data = $request->validate(['accent_color' => ['present', ...AppearanceSettings::ACCENT_RULES]]);
        $color = AppearanceSettings::accent($data['accent_color']);
        if ($color === null) {
            Settings::forget(AppearanceSettings::ACCENT);
        } else {
            Settings::set(AppearanceSettings::ACCENT, $color);
        }

        return response()->json(['data' => ['accent_color' => $color]]);
    }
}
