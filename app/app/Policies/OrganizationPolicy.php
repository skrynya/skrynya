<?php

namespace App\Policies;

use App\Models\User;
use Skrynya\Laravel\Organizations\Models\Organization;

final class OrganizationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasGlobalPermission('organizations.view');
    }

    public function view(User $user, Organization $organization): bool
    {
        return $this->viewAny($user) || $user->hasOrganizationPermission($organization, 'roles.view');
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user) && $user->hasGlobalPermission('organizations.create');
    }

    public function update(User $user, Organization $organization): bool
    {
        return $this->viewAny($user) && $user->hasGlobalPermission('organizations.edit');
    }
}
