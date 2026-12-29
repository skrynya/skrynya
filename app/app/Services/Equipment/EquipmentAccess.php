<?php

namespace App\Services\Equipment;

use App\Authorization\OrganizationAccessRequirements;
use App\Authorization\PermissionSet;
use App\Models\Storage\Equipment;
use App\Services\Locations\LocationAccess;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class EquipmentAccess
{
    public function __construct(private LocationAccess $locations) {}

    /** @return array{Organization, PermissionSet} */
    public function resolve(Request $request, ?int $organization, string $action = 'view'): array
    {
        $org = $this->locations->resolveOrganization($request, $organization);
        $permissions = $request->user()->organizationPermissionSet($org);
        abort_unless(OrganizationAccessRequirements::allows($permissions, 'equipments', $action), 403);
        abort_if($request->has('organization_id') && (string) $request->input('organization_id') !== (string) $org->id, 409);

        return [$org, $permissions];
    }

    public static function find(Organization $org, int $id, bool $lock = false): Equipment
    {
        return Equipment::query()->forOrganization($org)->when($lock, fn ($q) => $q->lockForUpdate())->findOrFail($id);
    }
}
