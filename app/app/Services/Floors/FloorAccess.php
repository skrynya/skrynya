<?php

namespace App\Services\Floors;

use App\Services\Locations\LocationAccess;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class FloorAccess
{
    public function __construct(private LocationAccess $locations) {}

    public function resolve(Request $request, ?int $organization = null, string $action = 'view'): Organization
    {
        $target = $this->locations->resolveOrganization($request, $organization);
        $permissions = $request->user()->organizationPermissionSet($target);
        abort_unless($permissions->allows('locations.view', 'floors.view')
            && ($action === 'view' || $permissions->allows('floors.'.$action)), 403);

        return $target;
    }
}
