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
        $target = $this->locations->resolve($request, $organization);
        $user = $request->user();
        abort_unless($user->hasOrganizationPermission($target, 'floors.view')
            && ($action === 'view' || $user->hasOrganizationPermission($target, 'floors.'.$action)), 403);

        return $target;
    }
}
