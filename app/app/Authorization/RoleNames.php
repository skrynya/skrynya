<?php

namespace App\Authorization;

/** Reserved application role names; ordinary user-defined role names remain database data. */
final class RoleNames
{
    public const string OWNER = 'Owner';

    public const string ADMINISTRATOR = 'administrator';

    public static function protectedFor(bool $organization): string
    {
        return $organization ? self::OWNER : self::ADMINISTRATOR;
    }

    public static function isProtected(string $name, bool $organization): bool
    {
        return strcasecmp($name, self::protectedFor($organization)) === 0;
    }
}
