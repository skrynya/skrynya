<?php

namespace App\Http\Controllers\SystemSettings;

use App\Authorization\Attributes\PermissionGroup;
use App\Authorization\PermissionNames;
use App\Enums\SystemSettings\SystemSettingsSection;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Values\Theme;
use App\Services\SystemSettings\SystemSettingsNavigation;
use App\Settings\AppearanceSettings;
use App\Settings\StickerPaletteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Skrynya\Laravel\Permissions\Attributes\Permission;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

#[PermissionGroup('settings', 'settings', scope: PermissionScope::Global)]
final class SystemSettingsController extends Controller
{
    #[Permission(PermissionNames::SETTINGS_VIEW, scope: PermissionScope::Global)]
    public function index(Request $request, SystemSettingsNavigation $navigation): Response|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $tabs = $navigation->tabs($user);
        abort_if($tabs === [], 403);

        if ($tabs[0]['key'] !== SystemSettingsSection::Appearance->value) {
            return redirect($tabs[0]['href']);
        }

        return Inertia::render('system-settings/Index', ['tabs' => $tabs, 'printPalette' => StickerPaletteSettings::globalEditor(), 'canEditPrintPalette' => $user->hasGlobalPermission(PermissionNames::SETTINGS_VIEW) && $user->hasGlobalPermission(PermissionNames::SETTINGS_EDIT)]);
    }

    public function updatePrintPalette(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasGlobalPermission(PermissionNames::SETTINGS_VIEW) && $user->hasGlobalPermission(PermissionNames::SETTINGS_EDIT), 403);
        $data = $request->validate(StickerPaletteSettings::rules());
        StickerPaletteSettings::setGlobal($data['accent_colors']);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('system_settings.saved')]);

        return to_route('system-settings.index');
    }

    public function updateTheme(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasGlobalPermission(PermissionNames::SETTINGS_VIEW) && $user->hasGlobalPermission(PermissionNames::SETTINGS_EDIT), 403);
        $data = $request->validate(Theme::rules(required: true));
        AppearanceSettings::setGlobalTheme($data['theme']);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('system_settings.saved')]);

        return to_route('system-settings.index');
    }

    #[Permission(PermissionNames::SETTINGS_EDIT, scope: PermissionScope::Global)]
    public function updateAccent(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->hasGlobalPermission(PermissionNames::SETTINGS_VIEW) && $user->hasGlobalPermission(PermissionNames::SETTINGS_EDIT), 403);

        $data = $request->validate(['accent_color' => ['present', ...AppearanceSettings::ACCENT_RULES]]);
        $color = AppearanceSettings::accent($data['accent_color']);

        AppearanceSettings::setGlobalAccent($color);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('system_settings.saved')]);

        return to_route('system-settings.index');
    }
}
