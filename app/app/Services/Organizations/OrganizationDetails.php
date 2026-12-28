<?php

namespace App\Services\Organizations;

use App\Authorization\PermissionNames;
use App\Models\Location\Location;
use App\Models\User;
use App\Services\Inventory\InventoryMedia;
use App\Settings\AppearanceSettings;
use Skrynya\Laravel\Organizations\Models\Organization;

final class OrganizationDetails
{
    public function __construct(private readonly InventoryMedia $media) {}

    /** @return array<string, mixed> */
    public function read(Organization $organization, User $viewer, bool $includeLocations = true): array
    {
        // Global organization administration does not bypass inventory permissions.
        $permissions = $viewer->organizationPermissionSet($organization);
        $canViewLocations = $permissions->allows(PermissionNames::LOCATIONS_VIEW);
        $canViewFloors = $includeLocations && $canViewLocations && $permissions->allows(PermissionNames::FLOORS_VIEW);
        $locations = $includeLocations && $canViewLocations
            ? Location::query()->forOrganization($organization)
                ->when($canViewFloors, fn ($query) => $query->withCount('floors'))->orderBy('name')->orderBy('id')
                ->paginate(12, ['*'], 'locations_page')->withQueryString()
                ->through(fn (Location $location) => [
                    'id' => $location->id,
                    'name' => $location->translated_name,
                    'code' => $location->code,
                    'type' => $location->type->value,
                    'icon' => $location->icon,
                    'image' => $this->media->url($location, 'image'),
                    'isActive' => $location->is_active,
                    'floorsCount' => $canViewFloors ? $location->floors_count : null,
                ])
            : null;

        $organization->loadCount(['users', 'roles']);

        return [
            'organization' => [
                ...OrganizationPresentation::summary($organization),
                'theme' => AppearanceSettings::organizationTheme($organization)->toExtra(),
                'qrLogo' => OrganizationPresentation::qrLogo($organization),
                'name' => $organization->name,
                'displayName' => $organization->translated_name,
                'description' => $organization->description,
                'displayDescription' => $organization->translated_description,
                'usersCount' => $organization->users_count,
                'rolesCount' => $organization->roles_count,
            ],
            'locations' => $locations,
            'canViewLocations' => $canViewLocations,
        ];
    }
}
