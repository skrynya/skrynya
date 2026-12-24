<?php

namespace App\Services\Organizations;

use App\Models\Location\Location;
use App\Models\User;
use Skrynya\Laravel\Organizations\Models\Organization;

final class OrganizationDetails
{
    /** @return array<string, mixed> */
    public function read(Organization $organization, User $viewer): array
    {
        // Global organization administration does not bypass inventory permissions.
        $canViewLocations = $viewer->hasOrganizationPermission($organization, 'locations.view');
        $locations = $canViewLocations
            ? Location::query()->where('organization_id', $organization->id)
                ->withCount('floors')->orderBy('name')->orderBy('id')
                ->paginate(12, ['*'], 'locations_page')->withQueryString()
                ->through(fn (Location $location) => [
                    'id' => $location->id,
                    'name' => $location->translated_name,
                    'code' => $location->code,
                    'type' => $location->type->value,
                    'icon' => $location->icon,
                    'isActive' => $location->is_active,
                    'floorsCount' => $location->floors_count,
                ])
            : null;

        return [
            'organization' => [
                ...OrganizationPresentation::summary($organization),
                'qrLogo' => OrganizationPresentation::qrLogo($organization),
                'name' => $organization->name,
                'displayName' => $organization->translated_name,
                'description' => $organization->description,
                'displayDescription' => $organization->translated_description,
                'usersCount' => $organization->users()->count(),
                'rolesCount' => $organization->roles()->count(),
            ],
            'locations' => $locations,
            'canViewLocations' => $canViewLocations,
        ];
    }
}
