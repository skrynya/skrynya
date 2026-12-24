<?php

namespace App\Enums\Organizations;

enum OrganizationTab: string
{
    case Overview = 'overview';
    case Members = 'members';
    case Roles = 'roles';
    case Permissions = 'permissions';

    /** @return 'users'|'roles'|'permissions'|null */
    public function accessKind(): ?string
    {
        return match ($this) {
            self::Overview => null,
            self::Members => 'users',
            self::Roles => 'roles',
            self::Permissions => 'permissions',
        };
    }
}
