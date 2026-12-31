<?php

namespace App\Services\Workspace;

use App\Authorization\EffectivePermissions;
use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Location\Location;
use App\Models\User;
use App\Models\Values\Theme;
use App\Services\BackgroundTasks\BackgroundTaskPage;
use App\Services\Inventory\InventoryMedia;
use App\Services\Organizations\OrganizationPresentation;
use App\Services\Stickers\StickerTypes;
use App\Settings\AppearanceSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class WorkspaceData
{
    public function __construct(
        private OrganizationContext $organizations,
        private LocationContext $locations,
        private InventoryMedia $locationMedia,
        private EffectivePermissions $permissions,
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

        $canViewLocations = $current !== null && $user->hasVerifiedEmail() && in_array(PermissionNames::LOCATIONS_VIEW, $permissions['organization'], true);
        $locations = $this->locations->available($user, $current, new PermissionSet($permissions['organization']));
        $location = $this->locations->current($request, $locations);

        $groups = [];
        foreach (config('navigation.groups', []) as $key => $items) {
            $entries = $this->entries($items, $permissions);
            if ($entries !== []) {
                $groups[] = ['key' => $key, 'label' => __('navigation.groups.'.$key), 'items' => $entries];
            }
        }

        $canViewOrganizations = in_array(PermissionNames::ORGANIZATIONS_VIEW, $permissions['global'], true);

        $globalTheme = AppearanceSettings::globalTheme();
        $organizationTheme = AppearanceSettings::organizationTheme($current);
        $globalEffective = Theme::defaults()->overlay($globalTheme);
        $canEditGlobal = in_array(PermissionNames::SETTINGS_VIEW, $permissions['global'], true) && in_array(PermissionNames::SETTINGS_EDIT, $permissions['global'], true);

        return [
            'accent' => [
                'global' => $globalTheme->light->accent,
                'effective' => $organizationTheme->light->accent ?? $globalTheme->light->accent,
                'canEditGlobal' => $canEditGlobal,
            ],
            'theme' => [
                'global' => $globalTheme->toExtra(),
                'defaults' => Theme::defaults()->toExtra(),
                'globalEffective' => $globalEffective->toExtra(),
                'effective' => $globalEffective->overlay($organizationTheme)->toExtra(),
                'canEditGlobal' => $canEditGlobal,
            ],
            'copy' => __('navigation.ui'),
            'groups' => $groups,
            'footerItems' => $this->entries(config('navigation.footer', []), $permissions),
            'organizations' => $memberships->map(fn (Organization $organization) => OrganizationPresentation::summary($organization))->values()->all(),
            'activeOrganizationId' => $current?->id,
            'canPrint' => $current !== null && $user->hasVerifiedEmail() && StickerTypes::visible(new PermissionSet($permissions['organization'])) !== [],
            'locations' => $locations->map(fn (Location $location) => [
                'id' => $location->id,
                'name' => $location->translated_name,
                'icon' => $location->icon,
                'image' => $this->locationMedia->url($location, 'image'),
            ])->values()->all(),
            'activeLocationId' => $location?->id,
            'canViewLocations' => $canViewLocations,
            'canViewOrganizations' => $canViewOrganizations,
            'canViewActiveOrganization' => $current !== null && ($canViewOrganizations || in_array(PermissionNames::ROLES_VIEW, $permissions['organization'], true)),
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
            if (isset($item['all_permissions']) && array_diff($item['all_permissions'], $permissions[$item['scope']]) !== []) {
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
