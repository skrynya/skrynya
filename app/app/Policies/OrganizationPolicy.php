<?php

namespace App\Policies;

use App\Authorization\PermissionNames;
use App\Models\User;
use Skrynya\Laravel\Organizations\Models\Organization;

final class OrganizationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasGlobalPermission(PermissionNames::ORGANIZATIONS_VIEW);
    }

    public function view(User $user, Organization $organization): bool
    {
        return $this->viewAny($user) || $user->hasOrganizationPermission($organization, PermissionNames::ROLES_VIEW);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) && $user->hasGlobalPermission(PermissionNames::ORGANIZATIONS_CREATE);
    }

    public function update(User $user, Organization $organization): bool
    {
        return $this->viewAny($user) && $user->hasGlobalPermission(PermissionNames::ORGANIZATIONS_EDIT);
    }
}
