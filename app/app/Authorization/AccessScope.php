<?php

namespace App\Authorization;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Skrynya\Laravel\Organizations\Models\OrganizationRole;

final class AccessScope
{
    private const array PROTECTED_ROLE_REQUIRED_PERMISSIONS = [PermissionNames::ROLES_VIEW, PermissionNames::ROLES_EDIT];

    /** @var list<string>|null */
    private ?array $actorPermissions = null;

    public function __construct(public readonly User $actor, public readonly ?Organization $organization = null) {}

    public static function resolve(Request $request, bool $organization, bool $requireSubmittedOrganization = true): self
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        if (! $organization) {
            return new self($actor);
        }

        $id = $request->route()?->parameter('organization');
        abort_unless(is_string($id), 404);
        $target = $actor->organizations()->whereKey($id)->first();
        abort_unless($target instanceof Organization, 403);

        // The requested URL identifies the organization, independently of the active workspace.
        // Reject mismatched form identity rather than redirect a stale write.
        $submitted = $request->input('organization_id');
        if ($requireSubmittedOrganization || $request->has('organization_id')) {
            abort_unless((is_int($submitted) || is_string($submitted)) && (string) $target->id === (string) $submitted, 409);
        }

        return new self($actor, $target);
    }

    public function can(string $ability): bool
    {
        return in_array($ability, $this->actorPermissions ??= $this->effective($this->actor), true);
    }

    public function authorize(string $ability): void
    {
        abort_unless($this->can($ability), 403);
    }

    /** @return Builder<Role>|Builder<OrganizationRole> */
    public function roles(): Builder
    {
        return $this->organization
            ? OrganizationRole::query()->where('organization_id', $this->organization->id)->where('guard_name', 'web')
            : Role::query()->where('guard_name', 'web');
    }

    /** @return Builder<Permission>|Builder<OrganizationPermission> */
    public function permissions(): Builder
    {
        return $this->organization
            ? OrganizationPermission::query()->where('guard_name', 'web')
            : Permission::query()->where('guard_name', 'web');
    }

    /** @return Builder<User> */
    public function users(): Builder
    {
        return User::query()->when($this->organization, fn ($query) => $query->whereHas('organizations', fn ($organizations) => $organizations->whereKey($this->organization->id)));
    }

    /** @return list<string> */
    public function effective(User $user): array
    {
        $permissions = app(EffectivePermissions::class);

        return $this->organization
            ? $permissions->organization($user, $this->organization)
            : $permissions->global($user);
    }

    /** @param array<array-key, mixed> $names */
    public function canGrant(array $names): bool
    {
        return count(array_filter($names, 'is_string')) === count($names) && array_diff($names, $this->actorPermissions ??= $this->effective($this->actor)) === [];
    }

    /** @return list<int> */
    public function roleIds(User $user): array
    {
        return array_values($this->organization
            ? DB::table('organization_role_user')->where('organization_id', $this->organization->id)->where('user_id', $user->id)->whereIn('organization_role_id', $this->roles()->select('id'))->pluck('organization_role_id')->map(fn ($id): int => (int) $id)->values()->all()
            : $user->roles()->where('roles.guard_name', 'web')->pluck('roles.id')->map(fn ($id): int => (int) $id)->values()->all());
    }

    /** @return list<int> */
    public function permissionIds(User $user): array
    {
        return array_values($this->organization
            ? DB::table('organization_permission_user')->where('organization_id', $this->organization->id)->where('user_id', $user->id)->whereIn('permission_id', $this->permissions()->select('id'))->pluck('permission_id')->map(fn ($id): int => (int) $id)->values()->all()
            : $user->globalPermissions()->where('permissions.guard_name', 'web')->pluck('permissions.id')->map(fn ($id): int => (int) $id)->values()->all());
    }

    public function protectedRole(Role|OrganizationRole $role): bool
    {
        return $this->isProtectedRoleName((string) $role->getAttribute('name'));
    }

    public function isProtectedRoleName(string $name): bool
    {
        return RoleNames::isProtected($name, $this->organization !== null);
    }

    public function isOwnerRole(Role|OrganizationRole $role): bool
    {
        return $this->organization !== null
            && $role instanceof OrganizationRole
            && (int) $role->getAttribute('organization_id') === (int) $this->organization->id
            && $this->protectedRole($role);
    }

    public function canEditProtectedRole(Role|OrganizationRole $role): bool
    {
        return $this->canEditProtectedRoleUsing($role, fn () => in_array($role->id, $this->roleIds($this->actor), true));
    }

    private function canEditProtectedRoleUsing(Role|OrganizationRole $role, Closure $assigned): bool
    {
        $sameScope = $this->organization === null
            ? $role instanceof Role
            : $this->isOwnerRole($role);

        return $sameScope
            && $this->protectedRole($role)
            && $this->can(PermissionNames::ROLES_EDIT)
            && $this->can(PermissionNames::ROLES_VIEW)
            && $assigned();
    }

    /** @return list<int> */
    public function requiredProtectedPermissionIds(): array
    {
        return array_values($this->permissions()->whereIn('name', self::PROTECTED_ROLE_REQUIRED_PERMISSIONS)
            ->pluck('id')->map(fn ($id): int => (int) $id)->all());
    }

    public function canEditRole(Role|OrganizationRole $role): bool
    {
        return $this->canEditRoleUsing($role,
            fn () => in_array($role->id, $this->roleIds($this->actor), true),
            fn () => $role->permissions()->pluck('name')->all(),
        );
    }

    /** Shared rule for fresh write checks and bulk read projections. */
    public function canEditRoleUsing(Role|OrganizationRole $role, Closure $assigned, Closure $permissionNames): bool
    {
        if ($this->protectedRole($role)) {
            return $this->canEditProtectedRoleUsing($role, $assigned);
        }

        return $this->can(PermissionNames::ROLES_EDIT) && ! $assigned() && $this->canGrant($permissionNames());
    }

    public function canEditUser(User $user): bool
    {
        return $this->canEditUserUsing($user,
            fn () => $this->roles()->whereIn('id', $this->roleIds($user))->where('name', 'ilike', RoleNames::protectedFor($this->organization !== null))->exists(),
            fn () => $this->effective($user),
        );
    }

    /** Shared rule for fresh write checks and bulk read projections. */
    public function canEditUserUsing(User $user, Closure $protected, Closure $effective): bool
    {
        return $this->can(PermissionNames::ROLES_EDIT)
            && ($this->organization || $this->can(PermissionNames::USERS_EDIT))
            && $this->actor->id !== $user->id
            && ! $protected()
            && $this->canGrant($effective());
    }

    public function lock(): void
    {
        $this->actorPermissions = null;
        // All access mutations within a scope are serialized before rechecking grants.
        if ($this->organization) {
            Organization::query()->whereKey($this->organization->id)->lockForUpdate()->firstOrFail();
            abort_unless($this->actor->organizations()->whereKey($this->organization->id)->exists(), 403);
        } else {
            Permission::query()->where('guard_name', 'web')->orderBy('id')->lockForUpdate()->get(['id']);
        }
    }
}
