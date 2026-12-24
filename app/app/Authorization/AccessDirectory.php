<?php

namespace App\Authorization;

use App\Forms\Attributes\DeleteConfirmation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\OrganizationRole;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

final class AccessDirectory
{
    public function __construct(private readonly PermissionPresentation $presentation) {}

    /** @return array<string, int> */
    public function counts(AccessScope $scope): array
    {
        $counts = [];
        foreach (['users', 'roles', 'permissions'] as $kind) {
            if (! $scope->can($scope->organization ? 'roles.view' : $kind.'.view')) {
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
    public function read(AccessScope $scope, string $kind, string $search, bool $withPresentation = false): array
    {
        $permissionScope = $scope->organization ? PermissionScope::Organization : PermissionScope::Global;
        $display = fn (string $name): array => $withPresentation
            ? ['presentation' => $this->presentation->for($name, $permissionScope)]
            : [];
        $permissions = $scope->permissions()->orderBy('name')->get(['id', 'name']);
        $roles = $scope->roles()->with('permissions:id,name,guard_name')->orderBy('name')->get();
        $roleOptions = $roles->map(fn ($role) => [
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
            'users' => $scope->users(),
            'roles' => $scope->roles(),
            'permissions' => $scope->permissions(),
        };
        $query = $base->when($search !== '', fn ($query) => $query->where(function ($query) use ($scope, $kind, $search) {
            $query->where('name', 'ilike', '%'.$search.'%');
            if ($kind === 'users' && ! $scope->organization) {
                $query->orWhere('email', 'ilike', '%'.$search.'%');
            }
        }))->orderBy('name')->orderBy('id');

        if ($kind === 'permissions') {
            $records = $query->get();
            $page = new LengthAwarePaginator($records, $records->count(), max(1, $records->count()), 1, ['path' => request()->url()]);
        } else {
            $page = $query->paginate(20)->withQueryString();
        }

        $page->through(function ($row) use ($scope, $roles, $display) {
            if ($row instanceof User) {
                $roleIds = $scope->roleIds($row);

                return [
                    'id' => $row->id, 'name' => (string) $row->getAttribute('name'),
                    'email' => $scope->organization ? null : $row->email,
                    'verified' => $row->hasVerifiedEmail(),
                    'roles' => $roles->whereIn('id', $roleIds)->pluck('name')->values()->all(),
                    'roleIds' => $roleIds, 'permissionIds' => $scope->permissionIds($row),
                    'editable' => $scope->canEditUser($row),
                ];
            }
            if ($row instanceof Role || $row instanceof OrganizationRole) {
                $role = $roles->firstWhere('id', $row->id);
                abort_unless($role !== null, 404);
                $usersCount = $scope->organization
                    ? DB::table('organization_role_user')->where('organization_role_id', $row->id)->count()
                    : DB::table('model_has_roles')->where('role_id', $row->id)->count();

                $protected = $scope->protectedRole($row);
                $editable = $scope->canEditRole($row);
                $rolePermissions = $protected ? $role->permissions->where('guard_name', 'web') : $role->permissions;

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
                    'deletable' => ! $scope->protectedRole($row) && $scope->can('roles.delete') && $editable && $usersCount === 0,
                ];
            }

            return [
                'id' => $row->id, 'name' => (string) $row->getAttribute('name'),
                'roles' => $roles->filter(fn ($role) => $role->permissions->contains('id', $row->id))->pluck('name')->values()->all(),
                ...$display((string) $row->name),
            ];
        });

        $counts = $this->counts($scope);

        return [
            'kind' => $kind,
            'visibleKinds' => array_keys($counts),
            'counts' => $counts,
            'iconCopy' => __('onboarding_preview.icon_picker'),
            // Global and organization roles share the same presentation contract.
            'deleteDialog' => $kind === 'roles' && $scope->can('roles.delete') ? DeleteConfirmation::forModel(Role::class)?->toArray() : null,
            'organization' => $scope->organization ? ['id' => $scope->organization->id, 'name' => $scope->organization->name] : null,
            'rows' => $page,
            'roles' => $kind === 'users' ? $roleOptions : [],
            'permissions' => $kind !== 'permissions' ? $permissionOptions : [],
            'search' => $search,
            'canCreate' => $kind === 'roles' ? $scope->can('roles.create') : ($kind === 'users' && ($scope->organization ? $scope->can('roles.edit') : $scope->can('users.create'))),
        ];
    }
}
