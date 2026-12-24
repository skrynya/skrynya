<?php

namespace App\Http\Controllers\Api\V1;

use App\Authorization\NavigationPermissions;
use App\Models\User;
use App\Services\Organizations\OrganizationPresentation;
use App\Services\Workspace\OrganizationContext;
use App\Settings\AppearanceSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Settings\Facades\Settings;

final class WorkspaceController
{
    public function __invoke(Request $request, OrganizationContext $context, NavigationPermissions $permissions): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $data = $request->validate(['organization_id' => ['nullable', 'integer', 'min:1', 'max:9007199254740991']]);
        $memberships = $context->memberships($user);
        $selected = isset($data['organization_id'])
            ? $memberships->firstWhere('id', (int) $data['organization_id'])
            : $memberships->first();
        abort_if(isset($data['organization_id']) && $selected === null, 404);
        $accent = AppearanceSettings::accent(Settings::get(AppearanceSettings::ACCENT));

        return response()->json([
            'organizations' => $memberships->map(fn (Organization $organization) => OrganizationPresentation::summary($organization)),
            'activeOrganizationId' => $selected?->id,
            'permissions' => ['global' => $permissions->global($user), 'organization' => $permissions->organization($user, $selected)],
            'accent' => ['global' => $accent, 'effective' => AppearanceSettings::accent($selected?->getExtraKey('accent_color')) ?? $accent],
            'version' => config('changelog.current_version'),
        ]);
    }
}
