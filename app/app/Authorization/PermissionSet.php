<?php

namespace App\Authorization;

/** A point-in-time grant set for a single checked scope. */
final readonly class PermissionSet
{
    /** @var array<string, true> */
    private array $grants;

    /** @param list<string> $names */
    public function __construct(array $names)
    {
        $this->grants = array_fill_keys($names, true);
    }

    public function allows(string ...$permissions): bool
    {
        foreach ($permissions as $permission) {
            if (! isset($this->grants[$permission])) {
                return false;
            }
        }

        return true;
    }
}
