<?php

namespace App\Authorization;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\Organization;

final class NavigationPermissions
{
    /** @return list<string> */
    public function global(User $user): array
    {
        $direct = $user->globalPermissions()->where('permissions.guard_name', 'web')->pluck('permissions.name');
        $roles = $user->roles()->where('roles.guard_name', 'web')->with(['permissions' => fn ($query) => $query->where('permissions.guard_name', 'web')])->get();

        return array_values(array_filter($direct->merge($roles->flatMap(fn ($role) => $role->permissions->pluck('name')))->unique()->all(), 'is_string'));
    }

    /** @return list<string> */
    public function organization(User $user, ?Organization $organization): array
    {
        if ($organization === null) {
            return [];
        }

        // The organization comes exclusively from the current users memberships.
        $direct = DB::table('organization_permission_user as assignment')
            ->join('organization_permissions as permission', 'permission.id', '=', 'assignment.permission_id')
            ->where('assignment.organization_id', $organization->id)
            ->where('assignment.user_id', $user->id)
            ->where('permission.guard_name', 'web')
            ->pluck('permission.name');
        $roles = DB::table('organization_role_user as assignment')
            ->join('organization_roles as role', 'role.id', '=', 'assignment.organization_role_id')
            ->join('organization_role_permission as grant', 'grant.organization_role_id', '=', 'role.id')
            ->join('organization_permissions as permission', 'permission.id', '=', 'grant.permission_id')
            ->where('assignment.organization_id', $organization->id)
            ->where('assignment.user_id', $user->id)
            ->where('role.organization_id', $organization->id)
            ->where('role.guard_name', 'web')
            ->where('permission.guard_name', 'web')
            ->pluck('permission.name');

        return array_values(array_filter($direct->merge($roles)->unique()->all(), 'is_string'));
    }
}
