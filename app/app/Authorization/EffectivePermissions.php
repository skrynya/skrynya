<?php

namespace App\Authorization;

use App\Models\User;
use Skrynya\Laravel\Organizations\Models\Organization;

/** Fresh effective grants, independently scoped by user, guard and organization. */
final class EffectivePermissions
{
    /** @return list<string> */
    public function global(User $user, string $guard = 'web'): array
    {
        if (! $user->exists) {
            return [];
        }
        $connection = $user->getConnection();
        $direct = $connection->table('model_has_permissions as assignment')
            ->join('permissions as permission', 'permission.id', '=', 'assignment.permission_id')
            ->where('assignment.model_id', $user->id)
            ->where('assignment.model_type', $user->getMorphClass())
            ->where('permission.guard_name', $guard)
            ->select('permission.name');
        $roles = $connection->table('model_has_roles as assignment')
            ->join('roles as role', 'role.id', '=', 'assignment.role_id')
            ->join('role_has_permissions as grant', 'grant.role_id', '=', 'role.id')
            ->join('permissions as permission', 'permission.id', '=', 'grant.permission_id')
            ->where('assignment.model_id', $user->id)
            ->where('assignment.model_type', $user->getMorphClass())
            ->where('role.guard_name', $guard)
            ->where('permission.guard_name', $guard)
            ->select('permission.name');

        return array_values($direct->union($roles)->pluck('name')->map(fn ($name): string => (string) $name)->all());
    }

    /** @return list<string> */
    public function organization(User $user, ?Organization $organization, string $guard = 'web'): array
    {
        if ($organization === null || ! $organization->exists) {
            return [];
        }

        return $this->organizations($user, [$organization->id], $guard)[$organization->id] ?? [];
    }

    /**
     * @param  list<int>  $organizationIds
     * @return array<int, list<string>>
     */
    public function organizations(User $user, array $organizationIds, string $guard = 'web'): array
    {
        $result = array_fill_keys($organizationIds, []);
        if ($organizationIds === [] || ! $user->exists) {
            return $result;
        }
        $connection = $user->getConnection();
        $direct = $connection->table('organization_permission_user as assignment')
            ->join('organization_user as member', fn ($join) => $join->on('member.organization_id', '=', 'assignment.organization_id')->on('member.user_id', '=', 'assignment.user_id'))
            ->join('organization_permissions as permission', 'permission.id', '=', 'assignment.permission_id')
            ->whereIn('assignment.organization_id', $organizationIds)
            ->where('assignment.user_id', $user->id)
            ->where('permission.guard_name', $guard)
            ->select('assignment.organization_id', 'permission.name');
        $roles = $connection->table('organization_role_user as assignment')
            ->join('organization_user as member', fn ($join) => $join->on('member.organization_id', '=', 'assignment.organization_id')->on('member.user_id', '=', 'assignment.user_id'))
            ->join('organization_roles as role', 'role.id', '=', 'assignment.organization_role_id')
            ->join('organization_role_permission as grant', 'grant.organization_role_id', '=', 'role.id')
            ->join('organization_permissions as permission', 'permission.id', '=', 'grant.permission_id')
            ->whereIn('assignment.organization_id', $organizationIds)
            ->where('assignment.user_id', $user->id)
            ->whereColumn('role.organization_id', 'assignment.organization_id')
            ->where('role.guard_name', $guard)
            ->where('permission.guard_name', $guard)
            ->select('assignment.organization_id', 'permission.name');

        foreach ($direct->union($roles)->get() as $row) {
            $result[$row->organization_id][] = $row->name;
        }

        return $result;
    }
}
