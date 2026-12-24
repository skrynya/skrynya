<?php

namespace App\Services\Workspace;

use App\Authorization\NavigationPermissions;
use App\Models\User;
use App\Services\BackgroundTasks\BackgroundTaskPage;
use App\Services\Organizations\OrganizationPresentation;
use App\Settings\AppearanceSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Settings\Facades\Settings;

final readonly class WorkspaceData
{
    public function __construct(
        private OrganizationContext $organizations,
        private NavigationPermissions $permissions,
        private BackgroundTaskPage $tasks,
    ) {}

    /** @return array<string, mixed>|null */
    public function forRequest(Request $request): ?array
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return null;
        }

        $memberships = $this->organizations->memberships($user);
        $current = $this->organizations->current($request, $memberships);

        $permissions = [
            'global' => $this->permissions->global($user),
            'organization' => $this->permissions->organization($user, $current),
            'tasks' => $this->tasks->canView($user, $current) ? ['view'] : [],
        ];

        $groups = [];
        foreach (config('navigation.groups', []) as $key => $items) {
            $entries = $this->entries($items, $permissions);
            if ($entries !== []) {
                $groups[] = ['key' => $key, 'label' => __('navigation.groups.'.$key), 'items' => $entries];
            }
        }

        $canViewOrganizations = in_array('organizations.view', $permissions['global'], true);

        $globalAccent = AppearanceSettings::accent(Settings::get(AppearanceSettings::ACCENT));
        $organizationAccent = AppearanceSettings::accent($current?->getExtraKey('accent_color'));

        return [
            'accent' => [
                'global' => $globalAccent,
                'effective' => $organizationAccent ?? $globalAccent,
                'canEditGlobal' => in_array('settings.view', $permissions['global'], true) && in_array('settings.edit', $permissions['global'], true),
            ],
            'copy' => __('navigation.ui'),
            'groups' => $groups,
            'organizations' => $memberships->map(fn (Organization $organization) => OrganizationPresentation::summary($organization))->values()->all(),
            'activeOrganizationId' => $current?->id,
            'canViewOrganizations' => $canViewOrganizations,
            'canViewActiveOrganization' => $current !== null && ($canViewOrganizations || in_array('roles.view', $permissions['organization'], true)),
            'version' => config('changelog.current_version'),
        ];
    }

    /**
     * @param  array<string, array<string, mixed>>  $items
     * @param  array<string, list<string>>  $permissions
     * @return list<array<string, mixed>>
     */
    private function entries(array $items, array $permissions): array
    {
        $entries = [];
        foreach ($items as $key => $item) {
            if (isset($item['permission']) && ! in_array($item['permission'], $permissions[$item['scope']], true)) {
                continue;
            }
            if (isset($item['any_permission']) && array_intersect($item['any_permission'], $permissions[$item['scope']]) === []) {
                continue;
            }
            $children = isset($item['children']) ? $this->entries($item['children'], $permissions) : [];
            if (isset($item['children']) && $children === []) {
                continue;
            }
            $route = $item['route'] ?? null;
            if ($children === [] && (! is_string($route) || ! Route::has($route))) {
                continue;
            }
            $entries[] = [
                'key' => $key,
                'label' => __('navigation.items.'.$key),
                'icon' => $item['icon'],
                'href' => is_string($route) && Route::has($route) ? route($route, absolute: false) : null,
                'children' => $children,
            ];
        }

        return $entries;
    }
}
