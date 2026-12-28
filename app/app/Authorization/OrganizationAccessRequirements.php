<?php

namespace App\Authorization;

use Skrynya\Laravel\Permissions\Enums\PermissionScope;
use Skrynya\Laravel\Permissions\Facades\Permissions;

/** Shared organization permission dependencies for directory and placement operations. */
final class OrganizationAccessRequirements
{
    // Also used by navigation configuration, before Laravel facades are booted.
    public const FLOORS_VIEW = [PermissionNames::LOCATIONS_VIEW, PermissionNames::FLOORS_VIEW];

    public const ROOMS_VIEW = [...self::FLOORS_VIEW, PermissionNames::ROOMS_VIEW];

    /** @return list<string> */
    public static function for(string $domain, string $action = 'view'): array
    {
        $view = match ($domain) {
            'floors' => self::FLOORS_VIEW,
            'rooms' => self::ROOMS_VIEW,
            default => [Permissions::name($domain, 'view', PermissionScope::Organization)],
        };

        return $action === 'view' ? $view : [...$view, Permissions::name($domain, $action, PermissionScope::Organization)];
    }

    public static function allows(PermissionSet $permissions, string $domain, string $action = 'view'): bool
    {
        return $permissions->allows(...self::for($domain, $action));
    }
}
