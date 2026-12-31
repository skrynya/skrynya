<?php

namespace App\Authorization;

use App\Forms\Attributes\DeleteConfirmation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Skrynya\Laravel\Organizations\Models\OrganizationRole;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Skrynya\Laravel\Permissions\Facades\Permissions;

final class AccessDirectory
{
    public function __construct(private readonly PermissionPresentation $presentation) {}

    /** @return array<string, int> */
    public function counts(AccessScope $scope): array
    {
        $counts = [];
        foreach (['users', 'roles', 'permissions'] as $kind) {
            if (! $scope->can($scope->organization ? PermissionNames::ROLES_VIEW : Permissions::name($kind, 'view', PermissionScope::Global))) {
                continue;
            }
            $counts[$kind] = match ($kind) {
                'users' => $scope->users()->count(),
                'roles' => $scope->roles()->count(),
                'permissions' => $scope->permissions()->count(),
            };
        }

        return $counts;
    }

    /**
     * @param  'users'|'roles'|'permissions'  $kind
     * @return array<string, mixed>
     */
    public function read(AccessScope $scope, string $kind, string $search, bool $withPresentation = false, bool $paginatePermissions = false): array
    {
        $permissionScope = $scope->organization ? PermissionScope::Organization : PermissionScope::Global;
        $display = fn (string $name): array => $withPresentation
            ? ['presentation' => $this->presentation->for($name, $permissionScope)]
            : [];
        $permissions = $kind !== 'permissions' ? $scope->permissions()->orderBy('name')->get(['id', 'name']) : collect();
        $roles = $kind !== 'roles' ? $scope->roles()->with('permissions:id,name,guard_name')->orderBy('name')->get() : collect();
        $roleOptions = ($kind === 'users' ? $roles : collect())->map(fn ($role) => [
            'id' => $role->id,
            'name' => (string) $role->getAttribute('name'),
            'assignable' => ! $scope->protectedRole($role) && $scope->canGrant($role->permissions->pluck('name')->all()),
        ])->all();
        $permissionOptions = $permissions->map(fn ($permission) => [
            'id' => $permission->id,
            'name' => (string) $permission->getAttribute('name'),
            'assignable' => $scope->canGrant([$permission->name]),
            ...$display((string) $permission->name),
        ])->all();
        $base = match ($kind) {
            'users' => $scope->users()->select(['id', 'name', 'email', 'email_verified_at']),
            'roles' => $scope->roles()->with('permissions:id,name,guard_name'),
            'permissions' => $scope->permissions(),
        };
        $query = $base->when($search !== '', fn ($query) => $query->where(function ($query) use ($scope, $kind, $search) {
            $query->where('name', 'ilike', '%'.$search.'%');
            if ($kind === 'users' && ! $scope->organization) {
                $query->orWhere('email', 'ilike', '%'.$search.'%');
            }
        }))->orderBy('name')->orderBy('id');

        if ($kind === 'permissions' && ! $paginatePermissions) {
            $records = $query->get();
            $page = new LengthAwarePaginator($records, $records->count(), max(1, $records->count()), 1, ['path' => request()->url()]);
        } else {
            $page = $query->paginate(20)->withQueryString();
        }

        $grants = $kind === 'permissions' ? null : new AccessReadGrants($scope, $roles, $permissions,
            $kind === 'users' ? $page->getCollection()->modelKeys() : [],
            $kind === 'roles' ? $page->getCollection()->modelKeys() : []);

        $page->through(function ($row) use ($scope, $roles, $display, $grants) {
            if ($row instanceof User) {
                $roleIds = $grants->roleIds($row);

                return [
                    'id' => $row->id, 'name' => (string) $row->getAttribute('name'),
                    'email' => $scope->organization ? null : $row->email,
                    'verified' => $row->hasVerifiedEmail(),
                    'roles' => $roles->whereIn('id', $roleIds)->pluck('name')->values()->all(),
                    'roleIds' => $roleIds, 'permissionIds' => $grants->permissionIds($row),
                    'editable' => $grants->canEditUser($row),
                ];
            }
            if ($row instanceof Role || $row instanceof OrganizationRole) {
                $usersCount = $grants->usersCount($row);
                $protected = $scope->protectedRole($row);
                $editable = $grants->canEditRole($row);
                $rolePermissions = $protected ? $row->permissions->where('guard_name', 'web') : $row->permissions;

                return [
                    'id' => $row->id, 'name' => (string) $row->getAttribute('name'),
                    'owner' => $scope->isOwnerRole($row),
                    'protected' => $protected,
                    'requiredPermissionIds' => $protected ? $scope->requiredProtectedPermissionIds() : [],
                    'icon' => $row->getExtraKey('icon'),
                    'permissionIds' => $rolePermissions->pluck('id')->values()->all(),
                    'permissionsCount' => $rolePermissions->count(),
                    'usersCount' => $usersCount,
                    'editable' => $editable,
                    'deletable' => ! $scope->protectedRole($row) && $scope->can(PermissionNames::ROLES_DELETE) && $editable && $usersCount === 0,
                ];
            }

            return [
                'id' => $row->id, 'name' => (string) $row->getAttribute('name'),
                'roles' => $roles->filter(fn ($role) => $role->permissions->contains('id', $row->id))->pluck('name')->values()->all(),
                ...$display((string) $row->getAttribute('name')),
            ];
        });

        $counts = $this->counts($scope);

        return [
            'kind' => $kind,
            'visibleKinds' => array_keys($counts),
            'counts' => $counts,
            'iconCopy' => __('onboarding_preview.icon_picker'),
            // Global and organization roles share the same presentation contract.
            'deleteDialog' => $kind === 'roles' && $scope->can(PermissionNames::ROLES_DELETE) ? DeleteConfirmation::forModel(Role::class)?->toArray() : null,
            'organization' => $scope->organization ? ['id' => $scope->organization->id, 'name' => $scope->organization->name] : null,
            'rows' => $page,
            'roles' => $kind === 'users' ? $roleOptions : [],
            'permissions' => $kind !== 'permissions' ? $permissionOptions : [],
            'search' => $search,
            'canCreate' => $kind === 'roles' ? $scope->can(PermissionNames::ROLES_CREATE) : ($kind === 'users' && ($scope->organization ? $scope->can(PermissionNames::ROLES_EDIT) : $scope->can(PermissionNames::USERS_CREATE))),
        ];
    }
}
