<?php

namespace App\Http\Controllers\Api\V1;

use App\Authorization\EffectivePermissions;
use App\Models\User;
use App\Models\Values\Theme;
use App\Settings\AppearanceSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final class WorkspaceController
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $data = $request->validate(['organization_id' => ['nullable', new ShortflakeId]]);
        $membership = $user->organizations()->orderBy('organizations.id');
        $selected = isset($data['organization_id']) ? $membership->whereKey($data['organization_id'])->firstOrFail() : $membership->first();
        $global = AppearanceSettings::globalTheme();
        $organization = AppearanceSettings::organizationTheme($selected);
        $effective = Theme::defaults()->overlay($global)->overlay($organization);

        return response()->json(['data' => [
            'active_organization_id' => $selected?->id,
            'accent' => ['global' => $global->light->accent, 'effective' => $organization->light->accent ?? $global->light->accent],
            'theme' => $effective->toExtra(),
            'version' => config('changelog.current_version'),
        ]]);
    }

    public function permissions(Request $request, EffectivePermissions $permissions): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $data = $request->validate([
            'scope' => ['nullable', Rule::in(['global', 'organization'])],
            'organization_id' => ['nullable', new ShortflakeId, 'prohibited_if:scope,global'],
        ]);
        $scope = $data['scope'] ?? null;
        $result = [];
        if ($scope !== 'organization') {
            $names = $permissions->global($user);
            sort($names);
            $result[] = ['scope' => 'global', 'organization_id' => null, 'permissions' => $names];
        }
        if ($scope !== 'global') {
            $memberships = $user->organizations()->orderBy('organizations.id');
            $organizations = isset($data['organization_id']) ? collect([$memberships->whereKey($data['organization_id'])->firstOrFail()]) : $memberships->get();
            $effective = $permissions->organizations($user, array_values($organizations->map(fn ($organization): int => (int) $organization->getKey())->all()));
            foreach ($organizations as $organization) {
                $names = $effective[$organization->id] ?? [];
                sort($names);
                $result[] = ['scope' => 'organization', 'organization_id' => $organization->id, 'permissions' => $names];
            }
        }

        return response()->json(['data' => $result]);
    }
}
