<?php

namespace App\Authorization;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Skrynya\Laravel\Organizations\Models\OrganizationRole;

final class AccessWriter
{
    /** @param array<string, mixed> $data */
    public function role(AccessScope $scope, ?int $id, array $data): Role|OrganizationRole
    {
        return DB::transaction(function () use ($scope, $id, $data): Role|OrganizationRole {
            $scope->lock();
            $scope->authorize($id ? PermissionNames::ROLES_EDIT : PermissionNames::ROLES_CREATE);
            $role = $id ? $scope->roles()->findOrFail($id) : ($scope->organization ? new OrganizationRole : new Role);
            abort_if($id && ! $scope->canEditRole($role), 403);
            $editingProtected = $id !== null && $scope->protectedRole($role);
            if ($editingProtected) {
                if ($data['name'] !== $role->getAttribute('name')) {
                    throw ValidationException::withMessages(['name' => __('access.protected_role_name')]);
                }
            } elseif ($scope->isProtectedRoleName($data['name'])
                || $scope->roles()->where('name', $data['name'])->when($id, fn ($query) => $query->whereKeyNot($id))->exists()) {
                throw ValidationException::withMessages(['name' => __('access.role_name_taken')]);
            }

            $permissions = $this->permissions($scope, $data['permission_ids'], protected: $editingProtected);
            if ($editingProtected) {
                if (array_diff($scope->requiredProtectedPermissionIds(), $permissions) !== []) {
                    throw ValidationException::withMessages(['permission_ids' => __('access.protected_role_permissions')]);
                }
                // A protected role may manage its own catalog, but not other guards.
                $otherGuards = $role->permissions()->where('guard_name', '!=', 'web')->pluck('id')->all();
                $permissions = [...$permissions, ...$otherGuards];
            }
            $role->fill(['name' => $data['name'], 'guard_name' => 'web']);
            if ($scope->organization) {
                $role->forceFill(['organization_id' => $scope->organization->id]);
            }
            if (array_key_exists('icon', $data)) {
                $role->setExtraKey('icon', $data['icon']);
            }
            $role->save();
            $role->permissions()->sync($permissions);

            return $role;
        });
    }

    public function deleteRole(AccessScope $scope, int $id): void
    {
        DB::transaction(function () use ($scope, $id): void {
            $scope->lock();
            $scope->authorize(PermissionNames::ROLES_DELETE);
            $role = $scope->roles()->findOrFail($id);
            abort_unless(! $scope->protectedRole($role) && $scope->canEditRole($role), 403);
            $used = $scope->organization
                ? DB::table('organization_role_user')->where('organization_role_id', $role->id)->exists()
                : DB::table('model_has_roles')->where('role_id', $role->id)->exists();
            if ($used) {
                throw ValidationException::withMessages(['role' => __('access.role_in_use')]);
            }
            $role->delete();
        });
    }

    /** @param array<string, mixed> $data */
    public function createUser(AccessScope $scope, #[\SensitiveParameter] array $data): User
    {
        $scope->authorize(PermissionNames::USERS_CREATE);
        abort_if($scope->organization !== null, 403);

        return User::create(array_intersect_key($data, array_flip(['name', 'email', 'password'])));
    }

    /** @param array<string, mixed> $data */
    public function addMember(AccessScope $scope, string $email, array $data): User
    {
        return DB::transaction(function () use ($scope, $email, $data): User {
            $scope->lock();
            $scope->authorize(PermissionNames::ROLES_EDIT);
            abort_unless($scope->organization !== null, 403);
            $user = User::query()->where('email', $email)->first();
            if (! $user || $scope->users()->whereKey($user->id)->exists()) {
                throw ValidationException::withMessages(['email' => __('access.member_unavailable')]);
            }
            $scope->organization->users()->attach($user->id);
            $this->sync($scope, $user, $data);

            return $user;
        });
    }

    /** @param array<string, mixed> $data */
    public function user(AccessScope $scope, int $id, array $data): void
    {
        DB::transaction(function () use ($scope, $id, $data): void {
            $scope->lock();
            $user = $scope->users()->findOrFail($id);
            abort_unless($scope->canEditUser($user), 403);
            $this->sync($scope, $user, $data);
        });
    }

    /** @param array<string, mixed> $data */
    private function sync(AccessScope $scope, User $user, array $data): void
    {
        $roles = $scope->roles()->whereIn('id', $data['role_ids'])->with('permissions:id,name')->get();
        abort_unless($roles->count() === count($data['role_ids']), 422);
        foreach ($roles as $role) {
            abort_if($scope->protectedRole($role) || ! $scope->canGrant($role->permissions->pluck('name')->all()), 403);
        }
        $permissions = $this->permissions($scope, $data['permission_ids']);
        if ($scope->organization) {
            $keys = ['organization_id' => $scope->organization->id, 'user_id' => $user->id];
            foreach (['organization_role_user' => ['organization_role_id', $data['role_ids']], 'organization_permission_user' => ['permission_id', $permissions]] as $table => [$column, $ids]) {
                // Preserve assignments for non-web guards.
                $allowed = $column === 'permission_id' ? $scope->permissions()->select('id') : $scope->roles()->select('id');
                DB::table($table)->where($keys)->whereIn($column, $allowed)->delete();
                foreach ($ids as $id) {
                    DB::table($table)->insert([...$keys, $column => $id]);
                }
            }
        } else {
            $user->roles()->detach($scope->roleIds($user));
            $user->roles()->attach($data['role_ids']);
            $user->globalPermissions()->detach($scope->permissionIds($user));
            $user->globalPermissions()->attach($permissions);
        }
    }

    /**
     * @param  array<array-key, mixed>  $ids
     * @return list<int>
     */
    private function permissions(AccessScope $scope, array $ids, bool $protected = false): array
    {
        $permissions = $scope->permissions()->whereIn('id', $ids)->get(['id', 'name']);
        abort_unless($permissions->count() === count($ids), 422);
        abort_unless($protected || $scope->canGrant($permissions->pluck('name')->all()), 403);

        return array_values($permissions->pluck('id')->map(fn ($id): int => (int) $id)->all());
    }
}
