<?php

namespace App\Authorization\Attributes;

use Attribute;
use Skrynya\Laravel\Permissions\Enums\PermissionScope;

#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class PermissionGroup
{
    public function __construct(
        public string $name,
        public string $icon,
        public PermissionScope $scope = PermissionScope::Global,
    ) {}
}
