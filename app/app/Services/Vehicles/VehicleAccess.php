<?php

namespace App\Services\Vehicles;

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Services\Locations\LocationAccess;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Shortflake\Rules\ShortflakeId;

final readonly class VehicleAccess
{
    public function __construct(private LocationAccess $locations) {}

    /** @return array{Organization, PermissionSet} */
    public function resolve(Request $request, ?int $id, string $action = 'view'): array
    {
        $org = $this->locations->resolveOrganization($request, $id);
        $permissions = $request->user()->organizationPermissionSet($org);
        abort_unless(OrganizationAccessRequirements::allows($permissions, 'vehicles', $action), 403);
        if ($action !== 'view' && $request->has('organization_id')) {
            $value = $request->validate(['organization_id' => ['required', new ShortflakeId]]);
            abort_unless((int) $value['organization_id'] === $org->id, 409);
        }

        return [$org, $permissions];
    }

    /**
     * @return array<string,bool>
     */
    public static function capabilities(PermissionSet $permissions): array
    {
        return [
            'canCreate' => $permissions->allows(PermissionNames::VEHICLES_CREATE),
            'canEdit' => $permissions->allows(PermissionNames::VEHICLES_EDIT),
            'canViewBrands' => $permissions->allows(PermissionNames::BRANDS_VIEW),
            'canViewOwners' => $permissions->allows(PermissionNames::PERSONS_VIEW),
            'canViewRooms' => $permissions->allows(...OrganizationAccessRequirements::ROOMS_VIEW),
            'canViewItems' => $permissions->allows(PermissionNames::ITEMS_VIEW),
            'canViewContainers' => $permissions->allows(PermissionNames::CONTAINERS_VIEW),
        ];
    }
}
