<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use App\Services\SystemSettings\SystemSettingsNavigation;
use App\Settings\AppearanceSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Skrynya\Laravel\Settings\Facades\Settings;

final class SystemSettingsController
{
    public function index(Request $request, SystemSettingsNavigation $navigation): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $tabs = $navigation->tabs($user);
        abort_if($tabs === [], 403);
        $sections = array_map(function (array $tab): array {
            unset($tab['href']);

            return $tab;
        }, $tabs);

        return response()->json(['sections' => $sections, 'accent_color' => $user->hasGlobalPermission('settings.view') ? AppearanceSettings::accent(Settings::get(AppearanceSettings::ACCENT)) : null]);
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

        return response()->json(['accent_color' => $color]);
    }
}
