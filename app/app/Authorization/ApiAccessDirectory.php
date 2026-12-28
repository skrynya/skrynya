<?php

namespace App\Authorization;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Skrynya\Laravel\Organizations\Models\OrganizationRole;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

final readonly class ApiAccessDirectory
{
    public function __construct(private PermissionPresentation $presentation) {}

    public function query(AccessScope $scope, string $kind, string $search = ''): Builder
    {
        $base = match ($kind) {
            'users' => $scope->users()->select(['id', 'name', 'email', 'email_verified_at']), 'roles' => $scope->roles()->with('permissions:id,name,guard_name'), 'permissions' => $scope->permissions(),
        };

        return $base->when($search !== '', fn ($query) => $query->where(function ($query) use ($scope, $kind, $search) {
            $query->where('name', 'ilike', '%'.$search.'%');
            if ($kind === 'users' && ! $scope->organization) {
                $query->orWhere('email', 'ilike', '%'.$search.'%');
            }
        }))->orderBy('name')->orderBy('id');
    }

    public function canCreate(AccessScope $scope, string $kind): bool
    {
        return $kind === 'roles' ? $scope->can(PermissionNames::ROLES_CREATE) : ($kind === 'users' && ($scope->organization ? $scope->can(PermissionNames::ROLES_EDIT) : $scope->can(PermissionNames::USERS_CREATE)));
    }

    public function grants(AccessScope $scope, string $kind, Collection $rows): ?AccessReadGrants
    {
        if ($kind === 'permissions') {
            return null;
        }

        $roles = $kind === 'users' ? $scope->roles()->with('permissions:id,name,guard_name')->get() : collect();
        $permissions = $kind === 'users' ? $scope->permissions()->get(['id', 'name']) : collect();

        return new AccessReadGrants($scope, $roles, $permissions, $kind === 'users' ? $rows->pluck('id')->all() : [], $kind === 'roles' ? $rows->pluck('id')->all() : []);
    }

    public function present(AccessScope $scope, Model $row, bool $detail = false, ?AccessReadGrants $grants = null): array
    {
        $base = ['id' => $row->getKey(), 'name' => (string) $row->getAttribute('name')];
        if ($row instanceof User) {
            $grants ??= $this->grants($scope, 'users', collect([$row]));

            return [...$base, 'email' => $scope->organization ? null : $row->email, 'verified' => $row->hasVerifiedEmail(),
                'capabilities' => ['canEdit' => $grants->canEditUser($row)],
                ...($detail ? ['role_ids' => $grants->roleIds($row), 'permission_ids' => $grants->permissionIds($row)] : [])];
        }
        if ($row instanceof Role || $row instanceof OrganizationRole) {
            $grants ??= $this->grants($scope, 'roles', collect([$row]));
            $protected = $scope->protectedRole($row);
            $editable = $grants->canEditRole($row);
            $permissions = $protected ? $row->permissions->where('guard_name', 'web') : $row->permissions;
            $used = $grants->usersCount($row) > 0;

            return [...$base, 'icon' => $row->getExtraKey('icon'), 'owner' => $scope->isOwnerRole($row), 'protected' => $protected,
                'capabilities' => ['canEdit' => $editable, 'canDelete' => ! $protected && $scope->can(PermissionNames::ROLES_DELETE) && $editable && ! $used,
                    'canAssign' => ! $protected && $scope->can(PermissionNames::ROLES_EDIT) && $scope->canGrant($row->permissions->pluck('name')->all())],
                ...($detail ? ['permission_ids' => $permissions->pluck('id')->values()->all(), 'required_permission_ids' => $protected ? $scope->requiredProtectedPermissionIds() : []] : [])];
        }

        $icon = $this->presentation->for($row->name, $scope->organization ? PermissionScope::Organization : PermissionScope::Global);

        return [...$base, 'icon' => $icon['icon'], 'group_icon' => $icon['groupIcon'], 'capabilities' => ['canAssign' => ($scope->can(PermissionNames::ROLES_EDIT) || $scope->can(PermissionNames::ROLES_CREATE)) && $scope->canGrant([$row->name])]];
    }
}
