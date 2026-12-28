<?php

namespace App\Services\Workspace;

use App\Authorization\PermissionNames;
use App\Authorization\PermissionSet;
use App\Models\Location\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\Models\Organization;

final class LocationContext
{
    public const SESSION_KEY = 'workspace.location_id';

    /** @return Collection<int, Location> */
    public function available(User $user, ?Organization $organization, ?PermissionSet $permissions = null): Collection
    {
        if ($organization === null || ! $user->hasVerifiedEmail() || ! ($permissions?->allows(PermissionNames::LOCATIONS_VIEW) ?? $user->hasOrganizationPermission($organization, PermissionNames::LOCATIONS_VIEW))) {
            return new Collection;
        }

        return Location::query()->forOrganization($organization)
            ->active()->orderBy('name')->orderBy('id')
            ->get(['id', 'organization_id', 'name', 'icon', 'image', 'translations']);
    }

    /** @param Collection<int, Location> $locations */
    public function current(Request $request, Collection $locations): ?Location
    {
        $selected = $request->session()->get(self::SESSION_KEY);
        $location = $locations->first(fn (Location $location) => $location->id === $selected);
        if ($location === null) {
            $request->session()->forget(self::SESSION_KEY);
        }

        return $location;
    }

    public function selected(Request $request, User $user, Organization $organization): ?Location
    {
        $id = $request->session()->get(self::SESSION_KEY);
        $location = is_int($id) && $user->hasVerifiedEmail() && $user->hasOrganizationPermission($organization, PermissionNames::LOCATIONS_VIEW)
            ? Location::query()->forOrganization($organization)->active()->find($id)
            : null;
        if ($location === null) {
            $request->session()->forget(self::SESSION_KEY);
        }

        return $location;
    }

    public function select(Request $request, User $user, Organization $organization, ?int $id): void
    {
        abort_unless($user->hasOrganizationPermission($organization, PermissionNames::LOCATIONS_VIEW), 403);
        if ($id === null) {
            $request->session()->forget(self::SESSION_KEY);

            return;
        }

        $location = Location::query()->forOrganization($organization)->active()->findOrFail($id);
        $request->session()->put(self::SESSION_KEY, $location->id);
    }
}
