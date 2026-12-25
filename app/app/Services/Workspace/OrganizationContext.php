<?php

namespace App\Services\Workspace;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Skrynya\Laravel\Organizations\Models\Organization;

final class OrganizationContext
{
    private const SESSION_KEY = 'workspace.organization_id';

    /** @return Collection<int, Organization> */
    public function memberships(User $user): Collection
    {
        return $user->organizations()->orderBy('organizations.id')->get();
    }

    /** @param Collection<int, Organization> $memberships */
    public function current(Request $request, Collection $memberships): ?Organization
    {
        $selected = $request->session()->get(self::SESSION_KEY);
        $organization = $memberships->first(fn (Organization $organization) => $organization->id === $selected)
            ?? $memberships->first();

        if ($organization?->id !== $selected || $organization === null) {
            $request->session()->forget(LocationContext::SESSION_KEY);
        }

        if ($organization === null) {
            $request->session()->forget(self::SESSION_KEY);
        } else {
            $request->session()->put(self::SESSION_KEY, $organization->id);
        }

        return $organization;
    }

    public function select(Request $request, User $user, int $id): Organization
    {
        // The active organization never grants membership or permissions.
        $organization = $user->organizations()->whereKey($id)->firstOrFail();
        if ($request->session()->get(self::SESSION_KEY) !== $organization->id) {
            $request->session()->forget(LocationContext::SESSION_KEY);
        }
        $request->session()->put(self::SESSION_KEY, $organization->id);

        return $organization;
    }
}
