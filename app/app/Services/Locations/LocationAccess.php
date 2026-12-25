<?php

namespace App\Services\Locations;

use App\Models\Location\Location;
use App\Models\User;
use App\Services\Workspace\OrganizationContext;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\Models\Organization;

final readonly class LocationAccess
{
    public function __construct(private OrganizationContext $context) {}

    public function resolve(Request $request, ?int $organization = null, string $action = 'view'): Organization
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $target = $organization === null
            ? $this->context->current($request, $this->context->memberships($user))
            : $user->organizations()->whereKey($organization)->first();
        abort_unless($target instanceof Organization, $organization === null ? 403 : 404);
        abort_unless($user->hasOrganizationPermission($target, 'locations.view')
            && ($action === 'view' || $user->hasOrganizationPermission($target, 'locations.'.$action)), 403);

        return $target;
    }

    public function find(Organization $organization, int $id): Location
    {
        return Location::query()->forOrganization($organization)->findOrFail($id);
    }
}
