<?php

namespace App\Authorization;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Skrynya\Laravel\Organizations\Models\OrganizationRole;

/** A bulk read projection for directory rows only. Writes use fresh AccessScope checks. */
final class AccessReadGrants
{
    /** @var array<int, array<int, int>> */
    private array $roleIds = [];

    /** @var array<int, array<int, int>> */
    private array $permissionIds = [];

    /** @var array<int,int> */
    private array $roleUsage = [];

    /**
     * @param  Collection<array-key, covariant \App\Models\Permission|OrganizationPermission>  $permissions
     * @param  array<int,int|string>  $roleIds
     * @param  Collection<array-key, covariant Role|OrganizationRole>  $roles
     * @param  array<int,int|string>  $userIds
     */
    public function __construct(private readonly AccessScope $scope, private readonly Collection $roles, private readonly Collection $permissions, array $userIds = [], array $roleIds = [])
    {
        $includeDirect = $userIds !== [];
        $userIds = array_values(array_unique([...$userIds, $scope->actor->id]));
        $organization = $scope->organization;
        $roleColumn = $organization ? 'organization_role_id' : 'role_id';
        $userColumn = $organization ? 'user_id' : 'model_id';
        $roleTable = $organization ? 'organization_role_user' : 'model_has_roles';
        $permissionTable = $organization ? 'organization_permission_user' : 'model_has_permissions';

        $assignments = fn (string $table) => DB::table($table)->whereIn($userColumn, $userIds)
            ->when($organization, fn ($query) => $query->where('organization_id', $organization->id), fn ($query) => $query->where('model_type', $scope->actor->getMorphClass()));

        $this->roleIds = $assignments($roleTable)->whereIn($roleColumn, $scope->roles()->select('id'))
            ->get([$userColumn, $roleColumn])->groupBy($userColumn)->map(fn ($rows) => $rows->pluck($roleColumn)->map(fn ($id) => (int) $id)->all())->all();
        if ($includeDirect) {
            $this->permissionIds = $assignments($permissionTable)->whereIn('permission_id', $scope->permissions()->select('id'))
                ->get([$userColumn, 'permission_id'])->groupBy($userColumn)->map(fn ($rows) => $rows->pluck('permission_id')->map(fn ($id) => (int) $id)->all())->all();
        }
        if ($roleIds !== []) {
            // Include every pivot row, as the write-side deletion guard does.
            $this->roleUsage = DB::table($roleTable)->whereIn($roleColumn, $roleIds)
                ->groupBy($roleColumn)->select($roleColumn)->selectRaw('count(*) as aggregate')->pluck('aggregate', $roleColumn)->all();
        }
    }

    /** @return array<int,int> */
    public function roleIds(User $user): array
    {
        return $this->roleIds[$user->id] ?? [];
    }

    /** @return array<int,int> */
    public function permissionIds(User $user): array
    {
        return $this->permissionIds[$user->id] ?? [];
    }

    public function usersCount(Role|OrganizationRole $role): int
    {
        return (int) ($this->roleUsage[$role->id] ?? 0);
    }

    public function canEditRole(Role|OrganizationRole $role): bool
    {
        return $this->scope->canEditRoleUsing($role,
            fn () => in_array($role->id, $this->roleIds($this->scope->actor), true),
            fn () => $role->permissions->pluck('name')->all(),
        );
    }

    public function canEditUser(User $user): bool
    {
        $roles = $this->roles->whereIn('id', $this->roleIds($user));

        return $this->scope->canEditUserUsing($user,
            fn () => $roles->contains(fn ($role) => $this->scope->protectedRole($role)),
            fn () => $this->effective($user, $roles),
        );
    }

    /**
     * @param  Collection<array-key, covariant Role|OrganizationRole>  $roles
     * @return array<int,string>
     */
    private function effective(User $user, Collection $roles): array
    {
        $names = $this->permissions->whereIn('id', $this->permissionIds($user))->pluck('name');
        foreach ($roles as $role) {
            $names = $names->merge($role->permissions->where('guard_name', 'web')->pluck('name'));
        }

        return $names->unique()->all();
    }
}
